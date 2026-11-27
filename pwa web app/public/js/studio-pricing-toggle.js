document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-price-toggle]').forEach(toggle => {
        const form = toggle.form;
        const fields = form?.querySelector('[data-price-fields]');
        const rate = fields?.querySelector('[data-hourly-rate]');
        const note = form?.querySelector('[data-price-note]');
        if (!fields || !rate) return;

        const update = () => {
            const showPrice = toggle.checked;
            fields.hidden = !showPrice;
            rate.disabled = !showPrice;
            rate.required = showPrice;
            if (note) note.hidden = showPrice;
        };

        toggle.addEventListener('change', update);
        update();
    });
});
