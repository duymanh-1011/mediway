<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePaymentTransactionRequest;
use App\Models\MedicalVisit;
use App\Models\ExaminationRoom;
use App\Models\ExaminationRoomQueue;
use App\Models\QueueStatus;
use App\Models\Payable;
use App\Models\PaymentStatus;
use App\Models\PaymentTransaction;
use App\Models\ServiceOrderItem;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentTransactionController extends Controller
{
    /**
     * Danh sách giao dịch thanh toán.
     */
    public function index(Request $request)
    {
        $query = PaymentTransaction::query()
            ->leftJoin(
                'payables',
                'payables.id',
                '=',
                'payment_transactions.payable_id'
            )
            ->leftJoin(
                'medical_visits',
                'medical_visits.id',
                '=',
                'payables.medical_visit_id'
            )
            ->leftJoin(
                'employees',
                'employees.id',
                '=',
                'payment_transactions.collected_by_employee_id'
            )
            ->leftJoin('qr_payments', 'qr_payments.id', '=', 'payment_transactions.qr_payment_id')
            ->select([
                'payment_transactions.*',
                'payables.payable_code',
                'payables.payment_type',
                'medical_visits.visit_code',
                'employees.employee_code',
                'employees.full_name as collector_name',
                'qr_payments.order_code as qr_order_code',
            ]);

        /*
        |--------------------------------------------------------------------------
        | Tìm kiếm
        |--------------------------------------------------------------------------
        */
        if ($request->filled('q')) {
            $keyword = trim($request->q);

            $query->where(function ($subQuery) use ($keyword) {
                $subQuery
                    ->where(
                        'payment_transactions.transaction_code',
                        'like',
                        '%'.$keyword.'%'
                    )
                    ->orWhere(
                        'payables.payable_code',
                        'like',
                        '%'.$keyword.'%'
                    )
                    ->orWhere(
                        'medical_visits.visit_code',
                        'like',
                        '%'.$keyword.'%'
                    )
                    ->orWhere(
                        'payment_transactions.provider_transaction_code',
                        'like',
                        '%'.$keyword.'%'
                    );
                if (ctype_digit($keyword) && strlen($keyword) <= 10) {
                    $subQuery->orWhere('qr_payments.order_code', (int) $keyword);
                }
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Lọc phương thức
        |--------------------------------------------------------------------------
        */
        if ($request->filled('payment_method')) {
            $query->where(
                'payment_transactions.payment_method',
                $request->payment_method
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Lọc kết quả
        |--------------------------------------------------------------------------
        */
        if ($request->filled('transaction_result')) {
            $query->where(
                'payment_transactions.transaction_result',
                $request->transaction_result
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Lọc ngày bắt đầu giao dịch
        |--------------------------------------------------------------------------
        */
        if ($request->filled('date_from')) {
            $query->whereDate(
                'payment_transactions.started_at',
                '>=',
                $request->date_from
            );
        }

        if ($request->filled('date_to')) {
            $query->whereDate(
                'payment_transactions.started_at',
                '<=',
                $request->date_to
            );
        }

        $paymentMethods = PaymentTransaction::query()
            ->whereNotNull('payment_method')
            ->distinct()
            ->orderBy('payment_method')
            ->pluck('payment_method');

        $transactionResults = PaymentTransaction::query()
            ->whereNotNull('transaction_result')
            ->distinct()
            ->orderBy('transaction_result')
            ->pluck('transaction_result');

        $transactions = $query
            ->orderByDesc('payment_transactions.started_at')
            ->orderByDesc('payment_transactions.id')
            ->paginate(15)
            ->withQueryString();

        return view(
            'admin.payment-transactions.index',
            compact(
                'transactions',
                'paymentMethods',
                'transactionResults'
            )
        );
    }

    /**
     * Form ghi nhận thanh toán.
     */
    public function create(Payable $payable)
    {
        $payable->load([
            'paymentStatus',
            'medicalVisit',
            'serviceOrderItem.medicalService',
            'serviceOrderItem.serviceOrder',
        ]);

        $currentStatus =
            $payable->paymentStatus?->name;

        /*
        |--------------------------------------------------------------------------
        | Khoản đã thanh toán
        |--------------------------------------------------------------------------
        */
        if ($currentStatus === 'PAID') {
            return redirect()
                ->route(
                    'admin.payables.show',
                    $payable->id
                )
                ->with(
                    'error',
                    'Khoản phải thanh toán này đã được thanh toán.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Khoản đã hủy
        |--------------------------------------------------------------------------
        */
        if ($currentStatus === 'CANCELLED') {
            return redirect()
                ->route(
                    'admin.payables.show',
                    $payable->id
                )
                ->with(
                    'error',
                    'Khoản phải thanh toán này đã bị hủy.'
                );
        }

        if ($reason = app(\App\Services\AppointmentPaymentDateGuard::class)->unavailableReason($payable)) {
            return redirect()->route('admin.payables.show', $payable->id)
                ->with('error', $reason)
                ->withErrors(['payment_date' => $reason]);
        }

        $employees = Employee::activeCashiers()->orderBy('full_name')->get(['id', 'employee_code', 'full_name']);

        $isService = $payable->payment_type === 'SERVICE_FEE';
        $servicePayables = $isService
            ? Payable::query()->outstandingServiceFeesForVisit($payable->medicalVisit)
                ->with('serviceOrderItem.medicalService')
                ->orderBy('id')
                ->get()
                ->reject(fn (Payable $fee) => $fee->isOverdue())
                ->values()
            : collect();
        $activeQr = \App\Models\QrPayment::supports($payable)
            ? \App\Models\QrPayment::blocking()
                ->where('medical_visit_id', $payable->medical_visit_id)
                ->with('items')
                ->first()
            : null;
        $reservedPayableIds = $activeQr?->items
            ->pluck('payable_id')
            ->map(fn ($id) => (int) $id)
            ->all() ?? [];
        $qrAvailable = \App\Models\QrPayment::supports($payable)
            && ! $activeQr
            && \App\Services\QrPaymentService::driver() !== null;

        return view(
            'admin.payment-transactions.create',
            compact('payable', 'employees', 'isService', 'servicePayables', 'activeQr', 'reservedPayableIds', 'qrAvailable')
        );
    }

    /**
     * Ghi nhận thanh toán thành công.
     */
    public function store(
        StorePaymentTransactionRequest $request,
        Payable $payable
    ) {
        $payable->load([
            'paymentStatus',
        ]);

        $currentStatus =
            $payable->paymentStatus?->name;

        /*
        |--------------------------------------------------------------------------
        | Không cho thu lại khoản đã thanh toán
        |--------------------------------------------------------------------------
        */
        if ($currentStatus === 'PAID') {
            return redirect()
                ->route(
                    'admin.payables.show',
                    $payable->id
                )
                ->with(
                    'error',
                    'Khoản phải thanh toán này đã được thanh toán.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Không cho thanh toán khoản đã hủy
        |--------------------------------------------------------------------------
        */
        if ($currentStatus === 'CANCELLED') {
            return redirect()
                ->route(
                    'admin.payables.show',
                    $payable->id
                )
                ->with(
                    'error',
                    'Khoản phải thanh toán này đã bị hủy.'
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Trạng thái PAID
        |--------------------------------------------------------------------------
        */
        $data = $request->validated();
        $isService = $payable->payment_type === 'SERVICE_FEE';
        $payableIds = array_map('intval', $data['payable_ids'] ?? [$payable->id]);

        if ($data['payment_method'] === 'QR') {
            $collector = Employee::activeCashiers()->findOrFail($request->validated('collected_by_employee_id'));
            $qr = app(\App\Services\QrPaymentService::class)->create(
                $payable->medicalVisit, $collector, $isService ? $payableIds : [$payable->id],
                $data['payment_content'] ?? null, $data['notes'] ?? null,
            );
            return to_route('admin.payments.qr.show', $qr);
        }

        $collection = app(\App\Services\PaymentCollectionService::class);
        $usesServiceSelection = $isService
            && (array_key_exists('payable_ids', $data) || $request->has('selection_submitted'));
        $transaction = $usesServiceSelection
            ? $collection->collectServiceFees($request, $payable->medicalVisit, $payableIds, $data)
            : $collection->collect($request, $payable, $data);

        $response = $transaction->cash_payment_batch_id
            ? to_route('admin.payment-transactions.receipt', $transaction)
            : to_route('admin.payment-transactions.show', $transaction);

        return $response->with(
            'success',
            count($payableIds) > 1
                ? 'Đã ghi nhận thanh toán cho các khoản dịch vụ đã chọn.'
                : 'Đã ghi nhận thanh toán thành công cho khoản thu này.'
        );
    }

    /**
     * Chi tiết giao dịch.
     */
    public function show(int $id)
    {
        $transaction =
            PaymentTransaction::query()
                ->with([
                    'payable.paymentStatus',
                    'qrPayment.items:id,qr_payment_id,payable_id',
                ])
                ->findOrFail($id);

        $payable =
            $transaction->payable;

        /*
        |--------------------------------------------------------------------------
        | Lượt khám liên quan
        |--------------------------------------------------------------------------
        */
        $visit = null;

        if ($payable) {
            $visit =
                DB::table('medical_visits')
                    ->where(
                        'id',
                        $payable
                            ->medical_visit_id
                    )
                    ->select([
                        'id',
                        'visit_code',
                    ])
                    ->first();
        }

        /*
        |--------------------------------------------------------------------------
        | Nhân viên thu tiền
        |--------------------------------------------------------------------------
        */
        $collector = null;

        if (
            $transaction
                ->collected_by_employee_id
        ) {
            $collector =
                DB::table('employees')
                    ->where(
                        'id',
                        $transaction
                            ->collected_by_employee_id
                    )
                    ->select([
                        'id',
                        'employee_code',
                        'full_name',
                    ])
                    ->first();
        }

        return view(
            'admin.payment-transactions.show',
            compact(
                'transaction',
                'payable',
                'visit',
                'collector'
            )
        );
    }

    public function receipt(PaymentTransaction $transaction, \App\Support\Payments\ReceiptViewData $receipts)
    {
        return response()->view('employee.payments.receipt', [
            ...$receipts->forTransaction($transaction),
            'receiptBackUrl' => route('admin.payment-transactions.show', $transaction),
            'receiptBackLabel' => 'Quay lại giao dịch',
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Ghi Audit Log cho giao dịch thanh toán.
     */
}
