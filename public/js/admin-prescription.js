(() => {
    const form = document.querySelector('[data-prescription-form]');
    if (!form) return;
    const container = form.querySelector('[data-prescription-items]');
    const template = form.querySelector('[data-prescription-template]');
    const add = form.querySelector('[data-add-prescription-item]');
    const message = form.querySelector('[data-prescription-limit]');
    const rows = () => Array.from(container.querySelectorAll('[data-prescription-item]'));
    const medicineField = 'select[name$="[medicine_id]"]';
    let wholeUnits = [];
    try { wholeUnits = JSON.parse(form.dataset.wholeUnits || '[]'); } catch (_) {}
    let next = Math.max(-1, ...Array.from(container.querySelectorAll('[name^="items["]')).map((input) => Number(input.name.match(/^items\[(\d+)\]/)?.[1] ?? -1))) + 1;
    const firstInvalidField = () => Array.from(form.elements).find((field) => field.willValidate && !field.validity.valid);
    const lookupInput = (field) => field.closest('.admin-lookup')?.querySelector('[data-lookup-input]');
    function openRow(active) {
        rows().forEach((row) => { row.open = row === active; });
    }
    function refresh() {
        const items = rows();
        items.forEach((row) => { row.querySelector('[data-remove-prescription-item]').disabled = items.length === 1; });
        add.disabled = items.length >= 30;
        message.textContent = items.length >= 30 ? 'Mỗi đơn có tối đa 30 thuốc.' : '';
    }
    add.addEventListener('click', () => {
        if (rows().length >= 30) return;
        const content = template.innerHTML.replaceAll('__INDEX__', String(next++));
        container.insertAdjacentHTML('beforeend', content);
        const row = container.lastElementChild;
        openRow(row);
        const medicine = row.querySelector(medicineField);
        requestAnimationFrame(() => {
            if (row.open) (lookupInput(medicine) || medicine).focus();
        });
        refresh();
    });
    container.addEventListener('click', (event) => {
        const summary = event.target.closest('[data-prescription-item-name]');
        if (summary && !summary.parentElement.open) {
            event.preventDefault();
            openRow(summary.parentElement);
            return;
        }
        const button = event.target.closest('[data-remove-prescription-item]');
        if (!button || rows().length <= 1) return;
        const row = button.closest('[data-prescription-item]');
        const adjacent = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        openRow(adjacent);
        adjacent.querySelector('summary').focus();
        refresh();
    });
    function updateQuantity(row) {
        const unit = row.querySelector('select[name$="[usage_unit]"]').value.trim();
        const input = row.querySelector('input[name$="[quantity]"]');
        const help = row.querySelector('[data-quantity-help]');
        const whole = wholeUnits.includes(unit.toLocaleLowerCase('vi-VN'));
        const value = Number(input.value);
        const invalid = whole && input.value !== '' && (!Number.isInteger(value) || value < 1);
        const error = `Số lượng theo đơn vị ${unit} phải là số nguyên từ 1 trở lên.`;
        input.min = whole ? '1' : '0.01';
        input.step = whole ? '1' : '0.01';
        input.setCustomValidity(invalid ? error : '');
        input.setAttribute('aria-invalid', invalid ? 'true' : 'false');
        help.classList.toggle('field-error', invalid);
        help.textContent = invalid ? error : whole
            ? 'Số lượng cấp phát phải là số nguyên từ 1 trở lên.'
            : 'Số lượng cấp phát tính theo đơn vị đã chọn.';
        return !invalid;
    }
    function updatePrice(row, resetUnit = false) {
        const medicine = row.querySelector(medicineField);
        const unit = row.querySelector('select[name$="[usage_unit]"]');
        const display = row.querySelector('[data-unit-price]');
        const total = row.querySelector('[data-line-total]');
        const quantity = Number(row.querySelector('input[name$="[quantity]"]')?.value);
        let prices = {};
        try { prices = JSON.parse(medicine.selectedOptions[0]?.dataset.prices || '{}'); } catch (_) {}
        if (resetUnit) unit.value = '';
        for (const option of unit.options) {
            if (option.value) option.disabled = !Object.hasOwn(prices, option.value);
        }
        if (unit.value && !Object.hasOwn(prices, unit.value)) unit.value = '';
        const validQuantity = updateQuantity(row);
        display.textContent = unit.value && Object.hasOwn(prices, unit.value)
            ? 'Đơn giá: ' + new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 2 }).format(Number(prices[unit.value])) + ' đ / ' + unit.value
            : 'Chọn thuốc và đơn vị đã có giá. Nếu thiếu giá, hãy cập nhật danh mục thuốc.';
        total.textContent = validQuantity && unit.value && Number.isFinite(quantity) && quantity > 0 && Object.hasOwn(prices, unit.value)
            ? 'Thành tiền dự kiến: ' + new Intl.NumberFormat('vi-VN').format(Math.round(Number(prices[unit.value]) * quantity)) + ' đ'
            : '';
    }
    container.addEventListener('change', (event) => {
        const row = event.target.closest('[data-prescription-item]');
        if (!row) return;
        if (event.target.matches(medicineField)) {
            row.querySelector('[data-prescription-item-name]').textContent =
                event.target.selectedOptions[0]?.dataset.medicineName || 'Chưa chọn thuốc';
            updatePrice(row, true);
        }
        if (event.target.matches('select[name$="[usage_unit]"]')) updatePrice(row);
    });
    container.addEventListener('input', (event) => {
        if (event.target.matches('input[name$="[quantity]"]')) updatePrice(event.target.closest('[data-prescription-item]'));
    });
    form.addEventListener('invalid', (event) => {
        const row = event.target.closest('[data-prescription-item]');
        if (row && event.target === firstInvalidField()) openRow(row);
    }, true);
    form.addEventListener('submit', (event) => {
        if (!form.noValidate) return;
        rows().forEach(updateQuantity);
        const field = firstInvalidField();
        const row = field?.closest('[data-prescription-item]');
        if (!row) return;

        event.preventDefault();
        openRow(row);
        const lookup = lookupInput(field);
        if (lookup) lookup.focus();
        else field.reportValidity();
    }, true);
    rows().forEach((row) => updatePrice(row));
    openRow(container.querySelector('[data-prescription-item-error]') || container.lastElementChild);
    refresh();
})();
