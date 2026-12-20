<?php

namespace App\Services;

use App\Models\Payable;
use App\Models\MedicalVisit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class AppointmentPaymentDateGuard
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    /**
     * Trả về lý do không thể thanh toán.
     *
     * null = vượt qua kiểm tra ngày hẹn.
     *
     * Không thay thế các kiểm tra:
     * quyền, trạng thái, số tiền, chống thu trùng.
     */
    public function unavailableReason(Payable $payable, ?CarbonInterface $at = null): ?string
    {
        $payable->loadMissing('medicalVisit.appointment');

        $visit = $payable->medicalVisit;

        if (! $visit) {
            return 'Không xác định được lượt khám của khoản thu.'
                . ' Vui lòng liên hệ bộ phận tiếp đón.';
        }

        $today = ($at?->toImmutable() ?? CarbonImmutable::now())->setTimezone(self::TIMEZONE)->toDateString();
        $issued = ($payable->generated_at ?? $payable->created_at)?->setTimezone(self::TIMEZONE)->toDateString();
        $visitIsOpen = in_array($visit->status?->name, MedicalVisit::OPEN_STATES, true);
        if ($visit->status?->name === 'INACTIVE') {
            return 'Lượt khám đã ngừng hoạt động.';
        }
        $appointmentDate = $visit->appointment?->appointment_date;
        if ($visit->appointment_id && ! $appointmentDate) {
            return 'Không xác định được ngày hẹn khám.';
        }
        if ($appointmentDate?->toDateString() > $today) {
            return 'Chưa đến ngày hẹn khám '.$appointmentDate->format('d/m/Y').'.';
        }
        if ($issued !== null && ($issued > $today || ($issued < $today && ! $visitIsOpen))) {
            return $issued < $today ? 'Đã quá ngày phát sinh khoản thu. Không thể ghi nhận thanh toán.' : 'Chưa đến ngày phát sinh khoản thu.';
        }
        if (! $visitIsOpen && $payable->payment_type === 'EXAMINATION_FEE' && $appointmentDate && $appointmentDate->toDateString() < $today) {
            return 'Đã quá ngày hẹn khám '.$appointmentDate->format('d/m/Y').'.';
        }

        return null;
    }

    /**
     * Backend bắt buộc từ chối khoản sai ngày.
     */
    public function assertCanPay(Payable $payable, ?CarbonInterface $at = null): void
    {
        $reason = $this->unavailableReason($payable, $at);

        if ($reason !== null) {
            throw ValidationException::withMessages([
                'payment_date' => $reason,
            ]);
        }
    }
}
