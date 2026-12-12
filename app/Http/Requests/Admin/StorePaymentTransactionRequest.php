<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Employee;
use App\Models\Payable;
use Closure;

class StorePaymentTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $payable = $this->route('payable');
        $isService = $payable instanceof Payable && $payable->payment_type === 'SERVICE_FEE';

        return [
            'collected_by_employee_id' => ['bail', 'required', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if (! Employee::activeCashiers()->whereKey($value)->exists()) {
                    $fail('Vui lòng chọn nhân viên thu ngân đang hoạt động.');
                }
            }],
            'payment_method' => [
                'required',
                Rule::in([
                    'CASH',
                    ...(\App\Services\QrPaymentService::driver() && \App\Models\QrPayment::supports($this->route('payable')) ? ['QR'] : []),
                ]),
            ],

            'payable_ids' => [
                Rule::requiredIf($isService && $this->has('selection_submitted')),
                'array',
                'min:1',
                'max:100',
                Rule::prohibitedIf(! $isService),
            ],
            'payable_ids.*' => ['required', 'integer', 'distinct', 'min:1'],

            'provider_transaction_code' => [
                'nullable',
                'string',
                'max:120',
            ],

            'payment_content' => [
                'nullable',
                'string',
                'max:255',
            ],

            'notes' => [
                'nullable',
                'string',
            ],

            'confirm_payment' => [
                'accepted',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'collected_by_employee_id.required' => 'Vui lòng chọn nhân viên thu ngân xác nhận giao dịch.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',

            'payment_method.in' => 'Vui lòng chọn phương thức thanh toán từ các lựa chọn có sẵn.',
            'payable_ids.required' => 'Vui lòng chọn ít nhất một dịch vụ cần thanh toán.',
            'payable_ids.min' => 'Vui lòng chọn ít nhất một dịch vụ cần thanh toán.',
            'payable_ids.max' => 'Có thể thanh toán tối đa 100 dịch vụ trong một lần.',

            'provider_transaction_code.max' => 'Mã giao dịch nhà cung cấp không được vượt quá 120 ký tự.',

            'payment_content.max' => 'Nội dung thanh toán không được vượt quá 255 ký tự.',

            'confirm_payment.accepted' => 'Vui lòng xác nhận thông tin thanh toán trước khi lưu giao dịch.',
        ];
    }

    public function attributes(): array
    {
        return [
            'payment_method' => 'phương thức thanh toán',

            'provider_transaction_code' => 'mã giao dịch nhà cung cấp',

            'payment_content' => 'nội dung thanh toán',

            'notes' => 'ghi chú',
        ];
    }
}
