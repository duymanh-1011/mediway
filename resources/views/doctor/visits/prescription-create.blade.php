@extends('doctor.layout')
@section('title', 'Kê đơn thuốc')
@section('breadcrumb', 'Kê đơn thuốc')

@section('content')
    @php
        $backUrl = route('doctor.visits.show', $record).'#don-thuoc';
        $oldItems = old('items');
        $rows = is_array($oldItems) && $oldItems ? array_slice($oldItems, 0, 30, true) : [[]];
    @endphp

    <section class="tech-page doctor-prescription-page" data-doctor-return="don-thuoc" data-visit-id="{{ $record->id }}">
        <header class="doctor-prescription-header">
            <div>
                <h1>Kê đơn thuốc</h1>
                <p>Nhập đơn thuốc cho lượt khám {{ $record->visit_code }}.</p>
            </div>
            <a class="portal-btn portal-btn--secondary" href="{{ $backUrl }}">← Quay lại</a>
        </header>

        <section class="tech-panel" aria-labelledby="prescription-visit-info">
            <h2 id="prescription-visit-info">Thông tin lượt khám</h2>
            <dl class="doctor-prescription-visit">
                <div><dt>Bệnh nhân</dt><dd>{{ $record->patient?->patient_code }} - {{ $record->patient?->full_name }}</dd></div>
                <div><dt>Bác sĩ kê đơn</dt><dd>{{ $doctor->doctor_code }} - {{ $doctor->full_name }}</dd></div>
            </dl>
        </section>

        @if ($medicines->isEmpty())
            <p class="portal-alert portal-alert--error">Chưa có thuốc đang hoạt động. Vui lòng kiểm tra danh mục thuốc.</p>
        @else
            <form class="tech-form doctor-prescription-form" method="post" action="{{ route('doctor.visits.prescriptions.store', $record) }}"
                data-prescription-form data-doctor-medicine-filter data-medicine-lookup="{{ $medicineLookup->toJson(JSON_UNESCAPED_UNICODE) }}"
                data-whole-units="{{ json_encode(\App\Models\Medicine::WHOLE_QUANTITY_UNITS, JSON_UNESCAPED_UNICODE) }}">
                @csrf
                <section class="tech-panel" aria-labelledby="prescription-medicines">
                    <h2 id="prescription-medicines">Thuốc trong đơn</h2>
                    <p>Chọn đơn vị đã có giá trong danh mục. Các mục có dấu * là bắt buộc.</p>
                    <div class="doctor-medicine-filter" data-medicine-filter-controls hidden>
                        <h3>Bộ lọc thuốc</h3>
                        <div class="doctor-medicine-filter__fields">
                            <div class="form-group">
                                <label for="medicine-search">Tìm thuốc</label>
                                <input id="medicine-search" type="search" placeholder="Tên thuốc, hoạt chất hoặc mã thuốc" autocomplete="off">
                            </div>
                            <div class="form-group">
                                <label for="medicine-group">Nhóm công dụng</label>
                                <select id="medicine-group">
                                    <option value="">Tất cả nhóm</option>
                                    @foreach ($groupLabels as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="doctor-medicine-filter__actions">
                            <button type="button" class="portal-btn portal-btn--secondary" data-clear-medicine-filter>Xóa bộ lọc</button>
                            <p data-medicine-filter-status role="status"></p>
                        </div>
                    </div>
                    <div data-prescription-items>
                        @foreach ($rows as $index => $item)
                            @include('admin.prescriptions._medicine-fields', ['index' => $index, 'item' => is_array($item) ? $item : []])
                        @endforeach
                    </div>
                    <button type="button" class="portal-btn portal-btn--secondary" data-add-prescription-item>Thêm thuốc</button>
                    <template data-prescription-template>@include('admin.prescriptions._medicine-fields', ['index' => '__INDEX__', 'item' => []])</template>
                    <p class="form-help" data-prescription-limit aria-live="polite"></p>
                </section>

                <section class="tech-panel" aria-labelledby="prescription-guidance">
                    <h2 id="prescription-guidance">Hướng dẫn chung</h2>
                    <div class="form-group">
                        <label for="general-instructions">Lời dặn cho bệnh nhân</label>
                        <textarea id="general-instructions" name="general_instructions" rows="3" maxlength="5000">{{ is_string(old('general_instructions')) ? old('general_instructions') : '' }}</textarea>
                        @error('general_instructions')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-group">
                        <label for="doctor-notes">Ghi chú của bác sĩ (bệnh nhân có thể xem)</label>
                        <textarea id="doctor-notes" name="doctor_notes" rows="3" maxlength="5000">{{ is_string(old('doctor_notes')) ? old('doctor_notes') : '' }}</textarea>
                        @error('doctor_notes')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <p>Sau khi lưu đơn, hệ thống khóa sửa hoặc hủy đơn, sửa nội dung khám và chẩn đoán, và thêm chỉ định dịch vụ trong lượt khám này.</p>
                    <label class="doctor-prescription-confirm">
                        <input type="checkbox" name="confirm_create" value="1" @checked(in_array(old('confirm_create'), ['1', 1, true, 'yes', 'on'], true))
                            required @error('confirm_create') aria-invalid="true" aria-describedby="prescription-confirm-error" @enderror>
                        <span>Tôi đã kiểm tra thông tin thuốc và xác nhận tạo đơn.</span>
                    </label>
                    @error('confirm_create')<p id="prescription-confirm-error" class="field-error" role="alert">{{ $message }}</p>@enderror
                </section>

                <div class="tech-actions doctor-prescription-actions">
                    <a class="portal-btn portal-btn--secondary" href="{{ $backUrl }}">Hủy</a>
                    <button type="submit" class="portal-btn portal-btn--primary">Lưu đơn thuốc</button>
                </div>
            </form>
        @endif
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-prescription.js') }}" defer></script>
@endpush
