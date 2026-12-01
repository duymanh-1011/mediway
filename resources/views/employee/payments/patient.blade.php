@extends('employee.layout')
@section('title', 'Khoản phải thu của bệnh nhân')
@push('styles')
    @vite(['resources/css/employee-payments.css', 'resources/css/employee/payments/index.css'])
@endpush
@section('content')
    <div class="f08">
        <section class="f08-hero">
            <a href="{{ route('employee.payments.index', $backQuery) }}">← Danh sách bệnh nhân</a>
            <h1>{{ $patient->full_name }}</h1>
            <p>Mã bệnh nhân {{ $patient->patient_code }}</p>
        </section>
        <section class="f08-panel">
            <div class="f08-panel-head"><h2>Danh sách khoản phải thu</h2></div>
            <div class="f08-tablewrap">
                <table class="f08-patient-table" data-mobile-records>
                    <thead><tr><th>Khoản thu / lượt khám</th><th>Nội dung</th><th>Số tiền</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr></thead>
                    <tbody>
                        @forelse ($payables as $payable)
                            @php
                                $successful = $payable->transactions->where('transaction_result', 'SUCCESS');
                                $status = $payable->paymentStatus?->name;
                                $paid = $status === 'PAID' || $successful->isNotEmpty();
                                $cancelled = $status === 'CANCELLED' || $payable->serviceOrderItem?->serviceStatus?->name === 'CANCELLED';
                                $open = !$paid && !$cancelled && in_array($status, ['PENDING', 'UNPAID'], true) && $payable->amount > 0;
                                $dateReason = $open ? app(\App\Services\AppointmentPaymentDateGuard::class)->unavailableReason($payable) : null;
                                $params = ['payable' => $payable, ...$backQuery];
                            @endphp
                            <tr>
                                <td><strong>{{ $payable->payable_code }}</strong><span class="f08-sub">{{ $payable->medicalVisit->visit_code }}</span></td>
                                <td>{{ $payable->displayContent() }}</td>
                                <td class="f08-money">{{ number_format($payable->amount, 0, ',', '.') }} đ</td>
                                <td>
                                    <span class="f08-pill {{ $paid ? 'paid' : ($cancelled ? 'cancelled' : 'pending') }}">{{ $paid ? 'Đã thanh toán' : ($cancelled ? 'Đã hủy' : \App\Models\AdminDisplay::label($status, 'payment')) }}</span>
                                    @foreach ($successful as $transaction)
                                        <span class="f08-sub">{{ \App\Models\AdminDisplay::label($transaction->payment_method) }}@if ($transaction->collector) · {{ $transaction->collector->full_name }}@endif</span>
                                    @endforeach
                                </td>
                                <td>{{ $payable->generated_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td><div class="f08-row-actions">
                                    @if ($dateReason)
                                        <span class="f08-sub">{{ $dateReason }}</span>
                                    @endif
                                    <a class="f08-detail-btn" href="{{ route('employee.payments.show', $params) }}">Chi tiết khoản thu</a>
                                </div></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="f08-empty">Bệnh nhân chưa có khoản phải thu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('employee.payments._pagination', ['pages' => $payables, 'unit' => 'khoản'])
        </section>
    </div>
@endsection
