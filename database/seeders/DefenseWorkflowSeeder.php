<?php

namespace Database\Seeders;

use App\Models\DoctorSchedule;
use App\Models\Appointment;
use App\Models\MedicalService;
use App\Models\PaymentTransaction;
use App\Models\QrPayment;
use App\Models\VisitConclusion;
use App\Services\DoctorScheduleSlots;
use App\Services\DoctorShiftHours;
use App\Support\Payments\IssuedReceipt;
use App\Support\Payments\ReceiptViewData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DefenseWorkflowSeeder extends Seeder
{
    private const NOTE = 'Hồ sơ mẫu phục vụ bảo vệ đồ án.';

    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        DB::transaction(function (): void {
            $this->seedAdministrators();
            $doctor = DB::table('doctors')->where('doctor_code', 'BS000001')->sole();
            $room = DB::table('examination_rooms')->where('room_code', 'PKTMH01')->sole();
            $cashier = DB::table('employees')->where('employee_code', 'NV000001')->sole();
            $patients = DB::table('patients')->whereIn('patient_code', array_map(fn (int $n) => sprintf('BN%06d', $n), range(1, 10)))
                ->orderBy('patient_code')->get();
            if ($patients->count() !== 10) {
                throw new RuntimeException('Cần 10 hồ sơ bệnh nhân gốc trước khi tạo hồ sơ bảo vệ.');
            }
            $services = MedicalService::whereIn('service_code', ['DVXN002', 'DVTDCN002', 'DVCD002'])
                ->with('resultTemplates')->orderBy('service_code')->get();
            $medicine = DB::table('medicines')->where('medicine_code', 'TH001')->sole();
            $statuses = [
                'appointment' => $this->statusId('appointment'),
                'visit' => $this->statusId('visit'),
                'queue' => $this->statusId('queue'),
                'service' => $this->statusId('service'),
                'payment' => $this->statusId('payment', 'PAID'),
            ];

            foreach ($patients as $index => $patient) {
                $code = sprintf('MWSEED%02d', $index + 1);
                if (DB::table('medical_visits')->where('visit_code', $code)->exists()
                    || DB::table('appointments')->where('appointment_code', $code)->exists()) {
                    continue;
                }
                $start = CarbonImmutable::create(2026, 10, $index + 1, 8, 0, 0, config('app.timezone'));
                $schedule = $this->schedule($doctor, $room, $start, '08:00:00', '11:00:00');
                if (! $schedule) {
                    continue;
                }
                $orderedServices = $services->slice($index % $services->count())->concat($services->take($index % $services->count()));
                $this->seedVisit($code, $start, $patient, $doctor, $room, $cashier, $schedule, $statuses, $orderedServices, $medicine);
            }

            $hours = app(DoctorShiftHours::class)->current()['MORNING'];
            $today = CarbonImmutable::today(config('app.timezone'));
            for ($day = 0; $day <= Appointment::BOOKING_ADVANCE_DAYS; $day++) {
                $this->schedule($doctor, $room, $today->addDays($day), $hours['start'], $hours['end']);
            }
        });
    }

    private function seedAdministrators(): void
    {
        $roleId = DB::table('roles')->where('name', 'Administrator')->value('id');
        if (! $roleId) {
            throw new RuntimeException('Thiếu vai trò quản trị.');
        }
        $names = ['Trần Đức Hoàng', 'Lê Mỹ Duyên', 'Tạ Hoàng Phong', 'Võ Bích Hạnh', 'Phan Quốc Đạt',
            'Nguyễn Tú Oanh', 'Đinh Gia Bảo', 'Vũ Diễm Quỳnh', 'Hà Nhật Tân'];
        foreach ($names as $index => $name) {
            $code = sprintf('QT9%06d', $index + 1);
            $phone = sprintf('0929%06d', $index + 1);
            if (DB::table('users')->where('business_code', $code)->orWhere('phone', $phone)->exists()) {
                continue;
            }
            $userId = $this->insert('users', [
                'business_code' => $code, 'phone' => $phone, 'password' => Hash::make(Str::random(48)),
                'role_id' => $roleId, 'status' => 'INACTIVE',
            ], now());
            $this->insert('administrators', [
                'user_id' => $userId, 'full_name' => $name, 'email' => SeededContact::email($name), 'status' => 'INACTIVE',
            ], now());
        }
    }

    private function schedule(object $doctor, object $room, CarbonImmutable $start, string $startTime, string $endTime): ?DoctorSchedule
    {
        $day = DoctorSchedule::whereDate('work_date', $start->toDateString());
        if ($day->where(fn ($query) => $query->where('doctor_id', $doctor->id)
            ->orWhere('examination_room_id', $room->id))->exists()) {
            return null;
        }
        $schedule = DoctorSchedule::create([
            'doctor_id' => $doctor->id, 'specialty_id' => $doctor->specialty_id, 'examination_room_id' => $room->id,
            'work_date' => $start->toDateString(), 'shift_code' => 'MORNING', 'status' => 'ACTIVE',
            'start_time' => $startTime, 'end_time' => $endTime, 'notes' => self::NOTE,
        ]);
        app(DoctorScheduleSlots::class)->generate($schedule);

        return $schedule;
    }

    private function seedVisit(string $code, CarbonImmutable $start, object $patient, object $doctor, object $room, object $cashier,
        DoctorSchedule $schedule, array $statuses, Collection $services, object $medicine): void
    {
        $links = [
            'patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'specialty_id' => $doctor->specialty_id,
            'examination_room_id' => $room->id,
        ];
        $appointment = $this->insert('appointments', [
            ...$links, 'appointment_code' => $code, 'appointment_date' => $start->toDateString(),
            'appointment_time_slot_id' => $schedule->appointmentTimeSlots()->oldest('start_time')->value('id'),
            'appointment_status_id' => $statuses['appointment'], 'checkin_token' => Str::random(48),
            'booked_at' => $start->subDay(), 'reason_for_visit' => 'Khám Tai Mũi Họng',
        ], $start->subDay());
        $visit = $this->insert('medical_visits', [
            ...$links, 'visit_code' => $code, 'appointment_id' => $appointment,
            'visit_status_id' => $statuses['visit'], 'reception_source' => 'KIOSK', 'reception_queue_number' => 1,
            'checked_in_at' => $start, 'examination_started_at' => $start->addMinutes(10),
            'examination_ended_at' => $start->addMinutes(55), 'reception_notes' => self::NOTE,
        ], $start);
        $this->insert('examination_room_queues', [
            'medical_visit_id' => $visit, 'queue_status_id' => $statuses['queue'], 'queue_number' => 1,
            'queue_type' => 'INITIAL_EXAM', 'queued_at' => $start, 'called_at' => $start->addMinutes(8),
            'service_started_at' => $start->addMinutes(10), 'completed_at' => $start->addMinutes(55), 'call_count' => 1,
        ], $start);
        $exam = $start->addMinutes(10);
        $this->insert('visit_clinical_notes', [
            'medical_visit_id' => $visit, 'recorded_at' => $exam, 'reason_for_visit' => 'Đau họng',
            'current_symptoms' => 'Đau họng và nghẹt mũi', 'initial_assessment' => 'Ghi nhận triệu chứng để minh họa quy trình khám.',
        ], $exam);
        $this->insert('visit_diagnoses', [
            'medical_visit_id' => $visit, 'diagnosed_at' => $exam, 'diagnosis_type' => 'PRIMARY',
            'disease_id' => DB::table('diseases')->where('disease_code', 'J00')->value('id'), 'notes' => self::NOTE,
        ], $exam);
        $this->insert('personal_health_records', [
            'patient_id' => $patient->id, 'patient_code' => $patient->patient_code,
            'height_cm' => 165, 'weight_kg' => 60, 'bmi' => 22.04, 'heart_rate' => 74, 'recorded_at' => $start,
            'notes' => self::NOTE,
        ], $start);

        $order = $this->insert('service_orders', [
            'service_order_code' => $code, 'medical_visit_id' => $visit, 'ordered_by_doctor_id' => $doctor->id,
            'ordered_at' => $exam, 'reason' => self::NOTE, 'status' => 'COMPLETED',
        ], $exam);
        $servicePayments = [];
        foreach ($services->values() as $index => $service) {
            $item = $this->seedServiceResult($order, $service, $statuses['service'], $doctor, $exam);
            $suffix = ['D', 'D2', 'D3'][$index];
            $servicePayments[] = [$suffix, 'SERVICE_FEE', $service->name, $service->price, $start->addMinutes(15), $item, null];
        }
        $conclusionId = $this->insert('visit_conclusions', [
            'medical_visit_id' => $visit, 'doctor_id' => $doctor->id, 'concluded_at' => $start->addMinutes(50),
            'professional_conclusion' => 'Đã kết thúc lượt khám mẫu.', 'notes' => self::NOTE, 'has_follow_up' => false,
        ], $start->addMinutes(50));
        $conclusion = VisitConclusion::findOrFail($conclusionId);
        DB::table('audit_logs')->insert([
            'user_id' => $doctor->user_id, 'role_name_snapshot' => 'Doctor',
            'action' => 'UPDATE', 'entity_type' => 'medical_visits', 'entity_id' => $visit,
            'entity_business_code' => $code, 'description' => 'Hoàn tất lượt khám mẫu.',
            'performed_at' => $start->addMinutes(55), 'created_at' => $start->addMinutes(55),
        ]);
        DB::table('patient_notification_inbox')->insert([
            'patient_id' => $patient->id,
            'event_key' => substr(hash('sha256', 'conclusion|'.$conclusion->id.'|'.$conclusion->updated_at), 0, 60),
            'category' => 'Kết quả', 'title' => 'Có kết luận khám bệnh',
            'description' => 'Bạn có thể xem kết luận trong kết quả khám bệnh.',
            'target_path' => route('patient.results.visit', $visit, false).'#ket-luan',
            'occurred_at' => $conclusion->concluded_at,
        ]);
        $prescription = $this->insert('prescriptions', [
            'prescription_code' => $code, 'medical_visit_id' => $visit, 'doctor_id' => $doctor->id,
            'prescribed_at' => $start->addMinutes(50), 'status' => 'ACTIVE', 'general_instructions' => self::NOTE,
        ], $start->addMinutes(50));
        $medicineAmount = 2 * (float) $medicine->price_per_unit;
        $this->insert('prescription_items', [
            'prescription_id' => $prescription, 'medicine_id' => $medicine->id, 'quantity' => 2, 'usage_unit' => $medicine->unit,
            'dose_per_use' => 'Theo đơn mẫu', 'times_per_day' => 1, 'duration_days' => 2, 'usage_method' => 'Uống',
            'unit_price' => $medicine->price_per_unit, 'line_total' => $medicineAmount, 'notes' => self::NOTE,
        ], $start->addMinutes(50));

        $batchId = $this->insert('cash_payment_batches', [
            'medical_visit_id' => $visit, 'receipt_code' => $code.'TM',
        ], $start->addMinutes(15));
        $receipt = app(ReceiptViewData::class);
        foreach ([
            ['K', 'EXAMINATION_FEE', 'Phí khám', 300000, $start, null, null],
            ...$servicePayments,
            ['T', 'MEDICINE_FEE', 'Tiền thuốc', $medicineAmount, $start->addMinutes(55), null, $prescription],
        ] as [$suffix, $type, $description, $amount, $paidAt, $serviceItem, $prescriptionId]) {
            $payable = $this->insert('payables', [
                'payable_code' => $code.$suffix, 'medical_visit_id' => $visit, 'payment_type' => $type, 'amount' => $amount,
                'description' => $description, 'generated_at' => $paidAt, 'paid_at' => $paidAt, 'payment_status_id' => $statuses['payment'],
                'service_order_item_id' => $serviceItem, 'prescription_id' => $prescriptionId,
            ], $paidAt);
            $qr = $suffix === 'D' ? $this->archiveDemoQr($code, $visit, $cashier->id, $payable, (int) $amount, $description, $paidAt) : null;
            $isBatched = $suffix === 'D2' || $suffix === 'D3';
            $transactionId = $this->insert('payment_transactions', [
                'transaction_code' => $code.$suffix, 'payable_id' => $payable, 'amount' => $amount,
                'payment_method' => $qr ? 'QR' : 'CASH', 'qr_payment_id' => $qr?->id,
                'cash_payment_batch_id' => $isBatched ? $batchId : null,
                'transaction_result' => 'SUCCESS', 'started_at' => $paidAt, 'paid_at' => $paidAt,
                'confirmed_at' => $paidAt, 'collected_by_employee_id' => $cashier->id, 'notes' => self::NOTE,
                'provider_transaction_code' => $qr?->provider_reference,
            ], $paidAt);
            if ($qr) {
                IssuedReceipt::store('qr', $qr->id, $receipt->buildForQr($qr));
            } elseif ($suffix === 'D3') {
                IssuedReceipt::store('cash_batch', $batchId, $receipt->buildForCashBatch(PaymentTransaction::findOrFail($transactionId)));
            } elseif (! $isBatched) {
                IssuedReceipt::store('transaction', $transactionId, $receipt->build(PaymentTransaction::findOrFail($transactionId)));
            }
        }
    }

    private function seedServiceResult(int $order, MedicalService $service, int $status, object $doctor, CarbonImmutable $exam): int
    {
        $performed = $exam->addMinutes(25);
        $item = $this->insert('service_order_items', [
            'service_order_id' => $order, 'medical_service_id' => $service->id, 'service_status_id' => $status,
            'price_at_order' => $service->price, 'performed_by_doctor_id' => $doctor->id,
            'started_at' => $exam->addMinutes(15), 'completed_at' => $performed,
        ], $exam);
        $template = $service->resultTemplates->first();
        $this->insert('service_results', [
            'service_order_item_id' => $item, 'resulted_at' => $performed, 'verified_by_user_id' => $doctor->user_id,
            'result_summary' => self::NOTE, 'result_conclusion' => 'Bác sĩ đã rà soát kết quả mẫu.',
            'template_snapshot' => $template ? json_encode(['id' => $template->id, 'name' => $template->name,
                'fields' => $template->fields, 'device_source' => 'test'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null,
            'notes' => self::NOTE,
        ], $performed);

        return $item;
    }

    private function archiveDemoQr(string $code, int $visit, int $cashier, int $payable, int $amount, string $description, CarbonImmutable $paidAt): QrPayment
    {
        $orderNumber = 8_900_202_600 + (int) substr($code, -2);
        $qr = QrPayment::create([
            'medical_visit_id' => $visit, 'created_by_employee_id' => $cashier, 'provider' => 'demo',
            'order_code' => $orderNumber, 'status' => 'PAID', 'amount' => $amount,
            'provider_reference' => 'DEMO-'.$orderNumber, 'paid_at' => $paidAt,
            'expires_at' => $paidAt->addMinutes(10), 'notes' => self::NOTE,
        ]);
        $qr->items()->create(['payable_id' => $payable, 'description' => $description, 'amount' => $amount]);

        return $qr;
    }

    private function statusId(string $kind, string $name = 'COMPLETED'): int
    {
        return DB::table($kind.'_statuses')->where('name', $name)->sole()->id;
    }

    private function insert(string $table, array $values, \DateTimeInterface $time): int
    {
        return DB::table($table)->insertGetId([...$values, 'created_at' => $time, 'updated_at' => $time]);
    }
}
