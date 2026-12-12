<div class="doctor-disease-lookup" data-disease-search>
    <label>Tìm bệnh theo tên, mã hoặc tên gọi khác
        <input type="search" data-disease-search-input autocomplete="off" placeholder="Nhập tên hoặc mã bệnh">
    </label>
    <p class="doctor-disease-lookup__message" data-disease-search-message role="status" aria-live="polite"></p>
    <label>Bệnh <span aria-hidden="true">*</span>
        <select name="disease_id" data-disease-search-options required>
            <option value="">Chọn bệnh</option>
            @if($currentDisease && $currentDisease->status !== 'ACTIVE')
                <option value="{{ $currentDisease->id }}" data-search="{{ $currentDisease->alternative_name }} {{ $currentDisease->common_symptoms }}" @selected((string) $selectedDisease === (string) $currentDisease->id)>{{ $currentDisease->disease_code }} · {{ $currentDisease->name }} (đã ngừng hoạt động)</option>
            @endif
            @foreach($diseases as $disease)
                <option value="{{ $disease->id }}" data-search="{{ $disease->alternative_name }} {{ $disease->common_symptoms }}" @selected((string) $selectedDisease === (string) $disease->id)>{{ $disease->disease_code }} · {{ $disease->name }}</option>
            @endforeach
        </select>
    </label>
</div>
<label>Loại chẩn đoán <span aria-hidden="true">*</span><select name="diagnosis_type" required><option value="">Chọn loại chẩn đoán</option>@foreach($diagnosisTypes as $value => $label)<option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>@endforeach</select></label>
<label>Mức độ nếu có<input name="severity" maxlength="40" value="{{ $severity }}"></label>
<label>Mô tả<textarea name="diagnosis_description" rows="2" maxlength="5000">{{ $description }}</textarea></label>
<label>Ghi chú<textarea name="notes" rows="2" maxlength="5000">{{ $notes }}</textarea></label>
