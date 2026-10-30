document.addEventListener('DOMContentLoaded', () => {
    const studioSearch = document.querySelector('[data-admin-studio-search]');
    const studioRows = Array.from(document.querySelectorAll('[data-admin-studio-row]'));
    const studioCount = document.querySelector('[data-admin-studio-count]');
    const noStudioResults = document.querySelector('[data-admin-studio-empty]');

    const normalize = (value) => value.toLocaleLowerCase().trim();

    if (studioSearch) {
        const filterStudios = () => {
            const query = normalize(studioSearch.value);
            let visible = 0;
            studioRows.forEach((row) => {
                const matches = normalize(row.dataset.search || row.textContent).includes(query);
                row.hidden = !matches;
                if (matches) visible++;
            });
            if (studioCount) studioCount.textContent = `${visible} ${visible === 1 ? 'studio' : 'studios'}`;
            if (noStudioResults) noStudioResults.hidden = visible > 0;
        };
        studioSearch.addEventListener('input', filterStudios);
    }

    document.querySelectorAll('[data-owner-search]').forEach((searchInput) => {
        const transferForm = searchInput.closest('.admin-studio-transfer-form');
        const ownerSelect = transferForm?.querySelector('select[name="owner_id"]');
        if (!ownerSelect) return;

        searchInput.addEventListener('input', () => {
            const query = normalize(searchInput.value);
            Array.from(ownerSelect.options).forEach((option, index) => {
                if (index === 0) {
                    option.hidden = false;
                    return;
                }
                option.hidden = !normalize(option.textContent || '').includes(query);
            });
            if (ownerSelect.selectedOptions[0]?.hidden) ownerSelect.value = '';
        });
    });
});
