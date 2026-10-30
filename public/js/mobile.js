document.addEventListener('DOMContentLoaded', () => {
    const dateInput = document.getElementById('formBookingDate');
    const strip = document.querySelector('.mobile-date-strip');
    const localDate = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    function renderDates() {
        if (!dateInput || !strip || !dateInput.value) return;
        const anchor = new Date(dateInput.value + 'T12:00:00');
        if (Number.isNaN(anchor.getTime())) return;
        strip.replaceChildren();
        for (let index = 0; index < 5; index++) {
            const date = new Date(anchor);
            date.setDate(anchor.getDate() + index);
            const button = document.createElement('button');
            button.type = 'button';
            button.className = index === 0 ? 'active' : '';
            button.setAttribute('aria-pressed', String(index === 0));
            button.setAttribute('aria-label', date.toLocaleDateString('en-IN', {dateStyle:'full'}));
            const month = document.createElement('span'); month.textContent = date.toLocaleDateString('en-IN', {month:'short'});
            const day = document.createElement('strong'); day.textContent = date.getDate();
            const weekday = document.createElement('span'); weekday.textContent = date.toLocaleDateString('en-IN', {weekday:'short'});
            button.append(month, day, weekday);
            button.addEventListener('click', () => {
                dateInput.value = localDate(date);
                // Keep the visible week in place when picking one of its days.
                strip.querySelectorAll('button').forEach(item => {
                    item.classList.toggle('active', item === button);
                    item.setAttribute('aria-pressed', String(item === button));
                });
                dateInput.dispatchEvent(new Event('change', {bubbles:true}));
            });
            strip.append(button);
        }
    }
    renderDates();
    document.querySelector('[data-open-booking-calendar]')?.addEventListener('click', () => {
        document.querySelector('.booking-date-field')?.classList.toggle('calendar-open');
        if (dateInput?.showPicker) {
            try { dateInput.showPicker(); } catch (_) { dateInput.focus(); }
        } else dateInput?.focus();
    });
    dateInput?.addEventListener('change', () => {
        if (document.querySelector('.booking-date-field.calendar-open')) renderDates();
    });
    document.querySelectorAll('[data-detail-tab]').forEach(tab => {
        tab.addEventListener('click', event => {
            if (!window.matchMedia('(max-width:767.98px)').matches) return;
            event.preventDefault();
            document.querySelectorAll('[data-detail-tab]').forEach(item => {
                item.classList.toggle('active', item === tab);
                if (item === tab) item.setAttribute('aria-current', 'true');
                else item.removeAttribute('aria-current');
            });
            document.querySelectorAll('[data-mobile-panel]').forEach(panel => {
                const active = panel.dataset.mobilePanel === tab.dataset.detailTab;
                panel.classList.toggle('mobile-panel-active', active);
                panel.classList.toggle('mobile-panel-inactive', !active);
            });
        });
    });
    document.querySelectorAll('.mobile-gallery-thumbnails button').forEach(button => {
        button.addEventListener('click', () => document.querySelector('.studio-photo-gallery')?.scrollIntoView({behavior:'smooth'}));
    });
    document.querySelector('[data-share-studio]')?.addEventListener('click', async () => {
        const title = document.querySelector('.studio-detail-heading h1')?.textContent || document.title;
        try {
            if (navigator.share) await navigator.share({title, url:location.href});
            else if (navigator.clipboard) { await navigator.clipboard.writeText(location.href); window.BMSToast?.success('Studio link copied.'); }
            else window.prompt('Copy this studio link:', location.href);
        } catch (error) { if (error.name !== 'AbortError') window.prompt('Copy this studio link:', location.href); }
    });
});
