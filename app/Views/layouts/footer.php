    <!-- Footer -->
    <footer class="py-4 site-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <a class="d-flex align-items-center gap-2 fw-bold text-dark fs-5 mb-3 text-decoration-none" href="<?= APP_URL ?>/">
                        <img class="site-brand-logo footer-brand-logo" src="<?= APP_URL ?>/images/bookmystudio-logo.png?v=20261015-brand" alt="Book My Studio">
                    </a>
                    <p class="text-muted small">The modern marketplace connecting creative artists, podcasters, musicians, and filmmakers with verified world-class studio spaces on-demand.</p>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="text-dark fw-bold mb-3">Platform</h6>
                    <ul class="list-unstyled small d-flex flex-column gap-2">
                        <li><a href="<?= APP_URL ?>/studios" class="footer-link">Browse Studios</a></li>
                        <li><a href="<?= APP_URL ?>/blogs" class="footer-link">Stories &amp; Tips</a></li>
                        <li><a href="<?= APP_URL ?>/register?role=owner" class="footer-link">List Your Studio</a></li>
                        <li><a href="<?= APP_URL ?>/login" class="footer-link">Studio Owner Sign In</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="text-dark fw-bold mb-3">Contact &amp; Company</h6>
                    <ul class="list-unstyled small d-flex flex-column gap-2">
                        <li><a href="<?= APP_URL ?>/page/about" class="footer-link">About BookMyStudio</a></li>
                        <li><a href="mailto:care@bookmystudio.co" class="footer-link">care@bookmystudio.co</a></li>
                        <li><a href="tel:+917727095487" class="footer-link">+91 7727095487</a></li>
                        <li><a href="<?= APP_URL ?>/page/how-it-works" class="footer-link">How Booking Works</a></li>
                        <li><a href="<?= APP_URL ?>/register?role=owner" class="footer-link">Studio Owner Guide</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h6 class="text-dark fw-bold mb-3">Booking & Security</h6>
                    <div class="d-flex gap-3 fs-3 text-muted mb-3">
                        <i class="bi bi-credit-card-2-front"></i>
                        <i class="bi bi-shield-lock-fill"></i>
                        <i class="bi bi-bank"></i>
                        <i class="bi bi-wallet2"></i>
                    </div>
                    <p class="text-muted small">Booking requests are sent directly to each studio through WhatsApp.</p>
                </div>
            </div>
            <div class="footer-bottom mt-4 pt-4 text-center small text-muted">
                <p class="mb-0">&copy; <?= date('Y') ?> BookMyStudio. All rights reserved. <button type="button" class="cookie-settings-link" data-cookie-settings>Cookie settings</button></p>
            </div>
        </div>
    </footer>

    <button class="bms-pwa-install" type="button" data-pwa-install hidden>Install BookMyStudio</button>
    <aside class="bms-pwa-ios-help" data-pwa-ios-help hidden tabindex="-1" role="dialog" aria-labelledby="bmsPwaIosTitle"><h2 id="bmsPwaIosTitle">Add BookMyStudio to your Home Screen</h2><p>In Safari, tap <strong>Share</strong>, then choose <strong>Add to Home Screen</strong>.</p><button type="button" data-pwa-dismiss>Got it</button></aside>
    <aside class="cookie-consent" id="cookieConsent" hidden aria-labelledby="cookieConsentTitle" aria-describedby="cookieConsentDescription" data-visit-endpoint="<?= htmlspecialchars(APP_URL . '/analytics/visit', ENT_QUOTES, 'UTF-8') ?>" data-cookie-path="<?= htmlspecialchars('/' . trim((string)(parse_url(APP_URL, PHP_URL_PATH) ?: ''), '/'), ENT_QUOTES, 'UTF-8') ?>">
        <div class="cookie-consent-icon" aria-hidden="true"><i class="bi bi-cookie"></i></div>
        <div class="cookie-consent-copy">
            <h2 id="cookieConsentTitle">Cookie preferences</h2>
        <p id="cookieConsentDescription">Essential cookies keep the site working. With your consent, an anonymous session cookie counts site visits. This count stores only a random session ID and timestamp.</p>
        </div>
        <div class="cookie-consent-actions">
            <button type="button" class="cookie-consent-reject" data-cookie-choice="rejected">Reject optional</button>
            <button type="button" class="cookie-consent-accept" data-cookie-choice="accepted">Accept analytics</button>
        </div>
    </aside>

    <datalist id="india-city-suggestions">
        <?php foreach (($listingCities ?? []) as $listingCity): ?>
        <option value="<?= htmlspecialchars(trim((string)($listingCity['city'] ?? '')), ENT_QUOTES, 'UTF-8') ?>"></option>
        <?php endforeach; ?>
    </datalist>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom Application JS -->
    <script src="<?= APP_URL ?>/js/main.js?v=20261028-toasts-1"></script>
    <script src="<?= APP_URL ?>/js/city-autocomplete.js?v=20261005-city-names"></script>
    <script src="<?= APP_URL ?>/js/calendar.js"></script>
    <script src="<?= APP_URL ?>/js/booking.js?v=20261028-toasts-1"></script>
    <script src="<?= APP_URL ?>/js/cookie-consent.js?v=20261024-consented-visit-counts"></script>
    <script>window.BMS_BASE_URL = <?= json_encode(rtrim(APP_URL, '/'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <script src="<?= APP_URL ?>/js/pwa.js?v=1" defer></script>
</body>
</html>
