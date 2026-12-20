<?php

namespace App\Console\Commands;

use App\Models\MedicalVisit;
use App\Models\Payable;
use App\Models\QrPayment;
use App\Services\PayableCancellation;
use App\Services\QrPaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpireDailyCare extends Command
{
    protected $signature = 'care:expire-overnight {--dry-run : Chỉ đếm dữ liệu cần xử lý}';
    protected $description = 'Xử lý khoản thu quá ngày của lượt đã đóng; giữ lượt đang mở để nhân viên đối chiếu.';

    public function handle(QrPaymentService $gateway, PayableCancellation $cancellations): int
    {
        $reason = 'Đã sang ngày mới, khoản thu chưa được thanh toán.';
        $open = fn ($q) => $q->whereHas('status', fn ($status) => $status->whereIn('name', MedicalVisit::OPEN_STATES));
        $stale = fn ($q) => $open($q)->whereRaw('COALESCE(checked_in_at, medical_visits.created_at) < ?', [today()->toDateTimeString()]);
        $overdue = fn ($q) => $q->overdueUnpaid()->whereDoesntHave('medicalVisit', $open);
        if ($this->option('dry-run')) {
            $this->info('Khoản thu quá ngày đủ điều kiện xử lý: '.$overdue(Payable::query())->count().'. Lượt đang mở qua ngày cần đối chiếu: '.$stale(MedicalVisit::query())->count().'.');
            return self::SUCCESS;
        }

        $failed = false;
        $candidates = MedicalVisit::whereHas('payables', $overdue);
        foreach ($candidates->lazyById(100) as $candidate) {
            try {
                // Resolve provider state outside database locks, including transfers received before midnight.
                $reservations = QrPayment::where('medical_visit_id', $candidate->id)->whereIn('status', ['CREATING', 'PENDING'])
                    ->whereHas('items.payable', $overdue)->get();
                foreach ($reservations as $qr) {
                    try {
                        $gateway->cancel($qr);
                    } catch (ValidationException $e) {
                        if (! in_array($qr->refresh()->status, ['PAID', 'REVIEW'], true)) {
                            report($e);
                            $failed = true;
                        }
                    }
                }

                DB::transaction(function () use ($candidate, $cancellations, $open, $reason) {
                    $visit = MedicalVisit::whereKey($candidate->id)->lockForUpdate()->firstOrFail();
                    $reserved = QrPayment::blocking()->where('medical_visit_id', $visit->id)->with('items')->get()
                        ->flatMap(fn ($qr) => $qr->items->pluck('payable_id'));
                    if ($open(MedicalVisit::whereKey($visit->id))->exists()) {
                        return;
                    }
                    foreach ($visit->payables()->overdueUnpaid()->whereNotIn('id', $reserved)->orderBy('id')->get() as $fee) {
                        $cancellations->cancel($fee, $reason, expiry: true);
                    }
                }, 3);
            } catch (\Throwable $e) {
                report($e);
                $this->error('Chưa xử lý xong lượt khám '.$candidate->visit_code.'.');
                $failed = true;
            }
        }
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
