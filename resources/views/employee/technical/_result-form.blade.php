@if ($canEnterResult)
    @if ($templateAmbiguous)
        <div class="portal-alert portal-alert--warning">Có nhiều mẫu kết quả cùng hiệu lực vào ngày {{ \Illuminate\Support\Carbon::parse($serviceDate)->format('d/m/Y') }}. Vui lòng liên hệ quản trị viên để điều chỉnh thời gian áp dụng.</div>
    @elseif (! $resultTemplate || ! $resultTemplate->is_active)
        <div class="portal-alert portal-alert--warning">Chưa có mẫu kết quả áp dụng cho dịch vụ vào ngày {{ \Illuminate\Support\Carbon::parse($serviceDate)->format('d/m/Y') }}. Vui lòng liên hệ quản trị viên.</div>
    @else
        @php
            $resultFormHasErrors = $errors->any();
            $conclusionField = collect(['conclusion', 'interpretation', 'comment'])
                ->first(fn ($key) => collect($resultTemplate->fields)->contains('key', $key));
        @endphp
        <div class="tech-actions">
            <button type="button" class="portal-btn portal-btn--primary" data-open-result-form aria-expanded="{{ $resultFormHasErrors ? 'true' : 'false' }}" aria-controls="service-result-entry">+ Thêm phiếu kết quả</button>
        </div>
        <section id="service-result-entry" class="tech-panel tech-detail-panel tech-entry-panel" @unless ($resultFormHasErrors) hidden @endunless>
            <div class="tech-entry-heading">
                <div>
                    <h2>Thêm phiếu kết quả</h2>
                    <p>Mẫu áp dụng: <strong>{{ $resultTemplate->name }}</strong></p>
                </div>
                @if (! empty($simulation['template_values']))
                    <button type="button" class="portal-btn portal-btn--secondary" data-device-receive
                        data-device-name="{{ $simulation['device'] }}"
                        data-device-url="{{ route($routePrefix.'.device-data', ['item' => $record->id, 'template_version' => $templateVersion]) }}"
                        aria-describedby="device-notice">
                        Nhận dữ liệu từ máy
                    </button>
                @endif
            </div>
            @if (! empty($simulation['template_values']))
                <p class="tech-device-notice" id="device-notice">{{ $simulation['device'] }} · Dữ liệu thử</p>
                <div role="status" aria-live="polite"><p class="tech-device-status" data-device-status></p></div>
            @endif
            <form method="post" enctype="multipart/form-data" action="{{ route($routePrefix.'.save', $detailQuery) }}" class="tech-form">
                @csrf
                <input type="hidden" name="result_version" value="{{ is_string($submittedVersion) ? $submittedVersion : $currentVersion }}">
                <input type="hidden" name="template_version" value="{{ $templateVersion }}">
                <input type="hidden" name="received_device_data" value="{{ old('received_device_data', '0') }}">
                <p class="tech-field-instructions">Trường có dấu <strong>*</strong> là bắt buộc. Các trường khác có thể để trống khi chưa có thông tin.</p>
                <div class="tech-template-fields">
                @foreach ($resultTemplate->fields as $field)
                    @php
                        $fieldKey = $field['key'];
                        $fieldValue = old('template_values.'.$fieldKey, $result?->template_values[$fieldKey] ?? '');
                        $required = $field['required'] || $fieldKey === $conclusionField;
                        $hint = in_array($field['type'], ['text', 'datetime-local'], true)
                            ? \App\Support\ServiceResultFormFields::inputHint($fieldKey)
                            : null;
                    @endphp
                    <fieldset class="tech-parameter-editor {{ in_array($field['type'], ['textarea', 'measurements'], true) ? 'tech-template-field--wide' : '' }}">
                        <legend id="result-field-{{ $fieldKey }}">{{ $field['label'] }} @if ($required)<span aria-label="bắt buộc">*</span>@endif</legend>
                        @if (($field['type'] ?? '') === 'measurements')
                            <p>Ghi từng chỉ số; khoảng tham chiếu và đánh giá chỉ nhập khi có thông tin được chỉ định.</p>
                            <div class="tech-result-table-wrap tech-template-measurements" data-measurement-field="{{ $fieldKey }}" data-measurement-limit="{{ \App\Models\ServiceResultTemplate::MAX_MEASUREMENT_ROWS }}" data-default-unit="{{ $field['unit'] ?? '' }}" data-default-reference="{{ $field['reference'] ?? '' }}" role="region" aria-label="Bảng {{ $field['label'] }}" tabindex="0">
                                <table class="tech-result-table">
                                    <thead><tr><th>Chỉ số</th><th>Kết quả</th><th>Đơn vị</th><th>Khoảng tham chiếu</th><th>Đánh giá</th></tr></thead>
                                    <tbody>
                                    @for ($rowIndex = 0; $rowIndex < max(1, is_array($fieldValue) ? count($fieldValue) : 0); $rowIndex++)
                                        @php($rowValue = is_array($fieldValue) ? ($fieldValue[$rowIndex] ?? []) : [])
                                        <tr>
                                            <td><input aria-label="Tên chỉ số {{ $rowIndex + 1 }}" name="template_values[{{ $fieldKey }}][{{ $rowIndex }}][name]" maxlength="120" value="{{ $rowValue['name'] ?? '' }}"></td>
                                            <td><input aria-label="Kết quả {{ $rowIndex + 1 }}" name="template_values[{{ $fieldKey }}][{{ $rowIndex }}][value]" maxlength="200" value="{{ $rowValue['value'] ?? '' }}"></td>
                                            <td><input aria-label="Đơn vị {{ $rowIndex + 1 }}" name="template_values[{{ $fieldKey }}][{{ $rowIndex }}][unit]" maxlength="60" value="{{ $rowValue['unit'] ?? ($field['unit'] ?? '') }}"></td>
                                            <td><input aria-label="Khoảng tham chiếu {{ $rowIndex + 1 }}" name="template_values[{{ $fieldKey }}][{{ $rowIndex }}][reference]" maxlength="120" value="{{ $rowValue['reference'] ?? ($field['reference'] ?? '') }}"></td>
                                            <td><input aria-label="Đánh giá {{ $rowIndex + 1 }}" name="template_values[{{ $fieldKey }}][{{ $rowIndex }}][flag]" maxlength="60" value="{{ $rowValue['flag'] ?? '' }}"></td>
                                        </tr>
                                    @endfor
                                    </tbody>
                                </table>
                            </div>
                            <button type="button" class="portal-btn portal-btn--secondary tech-add-measurement" data-add-measurement>Thêm chỉ số</button>
                            @foreach ($errors->get('template_values.'.$fieldKey.'.*') as $messages)
                                <p class="field-error">{{ $messages[0] }}</p>
                            @endforeach
                        @elseif (($field['type'] ?? '') === 'textarea')
                            <textarea aria-labelledby="result-field-{{ $fieldKey }}" name="template_values[{{ $fieldKey }}]" rows="3" maxlength="10000" @required($required)>{{ is_string($fieldValue) ? $fieldValue : '' }}</textarea>
                        @else
                            <input aria-labelledby="result-field-{{ $fieldKey }}"
                                @if ($hint) aria-describedby="result-hint-{{ $fieldKey }}" @endif
                                @if (filled($hint[0] ?? null)) placeholder="{{ $hint[0] }}" @endif
                                type="{{ in_array($field['type'], ['number', 'datetime-local'], true) ? $field['type'] : 'text' }}"
                                name="template_values[{{ $fieldKey }}]" value="{{ is_scalar($fieldValue) ? $fieldValue : '' }}"
                                maxlength="10000" @if (($field['type'] ?? '') === 'number') step="any" @endif @required($required)>
                            @if ($hint)
                                <small id="result-hint-{{ $fieldKey }}">{{ $hint[1] }}</small>
                            @endif
                            @if (filled($field['unit'] ?? null) || filled($field['reference'] ?? null))
                                <small>{{ collect([$field['unit'] ?? null, $field['reference'] ?? null])->filter()->join(' · ') }}</small>
                            @endif
                        @endif
                        @error('template_values.'.$fieldKey)<p class="field-error">{{ $message }}</p>@enderror
                    </fieldset>
                @endforeach
                </div>
                @unless ($conclusionField)
                    <fieldset class="tech-parameter-editor">
                        <legend id="result-conclusion-label">Kết luận dịch vụ <span aria-label="bắt buộc">*</span></legend>
                        <textarea aria-labelledby="result-conclusion-label" name="result_conclusion" rows="3" maxlength="10000" required>{{ old('result_conclusion', $result?->result_conclusion ?? '') }}</textarea>
                        @error('result_conclusion')<p class="field-error">{{ $message }}</p>@enderror
                    </fieldset>
                @endunless
                <div class="tech-upload">
                    <label>Tệp kết quả PDF (không bắt buộc, tối đa 5 MB)<input type="file" name="result_pdf" accept=".pdf,application/pdf"></label>
                    <label>Ảnh kết quả (không bắt buộc, tối đa 2 MB)<input type="file" name="result_image" accept=".jpg,.jpeg,.png,.webp"></label>
                </div>
                <label class="tech-result-confirmation">
                    <input type="checkbox" name="confirm_result" value="1" required>
                    <span>Tôi đã kiểm tra thông tin và xác nhận lưu phiếu kết quả.</span>
                </label>
                <button type="submit" class="portal-btn portal-btn--primary" data-pending-label="Đang lưu…">Lưu phiếu kết quả</button>
            </form>
        </section>
        <script>
            (() => {
                const button = document.querySelector('[data-open-result-form]');
                const form = document.getElementById('service-result-entry');
                button?.addEventListener('click', () => {
                    const open = form.hidden;
                    form.hidden = !open;
                    button.setAttribute('aria-expanded', String(open));
                    if (open) form.querySelector('input:not([type="hidden"]), textarea')?.focus();
                });
            })();
        </script>
    @endif
@endif
