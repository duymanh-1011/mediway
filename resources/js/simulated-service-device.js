const measurementColumns = ['name', 'value', 'unit', 'reference', 'flag'];

function addMeasurementRow(table) {
    const body = table.querySelector('tbody');
    const index = body.rows.length;
    const limit = Number(table.dataset.measurementLimit);
    if (index >= limit) return null;

    const row = body.rows[0].cloneNode(true);
    const defaults = { unit: table.dataset.defaultUnit, reference: table.dataset.defaultReference };
    row.querySelectorAll('input').forEach((input, position) => {
        const column = measurementColumns[position];
        input.name = `template_values[${table.dataset.measurementField}][${index}][${column}]`;
        input.setAttribute('aria-label', input.getAttribute('aria-label').replace(/\d+$/, String(index + 1)));
        input.defaultValue = defaults[column] || '';
        input.value = input.defaultValue;
    });
    body.append(row);
    if (body.rows.length >= limit) {
        table.parentElement.querySelector('[data-add-measurement]').disabled = true;
    }
    return row;
}

export function fillDeviceValues(form, values) {
    let filled = false;
    for (const [field, value] of Object.entries(values)) {
        const name = `template_values[${field}]`;
        if (!Array.isArray(value)) {
            const input = form.elements.namedItem(name);
            if (input && !input.value.trim() && typeof value === 'string') {
                input.value = value;
                filled = true;
            }
            continue;
        }
        const table = Array.from(form.querySelectorAll('[data-measurement-field]'))
            .find(element => element.dataset.measurementField === field);
        let index = 0;
        for (const row of value) {
            while (true) {
                const rowName = `${name}[${index++}]`;
                if (!form.elements.namedItem(`${rowName}[name]`) && (!table || !addMeasurementRow(table))) break;
                const identifier = form.elements.namedItem(`${rowName}[name]`);
                const result = form.elements.namedItem(`${rowName}[value]`);
                if (identifier.value.trim() || result.value.trim()) continue;
                for (const column of measurementColumns) {
                    const input = form.elements.namedItem(`${rowName}[${column}]`);
                    if (input && typeof row[column] === 'string' && (!input.value.trim() || input.value === input.defaultValue)) {
                        input.value = row[column];
                    }
                }
                filled = true;
                break;
            }
        }
    }
    return filled;
}

export function initializeSimulatedServiceDevice() {
    const panel = document.getElementById('service-result-entry');
    if (!panel) return;
    const form = panel.querySelector('form');
    for (const addButton of form.querySelectorAll('[data-add-measurement]')) {
        const table = addButton.parentElement.querySelector('[data-measurement-field]');
        addButton.disabled = table.querySelector('tbody').rows.length >= Number(table.dataset.measurementLimit);
        addButton.addEventListener('click', () => addMeasurementRow(table)?.querySelector('input').focus());
    }

    const button = panel.querySelector('[data-device-receive]');
    if (!button) return;
    const status = panel.querySelector('[data-device-status]');
    const saveButton = form.querySelector('[type="submit"]');
    let received = false;
    button.addEventListener('click', async () => {
        if (received || button.disabled) return;
        button.disabled = true;
        saveButton.disabled = true;
        status.classList.remove('is-error');
        status.classList.add('is-loading');
        status.textContent = `Đang nhận dữ liệu từ ${button.dataset.deviceName}…`;
        try {
            const [response] = await Promise.all([
                fetch(button.dataset.deviceUrl, { headers: { Accept: 'application/json' } }),
                new Promise(resolve => setTimeout(resolve, 700)),
            ]);
            const payload = await response.json().catch(() => null);
            if (!response.ok || payload?.simulated !== true || !payload.template_values) {
                status.classList.add('is-error');
                status.textContent = payload?.message || 'Chưa nhận được dữ liệu từ máy. Vui lòng thử lại.';
                return;
            }
            const filled = fillDeviceValues(form, payload.template_values);
            if (filled) {
                form.elements.confirm_result.checked = false;
                form.elements.received_device_data.value = '1';
            }
            received = filled;
            status.textContent = filled
                ? `Đã nhận dữ liệu từ ${payload.device}. Vui lòng đối chiếu và nhập kết luận trước khi lưu.`
                : 'Các trường tương ứng đã có dữ liệu. Vui lòng kiểm tra nội dung trên phiếu.';
        } catch {
            status.classList.add('is-error');
            status.textContent = 'Chưa nhận được dữ liệu từ máy. Vui lòng thử lại.';
        } finally {
            status.classList.remove('is-loading');
            saveButton.disabled = false;
            button.disabled = received;
        }
    });
}
