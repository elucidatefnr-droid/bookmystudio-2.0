/**
 * StudioHub Main Interactive JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    // Theme mode cycles through system preference, light, and dark.
    const themeToggleButtons = document.querySelectorAll('[data-theme-toggle]');
    const themePreference = window.matchMedia('(prefers-color-scheme: dark)');
    const getThemeMode = () => {
        try { return localStorage.getItem('bms-theme-mode') || 'system'; }
        catch (error) { return 'system'; }
    };
    const applyThemeMode = (mode) => {
        const resolved = mode === 'system' ? (themePreference.matches ? 'dark' : 'light') : mode;
        document.documentElement.dataset.themeMode = mode;
        document.documentElement.dataset.theme = resolved;
        document.documentElement.setAttribute('data-bs-theme', resolved);
        document.documentElement.style.colorScheme = resolved;
        const labels = { system: 'System', light: 'Light', dark: 'Dark' };
        const icons = { system: 'bi-circle-half', light: 'bi-sun', dark: 'bi-moon-stars-fill' };
        themeToggleButtons.forEach((button) => {
            button.setAttribute('aria-label', `Theme mode: ${labels[mode]}`);
            button.setAttribute('title', `Theme mode: ${labels[mode]} (click to change)`);
            const icon = button.querySelector('i');
            if (icon) icon.className = `bi ${icons[mode]}`;
        });
    };
    applyThemeMode(getThemeMode());
    themeToggleButtons.forEach((button) => button.addEventListener('click', () => {
        const modes = ['system', 'light', 'dark'];
        const next = modes[(modes.indexOf(getThemeMode()) + 1) % modes.length];
        try { localStorage.setItem('bms-theme-mode', next); } catch (error) {}
        applyThemeMode(next);
    }));
    themePreference.addEventListener?.('change', () => {
        if (getThemeMode() === 'system') applyThemeMode('system');
    });
    window.addEventListener('storage', (event) => {
        if (event.key === 'bms-theme-mode') applyThemeMode(event.newValue || 'system');
    });

    const toastRegion = document.createElement('div');
    toastRegion.className = 'bms-toast-region';
    toastRegion.setAttribute('role', 'region');
    toastRegion.setAttribute('aria-label', 'Notifications');
    document.body.appendChild(toastRegion);

    const toastIcons = { success: 'bi-check-circle-fill', error: 'bi-exclamation-circle-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
    const showToast = (message, type = 'info', duration) => {
        const kind = Object.prototype.hasOwnProperty.call(toastIcons, type) ? type : 'info';
        const toast = document.createElement('div');
        toast.className = `bms-toast bms-toast-${kind}`;
        toast.setAttribute('role', kind === 'error' ? 'alert' : 'status');
        toast.setAttribute('aria-live', kind === 'error' ? 'assertive' : 'polite');
        const icon = document.createElement('i');
        icon.className = `bi ${toastIcons[kind]} bms-toast-icon`;
        icon.setAttribute('aria-hidden', 'true');
        const copy = document.createElement('div');
        copy.className = 'bms-toast-message';
        copy.textContent = String(message ?? '').trim();
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'bms-toast-close';
        close.setAttribute('aria-label', 'Dismiss notification');
        close.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
        toast.append(icon, copy, close);
        toastRegion.appendChild(toast);

        let remaining = Number.isFinite(duration) ? duration : (kind === 'error' ? 8000 : 5200);
        let timer;
        const dismiss = () => {
            clearTimeout(timer);
            toast.classList.remove('is-visible');
            window.setTimeout(() => toast.remove(), 220);
        };
        const startTimer = () => { clearTimeout(timer); timer = window.setTimeout(dismiss, remaining); };
        close.addEventListener('click', dismiss);
        toast.addEventListener('mouseenter', () => { clearTimeout(timer); });
        toast.addEventListener('mouseleave', startTimer);
        requestAnimationFrame(() => toast.classList.add('is-visible'));
        startTimer();
        return { dismiss, element: toast };
    };
    window.BMSToast = {
        show: showToast,
        success: (message, duration) => showToast(message, 'success', duration),
        error: (message, duration) => showToast(message, 'error', duration),
        warning: (message, duration) => showToast(message, 'warning', duration),
        info: (message, duration) => showToast(message, 'info', duration)
    };
    document.querySelectorAll('[data-bms-toast]').forEach((source) => {
        const message = Array.from(source.childNodes).map((node) => node.nodeType === 1 && node.tagName === 'BR' ? '\n' : node.textContent).join('').trim();
        if (message) showToast(message, source.dataset.bmsToast);
        source.remove();
    });

    document.querySelectorAll('.google-auth-button').forEach(button => {
        button.addEventListener('click', () => {
            button.setAttribute('aria-busy', 'true');
            button.querySelector('span').textContent = 'Connecting to Google…';
        });
    });

    // Wishlist Toggle Handler
    document.querySelectorAll('.btn-wishlist').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const studioId = btn.dataset.studioId;
            try {
                const formData = new FormData();
                formData.append('studio_id', studioId);
                formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');

                const res = await fetch(`${window.BMS_BASE_URL || ''}/wishlist/toggle`, {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    document.querySelectorAll(`.btn-wishlist[data-studio-id="${CSS.escape(String(studioId))}"]`).forEach(button => {
                        const icon = button.querySelector('i');
                        if (icon) icon.className = data.is_wishlisted ? 'bi bi-heart-fill text-danger' : 'bi bi-heart';
                        button.setAttribute('aria-pressed', data.is_wishlisted ? 'true' : 'false');
                        const name = button.getAttribute('aria-label')?.replace(/^(Save|Remove) /, '');
                        if (name) button.setAttribute('aria-label', `${data.is_wishlisted ? 'Remove' : 'Save'} ${name}`);
                    });
                    if (!data.is_wishlisted) {
                        if (btn.closest('.favorite-studio-card')) {
                            const card = btn.closest('.col-sm-6');
                            card?.remove();
                            const remaining = document.querySelectorAll('.favorite-studio-card').length;
                            const countLabel = document.querySelector('.favorites-heading p');
                            if (countLabel) countLabel.textContent = `${remaining} ${remaining === 1 ? 'studio' : 'studios'} saved for later`;
                            if (remaining === 0) {
                                const grid = document.querySelector('.favorites-grid');
                                if (grid) {
                                    grid.outerHTML = '<section class="favorites-empty"><span><i class="bi bi-heart"></i></span><h2>No favorites yet</h2><p>Save studios you like and they’ll be easy to find here.</p><a href="' + (window.BMS_BASE_URL || '') + '/studios" class="btn btn-primary-gradient">Browse Studios</a></section>';
                                }
                            }
                        }
                    }
                    showToast(data.is_wishlisted ? 'Added to Favorites.' : 'Removed from Favorites.', 'success');
                } else {
                    showToast(data.message || 'Please log in to save wishlist items.', 'error');
                }
            } catch (err) {
                console.error(err);
                showToast('Could not update Favorites. Please try again.', 'error');
            }
        });
    });
});
