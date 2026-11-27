(() => {
    const viewport = document.querySelector('.bms-category-viewport');
    const track = viewport?.querySelector('.bms-category-grid');
    if (!viewport || !track || track.dataset.carouselReady === 'true') return;

    const cards = Array.from(track.children);
    if (cards.length < 2) return;

    track.dataset.carouselReady = 'true';
    cards.forEach((card) => {
        const clone = card.cloneNode(true);
        clone.classList.add('bms-category-card--clone');
        clone.setAttribute('aria-hidden', 'true');
        clone.setAttribute('tabindex', '-1');
        clone.querySelectorAll('a, button, input, select, textarea, [tabindex]').forEach((element) => {
            element.setAttribute('tabindex', '-1');
        });
        track.appendChild(clone);
    });

    const updateDuration = () => {
        const distance = track.scrollWidth / 2;
        track.style.setProperty('--bms-carousel-duration', `${Math.max(22, distance / 34)}s`);
    };

    updateDuration();
    window.addEventListener('resize', updateDuration, { passive: true });

    viewport.addEventListener('pointerenter', () => viewport.classList.add('is-paused'));
    viewport.addEventListener('pointerleave', () => viewport.classList.remove('is-paused'));
    viewport.addEventListener('focusin', () => viewport.classList.add('is-paused'));
    viewport.addEventListener('focusout', (event) => {
        if (!viewport.contains(event.relatedTarget)) viewport.classList.remove('is-paused');
    });
})();
