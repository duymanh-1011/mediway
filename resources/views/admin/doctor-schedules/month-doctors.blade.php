@extends('admin.layouts.app')

@section('title', 'Lịch làm việc bác sĩ')

@section('breadcrumb')
    <strong aria-current="page">Lịch làm việc bác sĩ</strong>
@endsection

@section('content')
    <div class="page-header">
        <h1 class="page-title">Lịch làm việc bác sĩ</h1>
        <div class="header-actions">
            <a class="admin-btn admin-btn-primary" href="{{ route('admin.doctor-schedules.month.shift-hours.edit') }}">Cấu hình giờ làm việc</a>
        </div>
    </div>
    <section class="admin-card schedule-upload-card">
        <h2>Nhập lịch bác sĩ từ Excel</h2>
        <p class="form-help">Mỗi sheet dùng mã bác sĩ làm tên. Điền mã phòng theo từng ca LÀM và chọn GIỮ NGUYÊN cho ca không cần đổi.</p>
        <form class="admin-filter-form schedule-upload-form" data-schedule-upload method="POST" enctype="multipart/form-data" action="{{ route('admin.doctor-schedules.month.batch.import') }}">
            @csrf
            <div class="admin-filter-field schedule-upload-month">
                <label for="import-month">Tháng làm việc</label>
                <input id="import-month" name="month" type="month" value="{{ old('month', $month ?? today()->format('Y-m')) }}" required>
            </div>
            <div class="admin-filter-field schedule-upload-file">
                <span id="workbook-label" class="form-label">Tệp lịch chung</span>
                <div class="schedule-upload-picker" role="group" aria-labelledby="workbook-label">
                    <input id="workbook" name="workbook" type="file" accept=".xlsx" hidden>
                    <button type="button" class="admin-btn admin-btn-secondary" data-select-workbook aria-describedby="workbook-name">Chọn tệp Excel</button>
                    <span id="workbook-name" aria-live="polite">Chưa chọn tệp</span>
                </div>
            </div>
            <div class="admin-filter-actions">
                <button class="admin-btn admin-btn-primary" type="submit" data-apply-workbook disabled>Xác nhận nhập lịch</button>
                <a class="admin-btn admin-btn-secondary" data-schedule-template href="{{ route('admin.doctor-schedules.month.batch.template', ['month' => $month ?? today()->format('Y-m')]) }}">Tải mẫu Excel</a>
            </div>
        </form>
        <div role="status" aria-live="polite" aria-atomic="true"><p class="schedule-upload-status" data-upload-status></p></div>
    </section>
    @component('admin.layouts.partials.filter-panel', ['title' => 'Bộ lọc bác sĩ', 'description' => 'Lọc theo họ tên hoặc mã bác sĩ.'])
        <form class="admin-filter-form" data-filter-fields="1" method="GET" action="{{ route('admin.doctor-schedules.month.index') }}">
            @if($month)
                <input type="hidden" name="month" value="{{ $month }}">
            @endif
            <div class="admin-filter-field">
                <label for="keyword">Tên hoặc mã bác sĩ</label>
                <input type="text" id="keyword" name="keyword" value="{{ $keyword }}" maxlength="100">
            </div>
            @include('admin.layouts.partials.filter-actions', ['resetUrl' => route('admin.doctor-schedules.month.index', ['month' => $month])])
        </form>
    @endcomponent
    <section class="card admin-list-panel">
        @include('admin.layouts.partials.list-heading', ['listTitle' => 'Danh sách bác sĩ'])
        <div class="admin-list-table-wrap">
            <table class="admin-table admin-list-table schedule-doctor-table" data-mobile-records>
                <thead>
                    <tr>
                        <th scope="col">Mã bác sĩ</th>
                        <th scope="col">Họ và tên</th>
                        <th scope="col">Chuyên khoa</th>
                        <th scope="col" class="schedule-doctor-actions">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($doctors as $doctor)
                        <tr>
                            <td>@include('admin.layouts.partials.record-code', ['code' => $doctor->doctor_code])</td><td>{{ $doctor->full_name }}</td>
                            <td>{{ $doctor->specialty?->name ?? 'Chưa phân công' }}</td>
                            <td class="schedule-doctor-actions">
                                <a class="admin-btn admin-btn-detail" href="{{ route('admin.doctor-schedules.month.show', [$doctor, 'month' => $month]) }}">Xem lịch làm việc bác sĩ</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Không tìm thấy bác sĩ phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $doctors->links('admin.layouts.partials.pagination') }}
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-schedule-upload]');
            const input = form.querySelector('#workbook');
            const month = form.elements.month;
            const filename = form.querySelector('#workbook-name');
            const confirm = form.querySelector('[data-apply-workbook]');
            const choose = form.querySelector('[data-select-workbook]');
            const template = form.querySelector('[data-schedule-template]');
            const card = form.closest('.schedule-upload-card');
            const status = card.querySelector('[data-upload-status]');
            let submitting = false;
            const sync = () => {
                const file = input.files[0];
                filename.textContent = file?.name ?? 'Chưa chọn tệp';
                confirm.disabled = submitting || !file || !month.validity.valid;
                const url = new URL(template.href);
                if (month.value) url.searchParams.set('month', month.value);
                else url.searchParams.delete('month');
                template.href = url.href;
            };
            const setSubmitting = (busy) => {
                submitting = busy;
                form.setAttribute('aria-busy', String(busy));
                choose.disabled = busy;
                status.textContent = busy ? 'Đang nhập lịch bác sĩ… Tệp nhiều bác sĩ có thể mất vài phút. Vui lòng giữ trang này mở.' : '';
                sync();
            };
            card.addEventListener('submit', (event) => {
                if (event.target !== form || event.defaultPrevented) return;
                if (submitting || !input.files.length || !month.validity.valid) {
                    event.preventDefault();
                    return;
                }
                setSubmitting(true);
            });
            choose.addEventListener('click', () => input.click());
            input.addEventListener('change', sync);
            month.addEventListener('input', sync);
            window.addEventListener('pageshow', () => setSubmitting(false));
            sync();
        })();
    </script>
@endpush
