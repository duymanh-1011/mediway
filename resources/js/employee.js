import { initializeResponsiveTables } from './responsive-tables.js';
import './walk-in-reception.js';
import { initializeServiceOrderPicker } from './service-order-picker.js';
import { initializeSimulatedServiceDevice } from './simulated-service-device.js';
import { initializeDoctorMedicineFilter } from './doctor-medicine-filter.js';
import { normalizeLookup } from './admin-lookups.js';

initializeResponsiveTables('.f08 table[data-mobile-records]');
initializeServiceOrderPicker();
initializeSimulatedServiceDevice();
initializeDoctorMedicineFilter();

document.querySelectorAll('[data-disease-search]').forEach((lookup) => {
    const input = lookup.querySelector('[data-disease-search-input]');
    const select = lookup.querySelector('[data-disease-search-options]');
    const message = lookup.querySelector('[data-disease-search-message]');
    if (!input || !select) return;
    const options = [...select.options].filter((option) => option.value !== '');
    const update = () => {
        const needle = normalizeLookup(input.value);
        let matches = 0;
        options.forEach((option) => {
            const text = normalizeLookup(option.textContent + ' ' + (option.dataset.search || ''));
            const matched = !needle || text.includes(needle) || option.value === select.value;
            option.hidden = !matched;
            if (matched) matches++;
        });
        if (message) message.textContent = needle && matches === 0 ? 'Không tìm thấy bệnh phù hợp.' : needle ? 'Có ' + matches + ' kết quả phù hợp.' : '';
    };
    input.addEventListener('input', update);
    update();
});

document.querySelectorAll('[data-workspace-dialog]').forEach((button) => {
    const dialog = document.getElementById(button.dataset.workspaceDialog);
    if (!dialog) return;

    button.addEventListener('click', () => {
        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) dialog.showModal();
            return;
        }

        const description = document.getElementById(dialog.getAttribute('aria-describedby'));
        if (window.confirm(description.textContent)) {
            dialog.querySelector('form[method="post"]').requestSubmit();
        }
    });
});

document.querySelectorAll('[data-payable-cancel]').forEach((control) => {
    const dialog = control.querySelector('dialog');
    const open = () => {
        if (!dialog.open) dialog.showModal();
    };

    control.querySelector('[data-cancel-open]').addEventListener('click', open);
    if (control.hasAttribute('data-reopen')) open();
});

// Sau khi lưu, trở lại đúng phần của đúng lượt khám; không lưu nội dung bệnh án trong trình duyệt.
const doctorWorkspace = document.querySelector('[data-doctor-workspace]');
const doctorReturn = document.querySelector('[data-doctor-return]');
const doctorVisit = doctorWorkspace || doctorReturn;
if (doctorVisit) {
    const key = `doctor-visit-section:${doctorVisit.dataset.visitId}`;
    const remember = (section) => {
        try { sessionStorage.setItem(key, section); } catch { /* Liên kết vẫn hoạt động nếu bộ nhớ bị chặn. */ }
    };
    if (doctorWorkspace) {
        doctorWorkspace.querySelectorAll('.doctor-visit__section[id] form').forEach((form) => {
            form.addEventListener('submit', () => remember(form.closest('.doctor-visit__section').id));
        });
        let target = null;
        try { target = sessionStorage.getItem(key); sessionStorage.removeItem(key); } catch { /* Bỏ qua khi không dùng được sessionStorage. */ }
        const section = target && document.getElementById(target);
        // Khi có lỗi, để thông báo ở đầu trang được nhìn thấy trước.
        if (section && !document.querySelector('.employee-main > .portal-alert--error')) {
            const success = document.querySelector('.employee-main > .portal-alert--success');
            if (success) {
                const notice = document.createElement('p');
                notice.className = 'portal-alert portal-alert--success';
                notice.textContent = success.textContent.trim();
                section.querySelector('h2')?.after(notice);
            }
            section.scrollIntoView();
        }
    } else {
        doctorReturn.querySelector('form')?.addEventListener('submit', () => remember(doctorReturn.dataset.doctorReturn));
    }
}

// Chỉ hiện phần hẹn tái khám khi được chọn; máy chủ vẫn kiểm tra dữ liệu.
document.querySelectorAll('[data-doctor-conclusion]').forEach((form) => {
    const toggle = form.querySelector('[data-follow-up-toggle]');
    const fields = form.querySelector('[data-follow-up-fields]');
    if (!toggle || !fields) return;
    const updateFollowUp = () => { fields.hidden = !toggle.checked; };
    toggle.addEventListener('change', updateFollowUp);
    updateFollowUp();
});

const menu = document.querySelector('.employee-menu');
if (menu) {
    const wide = window.matchMedia('(min-width: 901px)');
    menu.open = wide.matches;
    wide.addEventListener('change', (event) => { menu.open = event.matches; });
}

// Thêm hoặc xóa dòng chỉ số; đánh số lại để máy chủ nhận đúng danh sách.
document.querySelectorAll('[data-parameter-editor]').forEach((editor) => {
    const list = editor.querySelector('[data-parameter-list]');
    const template = editor.querySelector('[data-parameter-template]');
    const add = editor.querySelector('[data-add-parameter]');
    const renumber = () => {
        const rows = [...list.querySelectorAll('[data-parameter-row]')];
        rows.forEach((row, index) => row.querySelectorAll('input').forEach((input) => {
            const field = input.dataset.field || input.name.match(/\[(name|value|unit)\]$/)?.[1];
            if (field) input.name = `parameters[${index}][${field}]`;
        }));
        add.disabled = rows.length >= 30;
    };
    add.addEventListener('click', () => {
        if (list.children.length >= 30) return;
        list.append(template.content.cloneNode(true));
        renumber();
        list.lastElementChild.querySelector('input')?.focus();
    });
    list.addEventListener('click', (event) => {
        if (!event.target.closest('[data-remove-parameter]')) return;
        event.target.closest('[data-parameter-row]').remove();
        renumber();
        add.focus();
    });
    renumber();
});

// Mỗi lần thêm hoặc xóa, đánh lại tên trường để máy chủ nhận đủ các dòng.
document.querySelectorAll('[data-detail-editor]').forEach((editor) => {
    const list = editor.querySelector('[data-detail-list]');
    const template = editor.querySelector('[data-detail-template]');
    const add = editor.querySelector('[data-add-detail]');
    const renumber = () => {
        const rows = [...list.querySelectorAll('[data-detail-row]')];
        rows.forEach((row, index) => row.querySelectorAll('input, textarea').forEach((input) => {
            const field = input.dataset.field || input.name.match(/\[(name|value)\]$/)?.[1];
            if (field) input.name = `details[${index}][${field}]`;
        }));
        add.disabled = rows.length >= 30;
    };
    add.addEventListener('click', () => {
        if (list.children.length >= 30) return;
        list.append(template.content.cloneNode(true));
        renumber();
        list.lastElementChild.querySelector('input')?.focus();
    });
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-detail]');
        if (!button) return;
        button.closest('[data-detail-row]').remove();
        renumber();
        add.focus();
    });
    renumber();
});
