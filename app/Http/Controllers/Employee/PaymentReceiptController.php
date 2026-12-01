<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Support\EmployeeAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentReceiptController extends Controller
{
    /**
     * F08: Biên lai thanh toán tiền mặt.
     *
     * Chỉ đọc giao dịch đã thành công.
     * Không cập nhật Payable hoặc PaymentTransaction.
     */
    public function show(
        Request $request,
        PaymentTransaction $transaction
    ): Response|RedirectResponse {
        $user = $request->user();
        $access = app(EmployeeAccess::class);

        // Không tin vào việc ẩn nút trên giao diện.
        abort_unless(
            $user
                && $access->allows($user, 'payment.view', $request->session()->get('employee_workspace_mode')),
            403,
            'Bạn không có quyền xem biên lai thanh toán.'
        );

        $employee = $access->employee($user);

        abort_unless($transaction->transaction_result === 'SUCCESS', 404, 'Không tìm thấy hóa đơn hợp lệ.');
        if ($transaction->payment_method === 'QR') {
            $payment = $transaction->payable ? $transaction->paidQrForReceipt($transaction->payable) : null;
            abort_unless($payment, 404);

            return to_route('employee.payments.qr.receipt', $payment);
        }

        $receipt = app(\App\Support\Payments\ReceiptViewData::class);

        return response()->view('employee.payments.receipt', [
            ...$receipt->forTransaction($transaction),
            'employee' => $employee,
        ])->header('Cache-Control', 'private, no-store');
    }
}
