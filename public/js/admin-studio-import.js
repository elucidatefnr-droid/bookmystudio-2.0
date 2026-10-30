document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-owner-select]').forEach(select => {
        const row = select.closest('tr');
        const status = row?.querySelector('[data-import-status]');
        const ownerWarning = row?.querySelector('[data-owner-error]');
        const createOwner = row?.querySelector('[data-create-owner]');

        const updateOwnerPreview = () => {
            if (createOwner) select.disabled = createOwner.checked;
            select.classList.toggle('is-assigned', Boolean(select.value));
            if (!status || status.dataset.hasErrors !== '0') return;

            if (select.value || createOwner?.checked) {
                status.textContent = createOwner?.checked ? 'New owner login' : 'Ready to import';
                status.classList.remove('is-owner', 'is-invalid');
                status.classList.add('is-ready');
                if (ownerWarning) ownerWarning.remove();
            } else if (status.textContent === 'Ready to import' && status.dataset.initialStatus !== 'Valid') {
                status.textContent = status.dataset.initialStatus || 'Owner Not Found';
                status.classList.remove('is-ready');
                status.classList.add('is-owner');
            } else if (status.textContent === 'Ready to import' && status.dataset.initialStatus === 'Valid') {
                status.textContent = 'Owner Not Found';
                status.classList.remove('is-ready');
                status.classList.add('is-owner');
            }
            updateImportCounts();
        };

        status?.setAttribute('data-initial-status', status.textContent.trim());
        select.addEventListener('change', updateOwnerPreview);
        createOwner?.addEventListener('change', updateOwnerPreview);
        updateOwnerPreview();
    });

    function updateImportCounts() {
        const statuses = Array.from(document.querySelectorAll('[data-import-status]'));
        const ready = statuses.filter(status => status.classList.contains('is-ready')).length;
        const owners = statuses.filter(status => status.classList.contains('is-owner')).length;
        const invalid = statuses.filter(status => status.classList.contains('is-invalid')).length;
        const values = { total: statuses.length, ready, owner: owners, invalid };
        Object.entries(values).forEach(([name, value]) => {
            const target = document.querySelector(`[data-import-count="${name}"] strong`);
            if (target) target.textContent = String(value);
        });
    }
});
