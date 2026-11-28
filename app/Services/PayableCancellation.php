<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MedicalVisit;
use App\Models\Payable;
use App\Models\PaymentStatus;
use App\Models\ServiceOrderItem;
use App\Models\ServiceOrderProgress;
use App\Models\ServiceStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayableCancellation
{
    public function cancel(Payable $payable, string $reason, ?Request $request = null, bool $expiry = false): void
    {
        DB::transaction(function () use ($request, $payable, $reason, $expiry): void {
            $visit = MedicalVisit::with('status')->whereKey($payable->medical_visit_id)->lockForUpdate()->firstOrFail();
            $item = $payable->service_order_item_id
                ? ServiceOrderItem::with(['serviceStatus', 'serviceOrder'])->whereKey($payable->service_order_item_id)->lockForUpdate()->firstOrFail()
                : null;
            $lockedPayable = Payable::with('paymentStatus')->whereKey($payable->id)->lockForUpdate()->firstOrFail();
            if (\App\Models\QrPayment::blocks($lockedPayable)) {
                throw ValidationException::withMessages(['cancel_reason' => 'Hãy xử lý phiếu QR tại quầy trước khi hủy khoản thu.']);
            }
            if ($expiry && (! $lockedPayable->isOverdue() || ! in_array($lockedPayable->paymentStatus?->name, ['UNPAID', 'PENDING'], true))) {
                return;
            }
            if ($expiry && $item && ! $item->canBeCancelled() && ServiceOrderItem::whereKey($item->id)->performed()->exists()) {
                // Keep clinical work and its results even if a legacy unpaid fee expires.
                $item = null;
            }
            if ($item) {
                $currentServiceStatus = ServiceStatus::whereKey($item->service_status_id)->lockForUpdate()->firstOrFail();
                $item->setRelation('serviceStatus', $currentServiceStatus);
                if ($currentServiceStatus->name !== 'CANCELLED' && ! $currentServiceStatus->allows_transition) {
                    throw ValidationException::withMessages(['cancel_reason' => 'Chưa thể hủy khoản thu vì dịch vụ đang bị khóa thay đổi trạng thái. Vui lòng kiểm tra mục Trạng thái dịch vụ.']);
                }
            }
            if ($lockedPayable->paymentStatus?->name === 'PAID' || $lockedPayable->paid_at
                || $lockedPayable->transactions()->where('transaction_result', 'SUCCESS')->exists()) {
                throw ValidationException::withMessages(['cancel_reason' => 'Không thể hủy khoản đã thanh toán.']);
            }
            if ($item && ($item->serviceOrder->medical_visit_id !== $lockedPayable->medical_visit_id
                || ! $item->canBeCancelled())) {
                throw ValidationException::withMessages(['cancel_reason' => 'Chỉ được hủy dịch vụ chưa bắt đầu và chưa có kết quả.']);
            }

            $cancelPaymentStatus = PaymentStatus::where('name', 'CANCELLED')->where('is_active', true)->first();
            if (! $cancelPaymentStatus) {
                throw new \RuntimeException('Chưa có trạng thái “Đã hủy” đang được sử dụng. Vui lòng kiểm tra mục Trạng thái thanh toán.');
            }
            if ($item && $item->serviceStatus?->name !== 'CANCELLED') {
                $cancelServiceStatus = ServiceStatus::where('name', 'CANCELLED')->where('is_active', true)->first();
                if (! $cancelServiceStatus) {
                    throw new \RuntimeException('Chưa có trạng thái “Đã hủy” đang được sử dụng. Vui lòng kiểm tra mục Trạng thái dịch vụ.');
                }
                $oldItem = ['service_status_id' => $item->service_status_id, 'service_status' => $item->serviceStatus?->name, 'execution_notes' => $item->execution_notes];
                $notes = trim(($item->execution_notes ? $item->execution_notes.PHP_EOL : '').'Lý do hủy: '.$reason);
                $item->update(['service_status_id' => $cancelServiceStatus->id, 'execution_notes' => $notes]);
                AuditLog::create([
                    'user_id' => $request?->user()?->id, 'role_name_snapshot' => $request?->user()?->role?->name,
                    'action' => 'STATUS_CHANGE', 'entity_type' => 'service_order_items',
                    'entity_id' => $item->id, 'entity_business_code' => null,
                    'old_values' => $oldItem,
                    'new_values' => ['service_status_id' => $cancelServiceStatus->id, 'service_status' => 'CANCELLED', 'execution_notes' => $notes],
                    'description' => 'Hủy dịch vụ do hủy khoản thu '.$lockedPayable->payable_code.'. Lý do: '.$reason,
                    'ip_address' => $request?->ip(), 'user_agent' => $request?->userAgent(), 'performed_at' => now(),
                ]);
            }

            if ($lockedPayable->paymentStatus?->name !== 'CANCELLED') {
                $oldValues = [
                    'payment_status_id' => $lockedPayable->payment_status_id,
                    'payment_status' => $lockedPayable->paymentStatus?->name, 'notes' => $lockedPayable->notes,
                    'paid_at' => $lockedPayable->paid_at?->format('Y-m-d H:i:s'),
                ];
                $lockedPayable->update([
                    'payment_status_id' => $cancelPaymentStatus->id, 'paid_at' => null,
                    'notes' => trim(($lockedPayable->notes ? $lockedPayable->notes.PHP_EOL : '').'Lý do hủy: '.$reason),
                ]);
                AuditLog::create([
                    'user_id' => $request?->user()?->id, 'role_name_snapshot' => $request?->user()?->role?->name,
                    'action' => 'STATUS_CHANGE', 'entity_type' => 'payables', 'entity_id' => $lockedPayable->id,
                    'entity_business_code' => $lockedPayable->payable_code, 'old_values' => $oldValues,
                    'new_values' => ['payment_status_id' => $cancelPaymentStatus->id, 'payment_status' => 'CANCELLED', 'notes' => $lockedPayable->notes, 'paid_at' => null],
                    'description' => 'Hủy khoản phải thanh toán '.$lockedPayable->payable_code.'. Lý do: '.$reason,
                    'ip_address' => $request?->ip(), 'user_agent' => $request?->userAgent(), 'performed_at' => now(),
                ]);
            }
            if (! $expiry && $lockedPayable->payment_type === 'EXAMINATION_FEE' && $visit->status?->name === 'WAITING'
                && ! $visit->payables()->where('payment_type', 'EXAMINATION_FEE')->whereHas('paymentStatus', fn ($q) => $q->where('name', '!=', 'CANCELLED'))->exists()
                && ! MedicalVisit::whereKey($visit->id)->withPerformedService()->exists()) {
                app(VisitInactivation::class)->stop($visit, $reason, $request?->user());
            }
            if ($item) {
                app(ServiceOrderProgress::class)->synchronize($item->service_order_id);
            }
        }, 3);
    }
}
