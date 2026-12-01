@extends('employee.layout')

@section('title', 'Quản lý khoản phải thu')

@push('styles')
    @vite(['resources/css/employee-payments.css', 'resources/css/employee/payments/index.css'])
@endpush

@section('content')

    <div class="f08">

        {{-- HEADER --}}
        <section class="f08-hero">

            <a href="{{ route('employee.home') }}">
                ← Tổng quan nhân viên
            </a>

            <h1>Quản lý khoản phải thu</h1>

            <p>Tra cứu bệnh nhân và chọn khoản cần thu theo từng lượt khám.</p>

        </section>

        {{-- TÌM KIẾM VÀ BỘ LỌC --}}
        <section class="f08-panel">

            <div class="f08-panel-head">

                <h2>Tìm kiếm và bộ lọc</h2>

                <span class="f08-note">
                    Có thể kết hợp nhiều bộ lọc.
                    Kết quả luôn theo điều kiện đã chọn.
                </span>

            </div>

            <form method="POST" action="{{ route('employee.payments.filter') }}" id="f08-payable-filter" class="workspace-filter workspace-filter--three-columns" aria-label="Lọc khoản phải thu" autocomplete="off">
                @csrf
                @isset($filters['search'])
                    <input type="hidden" name="search" value="{{ $filters['search'] }}">
                @endisset

                    {{-- TÌM KIẾM --}}
                    <div class="workspace-filter__field workspace-filter__field--search">

                        <label for="f08-q">
                            Tìm kiếm
                        </label>

                        <input id="f08-q" type="search" name="q" maxlength="80" value="{{ $filters['q'] ?? '' }}"
                            placeholder="Tên, mã, CCCD hoặc số điện thoại">

                    </div>

                    {{-- LOẠI KHOẢN THU --}}
                    <div class="workspace-filter__field">

                        <label for="f08-type">
                            Loại khoản thu
                        </label>

                        <select id="f08-type" name="payment_type">

                            <option value="">
                                Tất cả loại khoản thu
                            </option>

                            @foreach ($paymentTypes as $type)

                                                    <option value="{{ $type }}" @selected(
                                                        ($filters['payment_type'] ?? '') === $type
                                                    )>
                                                        {{ match ($type) {
                                    'EXAMINATION_FEE' => 'Phí khám',
                                    'SERVICE_FEE' => 'Phí dịch vụ',
                                    'MEDICINE_FEE' => 'Phí thuốc',
                                    default => $type,
                                } }}
                                                    </option>

                            @endforeach

                        </select>

                    </div>

                    {{-- TRẠNG THÁI --}}
                    <div class="workspace-filter__field">

                        <label for="f08-status">
                            Trạng thái thanh toán
                        </label>

                        <select id="f08-status" name="payment_status_id">

                            <option value="">
                                Tất cả trạng thái
                            </option>

                            @foreach ($paymentStatuses as $paymentStatus)

                                                    <option value="{{ $paymentStatus->id }}" @selected(
                                                        (string) ($filters['payment_status_id'] ?? '')
                                                        === (string) $paymentStatus->id
                                                    )>
                                                        {{ match ($paymentStatus->name) {
                                    'UNPAID' => 'Chưa thanh toán',
                                    'PENDING' => 'Chờ xác nhận',
                                    'PAID' => 'Đã thanh toán',
                                    'CANCELLED' => 'Đã hủy',
                                    default => $paymentStatus->name,
                                } }}
                                                    </option>

                            @endforeach

                        </select>

                    </div>

                    {{-- PHƯƠNG THỨC --}}
                    <div class="workspace-filter__field">

                        <label for="f08-method">
                            Phương thức thanh toán
                        </label>

                        <select id="f08-method" name="payment_method">

                            <option value="">
                                Tất cả phương thức
                            </option>

                            <option value="CASH" @selected(
                                ($filters['payment_method'] ?? '') === 'CASH'
                            )>
                                Tiền mặt
                            </option>

                            <option value="QR" @selected(
                                ($filters['payment_method'] ?? '') === 'QR'
                            )>
                                Chuyển khoản QR
                            </option>

                        </select>

                    </div>

                    {{-- TỪ NGÀY --}}
                    <div class="workspace-filter__field">

                        <label for="f08-from">
                            Từ ngày
                        </label>

                        <input id="f08-from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">

                    </div>

                    {{-- ĐẾN NGÀY --}}
                    <div class="workspace-filter__field">

                        <label for="f08-to">
                            Đến ngày
                        </label>

                        <input id="f08-to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">

                    </div>

                <x-workspace-filter-actions />

            </form>

        </section>

        <section class="f08-panel">
            <div class="f08-panel-head">
                <div>
                    <h2>Danh sách bệnh nhân có khoản phải thu</h2>
                    <span class="f08-note">{{ $patients->total() }} bệnh nhân</span>
                </div>
            </div>
            <div class="f08-tablewrap">
                <table class="f08-patient-table" data-mobile-records>
                    <thead><tr>
                        <th>Bệnh nhân</th><th>Số khoản</th><th>Khoản chưa thu</th>
                        <th>Số tiền còn phải thu</th><th>Phát sinh gần nhất</th><th>Thao tác</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($patients as $patient)
                            <tr>
                                <td><strong>{{ $patient->full_name }}</strong><span class="f08-sub">{{ $patient->patient_code }}</span></td>
                                <td>{{ $patient->charge_count }}</td>
                                <td>{{ $patient->unpaid_count }}</td>
                                <td class="f08-money">{{ number_format($patient->amount_due, 0, ',', '.') }} đ</td>
                                <td>{{ $patient->latest_at ? \Illuminate\Support\Carbon::parse($patient->latest_at)->format('d/m/Y H:i') : '—' }}</td>
                                <td><a class="f08-detail-btn" href="{{ route('employee.payments.patient', ['patient' => $patient, ...$backQuery]) }}">Xem chi tiết</a></td>
                            </tr>
                        @empty
                            <tr><td class="f08-empty" colspan="6">Không tìm thấy khoản phải thu phù hợp với điều kiện lọc.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('employee.payments._pagination', ['pages' => $patients, 'unit' => 'bệnh nhân'])
        </section>
    </div>
@endsection
