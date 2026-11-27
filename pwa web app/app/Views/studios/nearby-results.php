<section class="nearby-results<?= !empty($nearbyHome) ? ' home-nearby-results' : '' ?>" data-nearby-results data-nearby-url="<?= htmlspecialchars(rtrim(APP_URL, '/') . '/api/v1/studios/nearby', ENT_QUOTES, 'UTF-8') ?>" data-nearby-query="<?= htmlspecialchars((string)($filters['q'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-nearby-category="<?= htmlspecialchars((string)($filters['category'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-nearby-city="<?= htmlspecialchars((string)($filters['city'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" aria-labelledby="nearbyResultsTitle" <?= !empty($nearbyStandalone) ? 'data-nearby-standalone' : '' ?> <?= !empty($nearbyHome) ? 'data-nearby-home' : '' ?> <?= empty($nearbyStandalone) ? 'hidden' : '' ?>>
    <div class="nearby-results-header">
        <div>
            <div class="bms-eyebrow">LOCAL CREATIVE SPACES</div>
            <h2 id="nearbyResultsTitle">Studios close to you</h2>
            <p>Compare nearby spaces by distance, rating and price.</p>
        </div>
        <div class="nearby-header-actions"><button type="button" class="btn btn-outline-custom" data-nearby-close hidden><?= !empty($nearbyHome) ? 'Hide results' : 'All Studios' ?></button><?php if (!empty($nearbyStandalone) || !empty($nearbyHome)): ?><button type="button" class="btn btn-primary-gradient nearby-trigger" data-nearby-trigger><i class="bi bi-crosshair"></i><span data-nearby-label><?= !empty($nearbyHome) ? 'Refresh location' : 'Near Me' ?></span></button><?php endif; ?></div>
    </div>

    <div class="nearby-filters" data-nearby-filters>
        <label>Within
            <select data-nearby-radius aria-label="Search radius">
                <?php foreach ([5, 10, 25, 50] as $radius): ?><option value="<?= $radius ?>" <?= $radius === 25 ? 'selected' : '' ?>><?= $radius ?> km</option><?php endforeach; ?>
            </select>
        </label>
        <label>Sort by
            <select data-nearby-sort aria-label="Sort nearby studios">
                <option value="recommended">Recommended</option>
                <option value="nearest">Nearest</option>
                <option value="rating_desc">Highest Rated</option>
                <option value="price_asc">Price: Low to High</option>
                <option value="price_desc">Price: High to Low</option>
            </select>
        </label>
    </div>

    <?php
        $nearbyActiveFilters = [];
        foreach (['q' => 'keyword', 'category' => 'category', 'city' => 'location', 'min_price' => 'minimum price', 'max_price' => 'maximum price', 'min_rating' => 'minimum rating'] as $filterKey => $filterLabel) {
            if (!empty($filters[$filterKey])) $nearbyActiveFilters[] = $filterLabel;
        }
    ?>
    <?php if ($nearbyActiveFilters): ?>
        <label class="d-block mb-2"><input type="checkbox" data-nearby-apply-filters> Also apply page filters: <?= htmlspecialchars(implode(', ', $nearbyActiveFilters), ENT_QUOTES, 'UTF-8') ?></label>
    <?php endif; ?>
    <p class="nearby-status" data-nearby-status role="status" aria-live="polite"></p>
    <div class="nearby-card-grid" data-nearby-grid></div>
    <button type="button" class="nearby-load-more" data-nearby-more hidden>Load more studios</button>

    <form class="nearby-manual-search" action="<?= APP_URL ?>/studios" method="GET">
        <label for="nearbyManualCity">Prefer to search manually?</label>
        <div><input id="nearbyManualCity" type="text" name="city" placeholder="Enter a city" list="india-city-suggestions" data-city-autocomplete autocomplete="off" required><button class="btn btn-primary-gradient" type="submit">Search by city</button></div>
    </form>
</section>
