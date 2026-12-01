import { normalizeLookup } from './admin-lookups.js';

export function initializeDoctorMedicineFilter() {
    const form = document.querySelector('[data-doctor-medicine-filter]');
    if (!form) return;

    const catalog = JSON.parse(form.dataset.medicineLookup);
    const controls = form.querySelector('[data-medicine-filter-controls]');
    const search = controls.querySelector('input');
    const group = controls.querySelector('select');
    const clear = controls.querySelector('[data-clear-medicine-filter]');
    const status = controls.querySelector('[data-medicine-filter-status]');
    const rows = form.querySelector('[data-prescription-items]');
    const originalOptions = new WeakMap();
    const medicineSelect = 'select[name$="[medicine_id]"]';

    function filterMedicines() {
        const terms = normalizeLookup(search.value).split(/\s+/).filter(Boolean);
        const matches = new Set();
        const selects = rows.querySelectorAll(medicineSelect);
        for (const select of selects) {
            if (!originalOptions.has(select)) {
                originalOptions.set(select, [...select.options].map((option) => ({
                    option,
                    keywords: normalizeLookup(`${option.textContent} ${catalog[option.value]?.ingredient ?? ''}`),
                })));
            }

            const selected = select.value;
            const visible = originalOptions.get(select).filter(({ option, keywords }) => {
                if (!option.value) return true;

                const inGroup = !group.value || catalog[option.value]?.groups.includes(group.value);
                if (inGroup && terms.every((term) => keywords.includes(term))) {
                    matches.add(option.value);
                    return true;
                }

                return option.value === selected;
            });
            select.replaceChildren(...visible.map(({ option }) => option));
            select.value = selected;
        }

        status.textContent = matches.size ? `${matches.size} thuốc phù hợp` : 'Không tìm thấy thuốc phù hợp.';
        clear.disabled = !search.value && !group.value;
    }

    search.addEventListener('input', filterMedicines);
    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') event.preventDefault();
    });
    group.addEventListener('change', filterMedicines);
    clear.addEventListener('click', () => {
        search.value = '';
        group.value = '';
        filterMedicines();
        search.focus();
    });
    rows.addEventListener('change', (event) => {
        if (event.target.matches(medicineSelect)) filterMedicines();
    });
    form.addEventListener('click', (event) => {
        if (event.target.closest('[data-add-prescription-item]')) filterMedicines();
    });

    controls.hidden = false;
    filterMedicines();
}
