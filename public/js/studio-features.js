document.addEventListener('DOMContentLoaded', () => {
    const iconPreview = row => {
        const select = row.querySelector('select[name*="[icon]"]');
        const icon = row.querySelector('[data-facility-icon]');
        if (select && icon) icon.className = `bi ${select.selectedOptions[0]?.dataset.icon || 'bi-check-circle'} studio-feature-row-icon`;
    };

    document.querySelectorAll('[data-feature-list]').forEach(list => {
        const form = list.closest('form');
        const resetRow = row => row.querySelectorAll('input').forEach(input => {
            if (input.type === 'checkbox') input.checked = input.defaultChecked;
            else if (input.type !== 'hidden') input.value = '';
        });
        const reindex = () => {
            const type = list.dataset.featureList;
            list.querySelectorAll('.studio-feature-row').forEach((row, index) => {
                row.querySelectorAll('[name]').forEach(field => {
                    if (type === 'facility') field.name = field.name.replace(/custom_facilities\[\d+\]/, `custom_facilities[${index}]`);
                    if (type === 'equipment') {
                        const key = field.tagName === 'SELECT' ? 'icon' : (field.type === 'checkbox' || field.type === 'hidden' ? 'included' : 'name');
                        field.name = `equipment[${index}][${key}]`;
                    }
                });
            });
        };

        list.querySelectorAll('.studio-feature-row').forEach(row => {
            iconPreview(row);
            row.querySelector('select')?.addEventListener('change', () => iconPreview(row));
            row.querySelector('.studio-feature-remove')?.addEventListener('click', () => {
                if (list.querySelectorAll('.studio-feature-row').length > 1) row.remove();
                else resetRow(row);
                reindex();
            });
        });

        form?.querySelectorAll(`[data-feature-add="${list.dataset.featureList}"]`).forEach(button => {
            button.addEventListener('click', () => {
                const template = list.querySelector('.studio-feature-row');
                if (!template) return;
                const row = template.cloneNode(true);
                row.querySelectorAll('input').forEach(input => {
                    if (input.type === 'checkbox') input.checked = input.defaultChecked;
                    else if (input.type !== 'hidden') input.value = '';
                    input.removeAttribute('id');
                });
                row.querySelectorAll('select').forEach(select => { select.selectedIndex = 0; });
                row.querySelector('.studio-feature-remove')?.addEventListener('click', () => {
                    if (list.querySelectorAll('.studio-feature-row').length > 1) row.remove();
                    else resetRow(row);
                    reindex();
                });
                row.querySelector('select')?.addEventListener('change', () => iconPreview(row));
                list.appendChild(row);
                reindex();
                iconPreview(row);
                row.querySelector('input')?.focus();
            });
        });
        reindex();
    });
});
