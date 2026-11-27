(() => {
    const panel = document.getElementById('cookieConsent');
    if (!panel) return;

    const cookiePath = panel.dataset.cookiePath || '/';
    const visitEndpoint = panel.dataset.visitEndpoint;
    const getCookie = name => document.cookie.split('; ').find(item => item.startsWith(`${name}=`))?.split('=').slice(1).join('=') || '';
    const saveChoice = choice => {
        const secure = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `bms_analytics_consent=${choice}; Max-Age=15552000; Path=${cookiePath}; SameSite=Lax${secure}`;
    };
    const recordVisit = () => {
        if (!visitEndpoint || getCookie('bms_analytics_consent') !== 'accepted') return;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        if (!csrfToken) return;
        const form = new URLSearchParams();
        form.set('csrf_token', csrfToken);
        fetch(visitEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            body: form
        }).catch(() => {});
    };
    const openPreferences = () => {
        panel.hidden = false;
        panel.classList.add('is-open');
        panel.querySelector('[data-cookie-choice="accepted"]')?.focus();
    };

    panel.addEventListener('click', event => {
        const choiceButton = event.target.closest('[data-cookie-choice]');
        if (!choiceButton) return;
        const choice = choiceButton.dataset.cookieChoice;
        saveChoice(choice);
        panel.classList.remove('is-open');
        window.setTimeout(() => { panel.hidden = true; }, 220);
        if (choice === 'accepted') recordVisit();
    });

    document.querySelectorAll('[data-cookie-settings]').forEach(link => {
        link.addEventListener('click', openPreferences);
    });

    const choice = getCookie('bms_analytics_consent');
    if (choice === 'accepted') {
        recordVisit();
    } else if (choice !== 'rejected') {
        panel.hidden = false;
        requestAnimationFrame(() => panel.classList.add('is-open'));
    }
})();
