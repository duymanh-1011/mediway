<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    protected $table = 'payment_transactions';

    protected $fillable = [
        'transaction_code',
        'payable_id',
        'qr_payment_id',
        'cash_payment_batch_id',
        'amount',
        'payment_method',
        'transaction_result',
        'provider_transaction_code',
        'started_at',
        'paid_at',
        'confirmed_at',
        'collected_by_employee_id',
        'payment_content',
        'failure_reason',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'started_at' => 'datetime',
        'paid_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    /**
     * Khoản phải thanh toán.
     */
    public function payable(): BelongsTo
    {
        return $this->belongsTo(
            Payable::class,
            'payable_id'
        );
    }

    public function qrPayment(): BelongsTo
    {
        return $this->belongsTo(QrPayment::class);
    }

    public function paidQrForReceipt(Payable $payable): ?QrPayment
    {
        if ($this->transaction_result !== 'SUCCESS' || $this->payment_method !== 'QR'
            || (int) $this->payable_id !== (int) $payable->id || ! QrPayment::supports($payable)) {
            return null;
        }

        $payment = $this->qrPayment;
        if ($payment?->status !== 'PAID' || (int) $payment->medical_visit_id !== (int) $payable->medical_visit_id) {
            return null;
        }

        return $payment->items->contains('payable_id', $payable->id) ? $payment : null;
    }

    public function cashPaymentBatch(): BelongsTo
    {
        return $this->belongsTo(CashPaymentBatch::class);
    }

    /**
     * Nhân viên thu tiền.
     *
     * collected_by_employee_id có thể NULL
     * đối với giao dịch tự động / QR.
     */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(
            Employee::class,
            'collected_by_employee_id'
        );
    }
}
