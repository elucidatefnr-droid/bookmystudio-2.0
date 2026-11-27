(() => {
  const installButton = document.querySelector('[data-pwa-install]');
  const iosHelp = document.querySelector('[data-pwa-ios-help]');
  if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => navigator.serviceWorker.register(`${window.BMS_BASE_URL || ''}/service-worker.js`, { scope: `${window.BMS_BASE_URL || ''}/` }).catch(() => {}));
  }
  if (!installButton) return;

  let installPrompt = null;
  const isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const isSafari = /safari/i.test(navigator.userAgent) && !/crios|fxios|edgios|opios|duckduckgo/i.test(navigator.userAgent);
  const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  const dismissed = (() => { try { return sessionStorage.getItem('bms-install-dismissed') === '1'; } catch (_) { return false; } })();
  if (isStandalone || dismissed) return;

  if (isIOS && isSafari && iosHelp) {
    installButton.hidden = false;
    installButton.addEventListener('click', () => { iosHelp.hidden = false; iosHelp.focus(); });
  }
  window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault(); installPrompt = event; installButton.hidden = false;
  });
  installButton.addEventListener('click', async () => {
    if (!installPrompt) return;
    installPrompt.prompt();
    const choice = await installPrompt.userChoice;
    installPrompt = null;
    if (choice?.outcome === 'accepted') installButton.hidden = true;
  });
  window.addEventListener('appinstalled', () => { installButton.hidden = true; if (iosHelp) iosHelp.hidden = true; });
  document.querySelector('[data-pwa-dismiss]')?.addEventListener('click', () => {
    if (iosHelp) iosHelp.hidden = true;
    try { sessionStorage.setItem('bms-install-dismissed', '1'); } catch (_) {}
    installButton.hidden = true;
  });
})();
