<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\MedicalVisit;
use App\Models\Payable;
use App\Models\PaymentStatus;
use App\Models\QrPayment;
use App\Models\ServiceStatus;
use App\Models\User;
use App\Models\VisitStatus;
use App\Services\AppointmentPaymentDateGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\Seeders\WorkflowFixtureSeeder;
use Tests\TestCase;

class OvernightCareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 10, 15)->setTime(23, 59, 55));
        $this->seed(WorkflowFixtureSeeder::class);
        $this->withoutVite();
        config(['services.cashier_qr.driver' => 'demo']);
    }

    private function fee(string $code): Payable
    {
        return Payable::where('payable_code', $code)->sole();
    }

    public function test_midnight_cancels_old_fees_and_stops_empty_visits_but_preserves_completed_work(): void
    {
        $pending = $this->fee('PT000012');
        $done = $this->fee('PT000011');
        $visit = $pending->medicalVisit;
        $visit->update(['visit_status_id' => VisitStatus::where('name', 'WAITING_FOR_SERVICE')->sole()->id]);
        $done->update(['payment_status_id' => PaymentStatus::where('name', 'PAID')->sole()->id, 'paid_at' => now()]);
        $done->serviceOrderItem->update(['service_status_id' => ServiceStatus::where('name', 'COMPLETED')->sole()->id, 'completed_at' => now()]);
        $empty = $visit->replicate()->fill(['visit_code' => 'LK-EMPTY', 'appointment_id' => null]);
        $empty->save();
        $this->travel(5)->seconds();
        $this->artisan('care:expire-overnight --dry-run')->assertSuccessful();
        $this->assertSame('UNPAID', $pending->fresh()->paymentStatus->name);
        $this->artisan('care:expire-overnight')->assertSuccessful();
        $this->assertSame('CANCELLED', $pending->fresh()->paymentStatus->name);
        $this->assertSame('CANCELLED', $pending->serviceOrderItem->fresh()->serviceStatus->name);
        $this->assertSame('PAID', $done->fresh()->paymentStatus->name);
        $this->assertSame('COMPLETED', $done->serviceOrderItem->fresh()->serviceStatus->name);
        $this->assertSame('INACTIVE', $empty->fresh()->status->name);
        $this->assertTrue(MedicalVisit::whereKey($visit->id)->onWorkDay(today()->toDateString())->exists());
        $this->assertTrue($visit->queues()->where('queue_type', 'RETURN_AFTER_SERVICE')->exists());
        $next = $pending->replicate()->fill(['payable_code' => 'PT-TODAY', 'service_order_item_id' => null,
            'payment_type' => 'MEDICINE_FEE', 'generated_at' => now(), 'payment_status_id' => PaymentStatus::where('name', 'UNPAID')->sole()->id]);
        $next->save();
        $this->assertNull(app(AppointmentPaymentDateGuard::class)->unavailableReason($next));
        $count = AuditLog::count();
        $this->artisan('care:expire-overnight')->assertSuccessful();
        $this->assertSame($count, AuditLog::count());
        $this->assertSame('UNPAID', $next->fresh()->paymentStatus->name);
    }

    public function test_long_running_visit_is_flagged_for_staff_follow_up_without_being_cancelled(): void
    {
        $fee = $this->fee('PT000011');
        $visit = $fee->medicalVisit;
        $visit->update(['visit_status_id' => VisitStatus::where('name', 'WAITING_FOR_SERVICE')->sole()->id]);
        $fee->update(['payment_status_id' => PaymentStatus::where('name', 'PAID')->sole()->id, 'paid_at' => now()]);
        $visit->payables()->update(['payment_status_id' => PaymentStatus::where('name', 'PAID')->sole()->id, 'paid_at' => now()]);
        $item = $fee->serviceOrderItem;
        $item->update([
            'service_status_id' => ServiceStatus::where('name', 'COMPLETED')->sole()->id,
            'started_at' => now(),
            'completed_at' => now(),
        ]);
        $this->assertFalse($visit->fresh()->needsFollowUp());

        // Thu -> Thứ ba: ba ngày làm việc đã trôi qua (không tính cuối tuần).
        $this->travel(5)->days();
        $this->artisan('care:expire-overnight')->assertSuccessful();

        $this->assertSame('WAITING_FOR_SERVICE', $visit->fresh()->status->name);
        $this->assertTrue($visit->fresh()->needsFollowUp());
        $this->assertSame('COMPLETED', $item->fresh()->serviceStatus->name);
        $this->actingAs(User::where('business_code', 'QT000001')->sole())
            ->get(route('admin.visits.index'))->assertOk()->assertSeeText('Cần nhân viên theo dõi');
    }

    public function test_first_local_request_after_midnight_catches_up_without_a_scheduler(): void
    {
        $fee = $this->fee('PT000012');
        config(['app.care_web_catchup' => true]);
        $this->travel(5)->seconds();
        $this->actingAsEmployeeWorkspace(User::where('business_code', 'NV000004')->sole(), 'cashier')
            ->get(route('employee.payments.index'))->assertOk()->assertDontSee(route('employee.payments.collect.create', $fee));
        $this->assertSame('CANCELLED', $fee->fresh()->paymentStatus->name);
        $this->assertDatabaseHas('audit_logs', ['entity_type' => 'payables', 'entity_id' => $fee->id, 'action' => 'STATUS_CHANGE', 'user_id' => null]);
        $count = AuditLog::count();
        $this->get(route('employee.payments.index'))->assertOk();
        $this->assertSame($count, AuditLog::count());
    }

    public function test_admin_qr_uses_provider_confirmation_and_shares_the_cashier_receipt(): void
    {
        $fee = $this->fee('PT000012');
        $cashier = User::where('business_code', 'NV000004')->sole();
        $this->actingAs(User::where('business_code', 'QT000001')->sole())
            ->get(route('admin.payables.payment-transactions.create', $fee))->assertOk()->assertSeeText('Chuyển khoản QR');
        $this->post(route('admin.payables.payment-transactions.store', $fee), [
            'payment_method' => 'QR', 'collected_by_employee_id' => $cashier->employee->id, 'confirm_payment' => 1,
            'payment_content' => 'Thu phí dịch vụ', 'notes' => 'Ghi chú tại quầy',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $qr = QrPayment::sole();
        $this->get(route('admin.payments.qr.show', $qr))->assertOk()->assertSee(route('admin.payments.qr.status', $qr));
        $this->assertSame('UNPAID', $fee->fresh()->paymentStatus->name);
        $this->get(route('admin.payments.qr.receipt', $qr))->assertNotFound();
        $this->post(route('admin.payments.qr.simulate', $qr))->assertSessionHasNoErrors();
        $this->get(route('admin.payments.qr.receipt', $qr))->assertOk();
        $this->assertSame('PAID', $fee->fresh()->paymentStatus->name);
        $this->assertDatabaseHas('payment_transactions', ['qr_payment_id' => $qr->id, 'payment_content' => 'Thu phí dịch vụ', 'notes' => 'Ghi chú tại quầy']);
        $this->actingAsEmployeeWorkspace($cashier, 'cashier')->get(route('employee.payments.qr.receipt', $qr))->assertOk();
        $receipt = route('patient.results.receipt', [$fee->medical_visit_id, $fee->transactions()->sole()->id]);
        $this->actingAs($fee->medicalVisit->patient->user)->get($receipt)->assertOk();
        $this->actingAs(User::where('business_code', 'BN000001')->sole())->get($receipt)->assertNotFound();
    }

    public function test_cashier_cancels_unpaid_service_and_midnight_releases_an_unpaid_qr(): void
    {
        $this->actingAsEmployeeWorkspace(User::where('business_code', 'NV000004')->sole(), 'cashier');
        $first = $this->fee('PT000011');
        $second = $this->fee('PT000012');
        $this->get(route('employee.payments.index'))->assertOk()->assertDontSee(route('employee.payments.cancel', $first));
        $this->get(route('employee.payments.patient', $first->medicalVisit->patient))->assertOk()->assertDontSee(route('employee.payments.cancel', $first));
        $this->get(route('employee.payments.show', $first))->assertOk()->assertSee(route('employee.payments.cancel', $first));
        $this->patch(route('employee.payments.cancel', $first), ['confirm_cancel' => 1, 'cancel_reason' => 'Bệnh nhân đề nghị hủy'])
            ->assertSessionHasNoErrors();
        $this->assertSame('CANCELLED', $first->fresh()->paymentStatus->name);
        $this->post(route('employee.payments.collect.store', $second), ['payment_method' => 'QR', 'payable_ids' => [$second->id]])->assertSessionHasNoErrors();
        $this->travel(5)->seconds();
        $this->artisan('care:expire-overnight')->assertSuccessful();
        $this->assertSame('CANCELLED', QrPayment::sole()->status);
        $this->assertSame('CANCELLED', $second->fresh()->paymentStatus->name);
        $this->assertSame('INACTIVE', $second->medicalVisit->fresh()->status->name);
        $this->assertFalse($second->medicalVisit->queues()->whereHas('status', fn ($q) => $q->whereIn('name', ['WAITING', 'CALLED', 'IN_SERVICE', 'SKIPPED']))->exists());
    }
}
