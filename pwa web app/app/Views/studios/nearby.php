<main class="nearby-page">
    <div class="nearby-page-container">
        <nav class="nearby-breadcrumb" aria-label="Breadcrumb"><a href="<?= APP_URL ?>/">Home</a><span>/</span><span>Studios Near Me</span></nav>
        <header class="nearby-page-heading">
            <div><div class="bms-eyebrow">FIND YOUR NEXT CREATIVE SPACE</div><h1>Studios Near Me</h1><p>Discover studios around you, then compare distance, ratings and hourly prices.</p></div>
        </header>
        <?php $nearbyStandalone = true; require __DIR__ . '/nearby-results.php'; ?>
    </div>
</main>
