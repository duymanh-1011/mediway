@php
    $selectedMedicineId = is_scalar($item['medicine_id'] ?? null) ? (string) $item['medicine_id'] : '';
    $selectedMedicine = $selectedMedicineId !== '' ? $medicines->firstWhere('id', $selectedMedicineId) : null;
@endphp
<details class="prescription-medicine" data-prescription-item open
    @if ($errors->has("items.$index") || $errors->has("items.$index.*")) data-prescription-item-error @endif>
    <summary data-prescription-item-name>{{ $selectedMedicine?->name ?? 'Chưa chọn thuốc' }}</summary>
    <div class="prescription-medicine__fields">
        <div class="form-group">
            <label for="medicine-{{ $index }}">Thuốc <span aria-hidden="true">*</span></label>
            <select id="medicine-{{ $index }}" name="items[{{ $index }}][medicine_id]" class="form-control" required>
                <option value="">Chọn thuốc</option>
                @foreach ($medicines as $medicine)
                    <option value="{{ $medicine->id }}" data-medicine-name="{{ $medicine->name }}" data-prices="{{ json_encode($medicine->salePrices(), JSON_UNESCAPED_UNICODE) }}" @selected($selectedMedicineId === (string) $medicine->id)>{{ $medicine->medicine_code }} - {{ $medicine->name }}{{ $medicine->strength ? ' · '.$medicine->strength : '' }}</option>
                @endforeach
            </select>
            @error("items.$index.medicine_id")<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="form-group">
            <label for="usage_unit-{{ $index }}">Đơn vị tính <span aria-hidden="true">*</span></label>
            <select id="usage_unit-{{ $index }}" name="items[{{ $index }}][usage_unit]" class="form-control" required>
                <option value="">Chọn đơn vị đã có giá</option>
                @foreach ($saleUnits as $unit)<option value="{{ $unit }}" @selected(($item['usage_unit'] ?? null) === $unit)>{{ $unit }}</option>@endforeach
            </select>
            <p class="form-help" data-unit-price>Chọn thuốc và đơn vị để xem giá.</p>
            <p class="form-help" data-line-total aria-live="polite"></p>
            @error("items.$index.usage_unit")<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="form-grid">
            @foreach ([
                ['quantity', 'Số lượng', 'number', true, '0.01', '0.01'],
                ['dose_per_use', 'Liều mỗi lần', 'text', true, null, null],
                ['times_per_day', 'Số lần mỗi ngày', 'number', true, '0.01', '0.01'],
                ['duration_days', 'Số ngày dùng', 'number', true, '1', '1'],
                ['usage_method', 'Cách dùng', 'text', true, null, null],
                ['administration_time', 'Thời điểm dùng', 'text', false, null, null],
            ] as [$field, $label, $type, $required, $min, $step])
                <div class="form-group">
                    <label for="{{ $field }}-{{ $index }}">{{ $label }} @if ($required)<span aria-hidden="true">*</span>@endif</label>
                    <input id="{{ $field }}-{{ $index }}" name="items[{{ $index }}][{{ $field }}]" type="{{ $type }}" class="form-control" value="{{ is_scalar($item[$field] ?? null) ? $item[$field] : '' }}" @if ($required) required @endif @if ($min) min="{{ $min }}" @endif @if ($step) step="{{ $step }}" @endif @if ($field === 'quantity') aria-describedby="quantity-help-{{ $index }}" @endif>
                    @if ($field === 'quantity')<p id="quantity-help-{{ $index }}" class="form-help" data-quantity-help aria-live="polite">Số lượng cấp phát tính theo đơn vị đã chọn.</p>@endif
                    @error("items.$index.$field")<p class="field-error">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        <div class="form-group">
            <label for="instructions-{{ $index }}">Hướng dẫn thêm</label>
            <textarea id="instructions-{{ $index }}" name="items[{{ $index }}][usage_instructions]" class="form-control" rows="2">{{ is_scalar($item['usage_instructions'] ?? null) ? $item['usage_instructions'] : '' }}</textarea>
            @error("items.$index.usage_instructions")<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button type="button" class="admin-btn admin-btn-danger" data-remove-prescription-item>Xóa thuốc</button>
    </div>
</details>
