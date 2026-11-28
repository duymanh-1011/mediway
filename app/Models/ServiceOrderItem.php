<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceOrderItem extends Model
{
    public const RESOLVED_STATUSES = ['COMPLETED', 'CANCELLED'];

    public const TECHNICAL_STAGES = [
        'INACTIVE' => 'Lượt khám đã ngừng hoạt động',
        'READY' => 'Sẵn sàng thực hiện',
        'WAITING_PAYMENT' => 'Chờ thanh toán',
        'PROCESSING' => 'Đang thực hiện',
        'COMPLETED' => 'Đã hoàn tất',
        'CANCELLED' => 'Đã hủy',
    ];

    protected $table = 'service_order_items';

    protected $fillable = [
        'service_order_id',
        'medical_service_id',
        'service_status_id',
        'price_at_order',
        'started_at',
        'completed_at',
        'performed_by_employee_id',
        'performed_by_doctor_id',
        'execution_notes',
    ];

    protected $casts = [
        'price_at_order' => 'decimal:2',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function scopePerformed(Builder $items): Builder
    {
        return $items->where(fn ($q) => $q->whereNotNull('started_at')->orWhereNotNull('completed_at')
            ->orWhereHas('result')->orWhereHas('serviceStatus', fn ($s) => $s->whereIn('name', ['PROCESSING', 'COMPLETED'])));
    }

    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->whereHas('serviceStatus', fn (Builder $status): Builder => $status->whereNotIn('name', self::RESOLVED_STATUSES));
    }

    public function scopeVisibleToTechnician(Builder $query, Employee $employee): Builder
    {
        return $query->where(fn (Builder $items) => $items->whereNull('performed_by_employee_id')
            ->orWhere('performed_by_employee_id', $employee->id));
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->serviceStatus?->name, ['PENDING', 'CANCELLED'], true)
            && ($this->serviceStatus?->name === 'CANCELLED' || $this->serviceStatus?->allows_transition)
            && ! $this->started_at && ! $this->completed_at && ! $this->result;
    }

    public function technicalStage(): string
    {
        $status = $this->serviceStatus?->name;
        if ($this->serviceOrder?->status === 'CANCELLED') {
            return 'CANCELLED';
        }
        if ($status === 'PENDING' && $this->serviceOrder?->medicalVisit?->status?->name === 'INACTIVE') {
            return 'INACTIVE';
        }
        if ($status === 'PENDING') {
            return $this->payable?->paymentStatus?->allows_service_execution ? 'READY' : 'WAITING_PAYMENT';
        }

        return $status ?? '';
    }

    /**
     * Phiếu chỉ định chứa dịch vụ này.
     */
    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(
            ServiceOrder::class,
            'service_order_id'
        );
    }

    /**
     * Dịch vụ y tế.
     *
     * medical_service_id -> medical_services.id
     */
    public function medicalService(): BelongsTo
    {
        return $this->belongsTo(
            MedicalService::class,
            'medical_service_id'
        );
    }

    /**
     * Trạng thái thực hiện dịch vụ.
     */
    public function serviceStatus(): BelongsTo
    {
        return $this->belongsTo(
            ServiceStatus::class,
            'service_status_id'
        );
    }

    /**
     * Nhân viên thực hiện dịch vụ.
     *
     * performed_by_employee_id có thể NULL.
     */
    public function performer(): BelongsTo
    {
        return $this->belongsTo(
            Employee::class,
            'performed_by_employee_id'
        );
    }

    public function performerDoctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'performed_by_doctor_id');
    }

    /**
     * Kết quả của dịch vụ.
     *
     * service_results.service_order_item_id là UNIQUE.
     */
    public function result(): HasOne
    {
        return $this->hasOne(
            ServiceResult::class,
            'service_order_item_id'
        );
    }

    /**
     * Khoản phải thanh toán của dịch vụ.
     *
     * payables.service_order_item_id là UNIQUE và có thể NULL.
     */
    public function payable(): HasOne
    {
        return $this->hasOne(
            Payable::class,
            'service_order_item_id'
        );
    }
}
