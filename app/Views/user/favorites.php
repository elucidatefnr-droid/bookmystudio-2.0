<?php
$favoriteFallback = static function (string $category): string {
    $category = strtolower($category);
    if (str_contains($category, 'photo')) return 'photo-1516035069371-29a1b244cc32';
    if (str_contains($category, 'video') || str_contains($category, 'content')) return 'photo-1492619375914-88005aa9e8fb';
    if (str_contains($category, 'teach')) return 'photo-1524758631624-e2822e304c36';
    if (str_contains($category, 'rehears') || str_contains($category, 'music')) return 'photo-1501386761578-eac5c94b800a';
    return 'photo-1598488035139-bdbb2231ce04';
};
?>
<main class="container py-4 py-lg-5 favorites-page">
    <header class="favorites-heading">
        <div>
            <div class="bms-eyebrow">YOUR SHORTLIST</div>
            <h1>Favorite Studios</h1>
            <p><?= count($wishlists) ?> <?= count($wishlists) === 1 ? 'studio' : 'studios' ?> saved for later</p>
        </div>
        <a href="<?= APP_URL ?>/studios" class="btn btn-primary-gradient"><i class="bi bi-search me-1"></i> Find a Studio</a>
    </header>

    <?php if (empty($wishlists)): ?>
        <section class="favorites-empty">
            <span><i class="bi bi-heart"></i></span>
            <h2>No favorites yet</h2>
            <p>Save studios you like and they’ll be easy to find here.</p>
            <a href="<?= APP_URL ?>/studios" class="btn btn-primary-gradient">Browse Studios</a>
        </section>
    <?php else: ?>
        <div class="row g-3 g-lg-4 favorites-grid">
            <?php foreach ($wishlists as $studio): ?>
                <?php
                    $fallback = 'https://images.unsplash.com/' . $favoriteFallback((string)($studio['category'] ?? '')) . '?auto=format&fit=crop&w=900&q=82';
                    $image = trim((string)($studio['primary_image'] ?? ''));
                    if ($image === '') $image = $fallback;
                    elseif (str_starts_with($image, 'uploads/')) $image = rtrim(APP_URL, '/') . '/' . $image;
                    elseif (str_starts_with($image, '/uploads/')) $image = rtrim(APP_URL, '/') . $image;
                ?>
                <div class="col-sm-6 col-lg-4">
                    <article class="favorite-studio-card">
                        <a class="favorite-studio-photo" href="<?= APP_URL ?>/studios/<?= rawurlencode($studio['slug'] ?? (string)$studio['id']) ?>">
                            <img src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>" data-fallback-src="<?= htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8') ?>" onerror="this.onerror=null;this.src=this.dataset.fallbackSrc;" alt="<?= htmlspecialchars($studio['name']) ?>" loading="lazy">
                            <span><?= htmlspecialchars($studio['category'] ?? 'Studio') ?></span>
                        </a>
                        <button type="button" class="favorite-remove btn-wishlist is-wishlisted" data-studio-id="<?= (int)$studio['id'] ?>" aria-label="Remove <?= htmlspecialchars($studio['name']) ?> from favorites"><i class="bi bi-heart-fill"></i></button>
                        <div class="favorite-studio-info">
                            <div class="favorite-studio-title"><h2><?= htmlspecialchars($studio['name']) ?></h2><span><i class="bi bi-star-fill"></i> <?= number_format((float)$studio['avg_rating'], 1) ?></span></div>
                            <p><i class="bi bi-geo-alt"></i> <?= htmlspecialchars(implode(', ', array_filter([$studio['city'] ?? '', $studio['state'] ?? '']))) ?></p>
                            <div class="favorite-studio-bottom"><strong><?php if ((float)$studio['hourly_rate'] > 0): ?>&#8377;<?= number_format((float)$studio['hourly_rate'], 0) ?><small> / hour</small><?php else: ?>Price on request<?php endif; ?></strong><a href="<?= APP_URL ?>/studios/<?= rawurlencode($studio['slug'] ?? (string)$studio['id']) ?>">View Studio <i class="bi bi-arrow-right"></i></a></div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
