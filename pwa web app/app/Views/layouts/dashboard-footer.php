        </div><!-- /.dashboard-content -->
    </div><!-- /.dashboard-main -->
</div><!-- /.dashboard-wrapper -->

<button class="bms-pwa-install" type="button" data-pwa-install hidden>Install BookMyStudio</button>
<aside class="bms-pwa-ios-help" data-pwa-ios-help hidden tabindex="-1" role="dialog" aria-labelledby="bmsPwaIosTitle"><h2 id="bmsPwaIosTitle">Add BookMyStudio to your Home Screen</h2><p>In Safari, tap <strong>Share</strong>, then choose <strong>Add to Home Screen</strong>.</p><button type="button" data-pwa-dismiss>Got it</button></aside>
<script>window.BMS_BASE_URL = <?= json_encode(rtrim(APP_URL, '/'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= APP_URL ?>/js/pwa.js?v=1" defer></script>
<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom Application JS -->
<script src="<?= APP_URL ?>/js/studio-address-geocode.js?v=20261021-map-pins" defer></script>
<script src="<?= APP_URL ?>/js/main.js?v=20261028-toasts-1"></script>
<script src="<?= APP_URL ?>/js/calendar.js"></script>
<script src="<?= APP_URL ?>/js/booking.js?v=20261028-toasts-1"></script>
</body>
</html>
