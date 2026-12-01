<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\MedicalVisit;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Support\Portal\BookingProfileGate;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CleanDatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_source_seed_is_repeatable_and_links_records_across_workspaces(): void
    {
        $this->app->instance('env', 'local');
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);

        $tables = [
            'administrators', 'patients', 'doctors', 'employees', 'specialties', 'examination_rooms',
            'service_groups', 'medical_services', 'service_result_templates', 'disease_groups', 'diseases', 'medicines',
            'doctor_schedules', 'appointment_time_slots', 'appointments', 'medical_visits', 'examination_room_queues',
            'personal_health_records', 'visit_clinical_notes', 'visit_diagnoses', 'visit_conclusions', 'service_orders',
            'service_order_items', 'service_results', 'prescriptions', 'prescription_items', 'payables',
            'payment_transactions', 'payment_receipts', 'cash_payment_batches', 'qr_payments', 'qr_payment_items', 'audit_logs', 'patient_notification_inbox',
        ];
        $counts = fn () => collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()])->all();
        $before = $counts();
        foreach ($before as $table => $count) {
            $this->assertGreaterThanOrEqual(10, $count, $table);
        }
        $names = collect(['patients', 'doctors', 'employees'])->flatMap(fn ($table) => DB::table($table)->pluck('full_name'));
        $this->assertSame($names->count(), $names->unique()->count());
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($before, $counts());
        $this->assertEquals($names, collect(['patients', 'doctors', 'employees'])->flatMap(fn ($table) => DB::table($table)->pluck('full_name')));
        $this->app->instance('env', 'testing');

        $visit = MedicalVisit::where('visit_code', 'MWSEED01')->sole();
        $prescription = $visit->prescription;
        $transaction = PaymentTransaction::where('transaction_code', 'MWSEED01D')->sole();
        $cash = PaymentTransaction::where('transaction_code', 'MWSEED01D2')->sole();
        $this->assertCount(2, $cash->cashPaymentBatch->transactions);
        $this->actingAs(User::where('business_code', 'QT000001')->sole())
            ->get(route('admin.visits.show', $visit))->assertOk()->assertSee($prescription->prescription_code);
        $this->get(route('admin.payments.qr.receipt', $transaction->qrPayment))->assertOk()
            ->assertSee($transaction->qrPayment->order_code);
        $this->get(route('admin.payment-transactions.show', $transaction))->assertOk()
            ->assertSee(route('admin.payment-transactions.receipt', $transaction));
        $this->get(route('admin.payment-transactions.receipt', $transaction))->assertOk()
            ->assertSee($transaction->qrPayment->order_code);
        $this->get(route('admin.payment-transactions.receipt', $cash))->assertOk()
            ->assertSee($cash->cashPaymentBatch->receipt_code);
        $this->flushSession();
        $this->actingAsDoctorWorkspace($visit->doctor->user)
            ->get(route('doctor.visits.prescriptions.print', $visit))->assertOk()->assertSee($prescription->prescription_code);
        $this->flushSession();
        $this->actingAsEmployeeWorkspace($transaction->collector->user, 'cashier')
            ->get(route('employee.payments.receipt', $transaction))->assertRedirect(route('employee.payments.qr.receipt', $transaction->qrPayment));
        $this->get(route('employee.payments.show', $transaction->payable))
            ->assertOk()->assertSee(route('employee.payments.qr.receipt', $transaction->qrPayment));
        $this->get(route('employee.payments.qr.receipt', $transaction->qrPayment))->assertOk()
            ->assertSee($transaction->qrPayment->order_code);
        $this->flushSession();
        $this->actingAs($visit->patient->user)->get(route('patient.results.visit', $visit))->assertOk();
        $this->get(route('patient.results.receipt', [$visit, $transaction]))->assertOk()->assertSee($transaction->qrPayment->order_code);
        $this->get(route('patient.results.receipt', [$visit, $cash]))->assertOk()->assertSee($cash->cashPaymentBatch->receipt_code);
        $notification = DB::table('patient_notification_inbox')->where('patient_id', $visit->patient_id)->sole();
        $this->get(route('patient.notifications', ['danh-muc' => 'ket-qua']))->assertOk()->assertSee($notification->event_key);
        $this->post(route('patient.notifications.open'), ['notification_key' => $notification->event_key])
            ->assertRedirect(route('patient.results.visit', $visit).'#ket-luan');
        $this->actingAs(User::where('business_code', 'BN000002')->sole())
            ->get(route('patient.results.receipt', [$visit, $transaction]))->assertNotFound();

        $otherVisit = MedicalVisit::where('visit_code', 'MWSEED02')->sole();
        $transaction->qrPayment->update(['medical_visit_id' => $otherVisit->id]);
        $this->flushSession();
        $this->actingAsEmployeeWorkspace($transaction->collector->user, 'cashier')
            ->get(route('employee.payments.receipt', $transaction))->assertNotFound();
        $this->get(route('employee.payments.show', $transaction->payable))
            ->assertOk()->assertDontSee(route('employee.payments.receipt', $transaction))
            ->assertDontSee(route('employee.payments.qr.receipt', $transaction->qrPayment));
    }

    public function test_default_seed_creates_reference_data_and_complete_profiles_without_operational_records(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach ([
            'personal_health_records', 'doctor_schedules', 'appointment_time_slots', 'appointments',
            'medical_visits', 'examination_room_queues', 'visit_clinical_notes', 'visit_diagnoses',
            'visit_conclusions', 'service_orders', 'service_order_items', 'service_results',
            'prescriptions', 'prescription_items', 'payables', 'payment_transactions', 'audit_logs',
        ] as $table) {
            $this->assertDatabaseCount($table, 0);
        }

        $this->assertDatabaseCount('patients', 10);
        $this->assertDatabaseCount('doctors', 6);
        $this->assertDatabaseCount('employees', 8);
        foreach (['patient' => 'patients', 'doctor' => 'doctors', 'employee' => 'employees'] as $person => $table) {
            $profiles = DB::table($table)->join("{$person}_details as details", "{$table}.id", '=', "details.{$person}_id")
                ->get(['date_of_birth', 'gender', 'email', 'current_address', 'permanent_address']);

            $this->assertCount(DB::table($table)->count(), $profiles);
            foreach ($profiles as $profile) {
                $this->assertNotEmpty($profile->date_of_birth);
                $this->assertContains($profile->gender, ['Nam', 'Nữ']);
                $this->assertMatchesRegularExpression('/^[a-z]+(?:\.[a-z]+)+@mediway\.test$/', $profile->email);
                $this->assertMatchesRegularExpression('/^Số \d+ .+, Hà Nội$/u', $profile->current_address);
                $this->assertNotEmpty($profile->permanent_address);
            }
        }

        foreach (Patient::with(['user', 'detail'])->get() as $patient) {
            $this->assertSame([], app(BookingProfileGate::class)->missingFields($patient));
        }

        $this->assertDatabaseHas('employee_details', ['email' => 'nguyen.thi.lan@mediway.test']);
        $this->assertDatabaseHas('doctor_details', ['email' => 'nguyen.van.binh@mediway.test']);
        $this->assertDatabaseHas('patient_details', ['email' => 'nguyen.minh.an@mediway.test']);
        $this->assertDatabaseHas('specialties', ['specialty_code' => 'CKTMH']);
        $this->assertDatabaseHas('examination_rooms', ['room_code' => 'PKTMH01']);
        $this->assertDatabaseHas('service_groups', ['service_group_code' => 'SA']);
        $this->assertDatabaseHas('medical_services', ['service_code' => 'DVCD003']);
        $this->assertDatabaseHas('service_result_templates', ['name' => 'Phiếu chẩn đoán hình ảnh']);
        $this->assertDatabaseHas('medicines', ['medicine_code' => 'TH001', 'price_per_unit' => 360]);
        $this->assertDatabaseHas('doctor_shift_settings', ['id' => 1]);
    }
}
