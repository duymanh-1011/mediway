@extends('admin.layouts.app')
@section('admin-page', 'payment-transactions-create')

@section(
    'title',
    'Thanh toán khoản phải thu - Mediway'
)

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Bảng điều khiển</a>
    <span aria-hidden="true">/</span>
    <span>Thanh toán</span>
    <span aria-hidden="true">/</span>
    <strong aria-current="page">@include('admin.layouts.partials.record-code', ['code' => $payable->payable_code])</strong>
@endsection


@section('content')

    @php
        $serviceItem =
            $payable->serviceOrderItem;

        $service =
            $serviceItem?->medicalService;

        $order =
            $serviceItem?->serviceOrder;

        $selectedServiceIds = array_map('intval', (array) old('payable_ids', [$payable->id]));
        $selectedServicePayables = $isService
            ? $servicePayables->whereIn('id', $selectedServiceIds)->whereNotIn('id', $reservedPayableIds)->values()
            : collect();
        $selectedServiceTotal = $selectedServicePayables->sum('amount');
    @endphp


    <div class="page-header">

        <div>

            <h1 class="page-title">
                Ghi nhận thanh toán
            </h1>

            <p class="page-description">
                Xác nhận thanh toán cho khoản
                @include('admin.layouts.partials.record-code', ['code' => $payable->payable_code]).
            </p>

        </div>


        <div>

            <a
                href="{{ route(
                    'admin.payables.show',
                    $payable->id
                ) }}"
                class="admin-btn admin-btn-secondary"
            >← Quay lại</a>

        </div>

    </div>


    @if ($errors->any())

        <div class="payment-alert payment-alert-error">

            <strong>
                Không thể ghi nhận thanh toán.
            </strong>

            <ul>

                @foreach ($errors->all() as $error)

                    <li>
                        {{ \App\Models\AdminDisplay::text($error) }}
                    </li>

                @endforeach

            </ul>

        </div>

    @endif


    <div class="payment-grid">

        <div class="card">

            <h3 class="section-title">
                Thông tin khoản phải thanh toán
            </h3>


            <div class="detail-row">

                <span>
                    Mã khoản
                </span>

                <strong>
                    @include('admin.layouts.partials.record-code', ['code' => $payable->payable_code])
                </strong>

            </div>


            <div class="detail-row">

                <span>
                    Loại khoản thu
                </span>

                <strong>
                    {{ \App\Models\AdminDisplay::label($payable->payment_type) }}
                </strong>

            </div>


            <div class="detail-row">

                <span>
                    Mô tả
                </span>

                <strong>
                    {{ $payable->description }}
                </strong>

            </div>


            <div class="detail-row">

                <span>
                    Trạng thái
                </span>

                <strong>@include('admin.layouts.partials.status-badge', ['badgeCode' => $payable ->paymentStatus ?->name ?? '—', 'badgeContext' => 'payment'])</strong>

            </div>


            <div class="detail-row">

                <span>
                    {{ $isService ? 'Số tiền của dịch vụ này' : 'Số tiền' }}
                </span>

                <strong class="payment-amount">
                    {{ number_format(
                        (float) $payable->amount,
                        0,
                        ',',
                        '.'
                    ) }}
                    đ
                </strong>

            </div>

        </div>


        <div class="card">

            <h3 class="section-title">
                Nguồn phát sinh
            </h3>


            <div class="detail-row">

                <span>
                    Lượt khám
                </span>

                <strong>
                    @include('admin.layouts.partials.record-code', ['code' => $payable
                        ->medicalVisit
                        ?->visit_code
                        ?? '—'])
                </strong>

            </div>


            <div class="detail-row">

                <span>
                    Phiếu chỉ định
                </span>

                <strong>
                    @include('admin.layouts.partials.record-code', ['code' => $order
                        ?->service_order_code
                        ?? '—'])
                </strong>

            </div>


            <div class="detail-row">

                <span>
                    Dịch vụ
                </span>

                <strong>
                    @include('admin.layouts.partials.record-code', ['code' => $service
                        ?->service_code
                        ?? '—'])

                    @if ($service)

                        -

                        {{ $service->name }}

                    @endif
                </strong>

            </div>

        </div>

    </div>


    <form novalidate
        method="POST"
        action="{{ route(
            'admin.payables.payment-transactions.store',
            $payable
        ) }}"
        class="card payment-form-card"
    >

        @csrf

        @if ($isService)
            <input type="hidden" name="selection_submitted" value="1">
        @endif


        <h3 class="section-title">
            Thông tin thanh toán
        </h3>

        @if ($activeQr)
            <div class="payment-warning" role="status">
                Lượt khám đang có phiếu QR chờ xử lý.
                <a href="{{ route('admin.payments.qr.show', $activeQr) }}">Mở phiếu QR</a>
            </div>
        @endif

        @if ($isService)
            <fieldset class="admin-service-payment-selection">
                <legend>Chọn dịch vụ cần thanh toán</legend>
                @if ($servicePayables->count() > 1 && $servicePayables->whereNotIn('id', $reservedPayableIds)->count() <= 100)
                    <label class="admin-service-payment-select-all">
                        <input type="checkbox" data-admin-service-select-all>
                        Chọn tất cả dịch vụ có thể thu
                    </label>
                @elseif ($servicePayables->count() > 100)
                    <p class="form-help">Mỗi lần thanh toán có thể chọn tối đa 100 dịch vụ.</p>
                @endif
                <div class="admin-service-payment-list">
                    @forelse ($servicePayables as $servicePayable)
                        @php($reserved = in_array((int) $servicePayable->id, $reservedPayableIds, true))
                        <label class="admin-service-payment-option">
                            <input type="checkbox" name="payable_ids[]" value="{{ $servicePayable->id }}"
                                data-admin-service-item data-amount="{{ $servicePayable->amount }}"
                                @checked($selectedServicePayables->contains('id', $servicePayable->id))
                                @disabled($reserved)>
                            <span><strong>{{ $servicePayable->displayContent() }}</strong>
                                <small>{{ $servicePayable->payable_code }}@if ($reserved) · Đang có trong phiếu QR @endif</small></span>
                            <strong>{{ number_format((float) $servicePayable->amount, 0, ',', '.') }} đ</strong>
                        </label>
                    @empty
                        <p class="form-help">Không còn khoản phí dịch vụ nào có thể thanh toán.</p>
                    @endforelse
                </div>
                @error('payable_ids')<div class="field-error">{{ $message }}</div>@enderror
            </fieldset>
        @endif


        <div class="form-grid">

            <div class="form-group">

                <label for="payment_method">
                    Phương thức thanh toán
                    <span class="required">*</span>
                </label>

                <select
                    id="payment_method"
                    name="payment_method"
                    class="form-control"
                    required
                >

                    <option value="">
                        -- Chọn phương thức --
                    </option>

                    <option
                        value="CASH"
                        @selected(
                            old('payment_method')
                            ===
                            'CASH'
                        )
                    >
                        Tiền mặt
                    </option>

                    @if ($qrAvailable)
                        <option value="QR" @selected(old('payment_method') === 'QR')>Chuyển khoản QR</option>
                    @endif

                </select>
@error('payment_method')<div class="field-error">{{ $message }}</div>@enderror

            </div>


            <div class="form-group">

                <label for="admin-payment-total">{{ $isService ? 'Tổng tiền dịch vụ đã chọn' : 'Số tiền thanh toán' }}</label>

                <input
                    type="text"
                    class="form-control"
                    id="admin-payment-total"
                    value="{{ number_format((float) ($isService ? $selectedServiceTotal : $payable->amount), 0, ',', '.') }} đ"
                    data-admin-payment-total
                    readonly
                >

                <div class="form-help">
                    {{ $isService ? 'Tổng tiền được tính từ các dịch vụ đã chọn.' : 'Số tiền được lấy trực tiếp từ khoản phải thu, không thể thay đổi tại màn hình này.' }}
                </div>

            </div>

        </div>


        <div class="form-group">
            <label for="collected_by_employee_id">Nhân viên thu ngân xác nhận giao dịch <span class="required">*</span></label>
            <select id="collected_by_employee_id" name="collected_by_employee_id" class="form-control" required>
                <option value="">-- Chọn nhân viên thu ngân --</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" @selected((string) old('collected_by_employee_id') === (string) $employee->id)>{{ $employee->employee_code }} - {{ $employee->full_name }}</option>
                @endforeach
            </select>
            <div class="form-help">Chọn nhân viên thu ngân thực tế xác nhận việc thu tiền. Tài khoản đang thao tác cũng được ghi vào nhật ký.</div>
            @if ($employees->isEmpty())<div class="field-error">Chưa có nhân viên thu ngân đang hoạt động để xác nhận giao dịch.</div>@endif
            @error('collected_by_employee_id')<div class="field-error">{{ $message }}</div>@enderror
        </div>

        <div class="form-group section-field">

            <label for="provider_transaction_code">
                Mã giao dịch nhà cung cấp
            </label>

            <input
                id="provider_transaction_code"
                type="text"
                name="provider_transaction_code"
                class="form-control"
                maxlength="120"
                value="{{ old(
                    'provider_transaction_code'
                ) }}"
                placeholder="Có thể để trống với tiền mặt"
            >
@error('provider_transaction_code')<div class="field-error">{{ $message }}</div>@enderror

        </div>


        <div class="form-group section-field">

            <label for="payment_content">
                Nội dung thanh toán
            </label>

            <input
                id="payment_content"
                type="text"
                name="payment_content"
                class="form-control"
                maxlength="255"
                value="{{ old(
                    'payment_content'
                ) }}"
                placeholder="Ví dụ: Thanh toán phí dịch vụ xét nghiệm"
            >
@error('payment_content')<div class="field-error">{{ $message }}</div>@enderror

        </div>


        <div class="form-group section-field">

            <label for="notes">
                Ghi chú
            </label>

            <textarea
                id="notes"
                name="notes"
                class="form-control"
                rows="4"
                placeholder="Nhập ghi chú nếu có..."
            >{{ old('notes') }}</textarea>
@error('notes')<div class="field-error">{{ $message }}</div>@enderror

        </div>


        <div class="payment-warning" data-payment-confirmation>

            <strong>
                Xác nhận giao dịch
            </strong>

            <p>
                Khi xác nhận, hệ thống sẽ tạo giao dịch thành công
                và chuyển khoản phải thanh toán sang trạng thái đã thanh toán.
            </p>

            <label class="confirm-row">

                <input
                    type="checkbox"
                    name="confirm_payment"
                    value="1"
                    required
                >

                <span>
                    Tôi xác nhận khoản tiền này đã được thanh toán.
                </span>

            </label>

        </div>


        <div class="form-actions">

            <a
                href="{{ route(
                    'admin.payables.show',
                    $payable->id
                ) }}"
                class="admin-btn admin-btn-secondary"
            >Hủy</a>

            <button
                type="submit"
                class="admin-btn admin-btn-primary"
                @disabled($isService && $selectedServicePayables->isEmpty())
            >
                Tiếp tục thanh toán
            </button>

        </div>

    </form>

    @if ($isService)
        <script>
            (() => {
                const form = document.querySelector('.payment-form-card');
                const items = [...form.querySelectorAll('[data-admin-service-item]')];
                const selectAll = form.querySelector('[data-admin-service-select-all]');
                const total = form.querySelector('[data-admin-payment-total]');
                const submit = form.querySelector('[type="submit"]');
                const confirmation = form.querySelector('[name="confirm_payment"]');
                const money = new Intl.NumberFormat('vi-VN');

                const refreshSelection = () => {
                    const selected = items.filter(item => item.checked);
                    const amount = selected.reduce((sum, item) => sum + Number(item.dataset.amount || 0), 0);
                    total.value = `${money.format(amount)} đ`;
                    submit.disabled = selected.length === 0;
                    if (selectAll) {
                        const selectable = items.filter(item => !item.disabled);
                        selectAll.checked = selectable.length > 0 && selectable.every(item => item.checked);
                        selectAll.indeterminate = selectable.some(item => item.checked) && !selectAll.checked;
                    }
                    if (confirmation) confirmation.checked = false;
                };

                items.forEach(item => item.addEventListener('change', refreshSelection));
                selectAll?.addEventListener('change', () => {
                    items.filter(item => !item.disabled).forEach(item => item.checked = selectAll.checked);
                    refreshSelection();
                });
                refreshSelection();
            })();
        </script>
    @endif

    <script>
        const method = document.querySelector('#payment_method');
        const confirmation = document.querySelector('[data-payment-confirmation]');
        const reference = document.querySelector('#provider_transaction_code');
        const description = confirmation.querySelector('p');
        const acknowledgement = confirmation.querySelector('.confirm-row span');
        const cashDescription = description.textContent.trim();
        const cashAcknowledgement = acknowledgement.textContent.trim();
        const cashPlaceholder = reference.placeholder;
        let cashReference = reference.value;

        function updateConfirmation() {
            const qr = method.value === 'QR';
            if (qr && !reference.readOnly) cashReference = reference.value;
            reference.readOnly = qr;
            reference.value = qr ? '' : cashReference;
            reference.placeholder = qr ? 'Tự động cập nhật sau khi đối soát QR' : cashPlaceholder;
            description.textContent = qr ? 'Hệ thống tạo mã QR và ghi nhận thanh toán sau khi xác minh giao dịch.' : cashDescription;
            acknowledgement.textContent = qr ? 'Tôi xác nhận thông tin khoản thu để tạo mã QR.' : cashAcknowledgement;
        }
        method.addEventListener('change', () => {
            confirmation.querySelector('input').checked = false;
            updateConfirmation();
        });
        updateConfirmation();
    </script>

@endsection
