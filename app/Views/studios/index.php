<?php
$activeFilterItems = [];
foreach ([
    'q' => ['Studio name', trim((string)($filters['q'] ?? ''))],
    'city' => ['Location', trim((string)($filters['city'] ?? ''))],
    'category' => ['Category', trim((string)($filters['category'] ?? ''))],
    'min_rating' => ['Minimum rating', !empty($filters['min_rating']) ? (trim((string)$filters['min_rating']) . '+ stars') : ''],
    'date' => ['Date', trim((string)($filters['date'] ?? ''))],
] as $key => [$label, $value]) {
    if ($value !== '') $activeFilterItems[] = ['label' => $label, 'value' => $value, 'clear' => [$key]];
}
$minPrice = trim((string)($filters['min_price'] ?? ''));
$maxPrice = trim((string)($filters['max_price'] ?? ''));
if ($minPrice !== '' || $maxPrice !== '') {
    $rangeLabel = 'Price: ' . ($minPrice !== '' ? '&#8377;' . htmlspecialchars($minPrice, ENT_QUOTES, 'UTF-8') : 'Any') . ' – ' . ($maxPrice !== '' ? '&#8377;' . htmlspecialchars($maxPrice, ENT_QUOTES, 'UTF-8') : 'Any') . ' / hour';
    $activeFilterItems[] = ['label' => '', 'value' => $rangeLabel, 'clear' => ['min_price', 'max_price'], 'html' => true];
}
$activeFilterCount = count($activeFilterItems);
$wishlistedStudioIds = array_map('intval', $wishlistedStudioIds ?? []);
$currentPage = max(1, (int)($currentPage ?? 1));
$hasNextPage = !empty($hasNextPage);
$paginationBase = $paginationBase ?? (rtrim(APP_URL, '/') . '/studios');
$studioRangeStart = $studios ? (($currentPage - 1) * 10) + 1 : 0;
$studioRangeEnd = $studioRangeStart + count($studios) - 1;
$studioPageUrl = static function (int $page) use ($paginationBase): string {
    $query = $_GET;
    $query['page'] = $page;
    return $paginationBase . '?' . http_build_query($query);
};
$clearFilterUrl = static function (array $removeKeys): string {
    $query = $_GET;
    foreach ($removeKeys as $key) unset($query[$key]);
    return APP_URL . '/studios' . ($query ? '?' . http_build_query($query) : '');
};
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
<div class="container py-4 studios-page" data-studios-page data-map-endpoint="<?= htmlspecialchars(rtrim(APP_URL, '/') . '/api/v1/studios/map', ENT_QUOTES, 'UTF-8') ?>">
    <?php if (empty($seoIntro)): ?><section class="studios-discovery-hero">
        <h1>Find the Perfect <span>Studio Space</span></h1>
        <p>Photography, Video, Podcast, Recording, Teaching &amp; more — all in one place.</p>
        <nav class="studio-category-chips" aria-label="Studio categories">
            <a class="studio-category-chip <?= empty($filters['category']) ? 'is-active' : '' ?>" href="<?= APP_URL ?>/studios"><i class="bi bi-camera"></i>All</a>
            <?php foreach ($categories as $category): $categorySlugText = strtolower((string)$category); $categoryIcon = str_contains($categorySlugText, 'photo') ? 'bi-camera-fill' : (str_contains($categorySlugText, 'video') ? 'bi-camera-video-fill' : (str_contains($categorySlugText, 'podcast') || str_contains($categorySlugText, 'record') ? 'bi-mic-fill' : (str_contains($categorySlugText, 'teach') ? 'bi-easel-fill' : (str_contains($categorySlugText, 'rehears') ? 'bi-music-note-beamed' : 'bi-grid-fill')))); ?>
                <a class="studio-category-chip <?= ($filters['category'] ?? '') === $category ? 'is-active' : '' ?>" href="<?= APP_URL ?>/studios?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['category' => $category, 'page' => 1])), ENT_QUOTES, 'UTF-8') ?>"><i class="bi <?= $categoryIcon ?>"></i><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></a>
            <?php endforeach; ?>
        </nav>
        <form class="studio-hero-search" action="<?= APP_URL ?>/studios" method="GET">
            <?php foreach (['category', 'min_price', 'max_price', 'min_rating', 'sort'] as $preserve): if (!empty($filters[$preserve])): ?><input type="hidden" name="<?= $preserve ?>" value="<?= htmlspecialchars(is_array($filters[$preserve]) ? '' : (string)$filters[$preserve], ENT_QUOTES, 'UTF-8') ?>"><?php endif; endforeach; ?>
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" name="q" value="<?= htmlspecialchars($filters['q'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="120" placeholder="Search location, area or keyword… (e.g. studio, podcast, Andheri)" aria-label="Search studio name, location, area or keyword">
            <button type="submit" class="btn btn-primary-gradient"><i class="bi bi-search me-1"></i>Search</button>
        </form>
        <button type="button" class="btn studio-hero-nearby" data-nearby-trigger><i class="bi bi-geo-alt-fill"></i><span data-nearby-label>Near Me</span></button>
    </section><?php endif; ?>
    <?php if (!empty($seoIntro)): ?><nav aria-label="breadcrumb" class="small mb-3"><a href="<?= APP_URL ?>/">Home</a> / <a href="<?= APP_URL ?>/studios">Studios</a><?php if (!empty($filters['city'])): ?> / <?= htmlspecialchars($filters['city']) ?><?php endif; ?></nav><h1 class="mb-2"><?= htmlspecialchars($pageTitle ?? 'Studios for Rent') ?></h1><p class="text-muted mb-4"><?= htmlspecialchars($seoIntro) ?></p><?php endif; ?>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 pb-3 border-bottom studios-page-header" style="border-color:#e2e8f0 !important;">
        <div>
            <h2 class="fw-bold mb-1 text-dark">Discover Studio Spaces</h2>
            <p class="text-muted mb-0"><?php if ($studios): ?>Showing results <?= number_format($studioRangeStart) ?>–<?= number_format($studioRangeEnd) ?><?php else: ?>No results on this page<?php endif; ?></p>
        </div>
        <div class="d-flex align-items-center gap-2 mt-3 mt-md-0 studios-page-tools">
            <button class="studio-filter-header-toggle <?= $activeFilterCount ? 'has-active-filters' : 'no-active-filters' ?>" type="button" aria-expanded="false" aria-controls="filterForm"><i class="bi bi-funnel"></i> <span data-header-filter-label>Filters</span><?php if ($activeFilterCount): ?><span class="studio-filter-count"><?= $activeFilterCount ?></span><?php endif; ?></button>
            <div class="studio-view-switch" role="group" aria-label="Studio results view">
                <button type="button" data-studio-view="grid" class="is-active" aria-pressed="true"><i class="bi bi-grid-fill"></i><span>Grid</span></button>
                <button type="button" data-studio-view="list" aria-pressed="false"><i class="bi bi-list-ul"></i><span>List</span></button>
                <button type="button" data-studio-view="map" aria-pressed="false"><i class="bi bi-map"></i><span>Map</span></button>
            </div>
            <span class="text-muted small studio-sort-label">Sort by:</span>
            <select form="filterForm" name="sort" class="form-select form-select-dark form-select-sm" style="width:160px;" onchange="document.getElementById('filterForm').submit()">
                <option value="newest" <?= ($filters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Newest First</option>
                <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                <option value="rating_desc" <?= ($filters['sort'] ?? '') === 'rating_desc' ? 'selected' : '' ?>>Highest Rated</option>
            </select>
        </div>
    </div>

    <?php if ($activeFilterItems): ?>
        <section class="applied-filters-overview" aria-label="Applied filters">
            <span class="applied-filters-title"><i class="bi bi-funnel-fill"></i> Applied filters</span>
            <div class="applied-filter-chips">
                <?php foreach ($activeFilterItems as $item): ?>
                    <a class="applied-filter-chip" href="<?= htmlspecialchars($clearFilterUrl($item['clear']), ENT_QUOTES, 'UTF-8') ?>" aria-label="Remove <?= htmlspecialchars(trim(($item['label'] ? $item['label'] . ': ' : '') . strip_tags($item['value'])), ENT_QUOTES, 'UTF-8') ?> filter">
                        <?php if ($item['label']): ?><span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>:</span><?php endif; ?>
                        <?php if (!empty($item['html'])): ?><?= $item['value'] ?><?php else: ?><?= htmlspecialchars($item['value'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                        <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
                <a class="applied-filters-clear" href="<?= APP_URL ?>/studios">Clear all</a>
            </div>
        </section>
    <?php endif; ?>

    <div class="row g-4 studios-layout">
        <!-- Sidebar Filter Form -->
        <div class="col-lg-3">
            <div class="glass-card p-4 sticky-lg-top shadow-sm studios-filter-card" style="top:90px;">
                <div class="d-flex justify-content-between align-items-center mb-3 studio-filter-heading">
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-funnel me-1 text-primary"></i> Filters</h5>
                    <a href="<?= APP_URL ?>/studios" class="small text-muted text-decoration-none">Reset</a>
                </div>

                <button class="studio-filter-toggle" type="button" aria-expanded="false" aria-controls="filterForm">
                    <span><i class="bi bi-funnel"></i> <span data-filter-toggle-label>Filters</span></span>
                    <i class="bi bi-chevron-down studio-filter-toggle-chevron" aria-hidden="true"></i>
                </button>

                <form id="filterForm" class="studio-filter-form" action="<?= APP_URL ?>/studios" method="GET">
                    <?php if (!empty($filters['q'])): ?><input type="hidden" name="q" value="<?= htmlspecialchars((string)$filters['q'], ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                    <?php if (!empty($filters['date'])): ?><input type="hidden" name="date" value="<?= htmlspecialchars($filters['date'], ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold" for="studioLocationFilter">Search Location</label>
                        <div class="studio-location-filter">
                            <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            <input id="studioLocationFilter" type="text" name="city" class="form-control form-control-dark" placeholder="Choose a city" value="<?= htmlspecialchars($filters['city'] ?? '') ?>" data-city-autocomplete list="india-city-suggestions" autocomplete="off" aria-label="Search studios by city">
                            <button class="studio-location-chevron" type="button" data-city-dropdown-trigger aria-label="Show city suggestions"><i class="bi bi-chevron-down"></i></button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">Studio Category</label>
                        <select name="category" class="form-select form-select-dark">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>" <?= ($filters['category'] ?? '') === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold" for="minimumStudioRating">Minimum Rating</label>
                        <select id="minimumStudioRating" name="min_rating" class="form-select form-select-dark">
                            <option value="">Any Rating</option>
                            <option value="4.5" <?= ($filters['min_rating'] ?? '') === '4.5' ? 'selected' : '' ?>>4.5+ Stars</option>
                            <option value="4.0" <?= ($filters['min_rating'] ?? '') === '4.0' ? 'selected' : '' ?>>4.0+ Stars</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-bold">Hourly Rate Range (₹)</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number" name="min_price" class="form-control form-control-dark" placeholder="Min" value="<?= htmlspecialchars($filters['min_price'] ?? '') ?>">
                            </div>
                            <div class="col-6">
                                <input type="number" name="max_price" class="form-control form-control-dark" placeholder="Max" value="<?= htmlspecialchars($filters['max_price'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary-gradient w-100 fw-bold studios-filter-submit"><i class="bi bi-funnel me-1"></i> Apply Filters</button>
                </form>
            </div>
        </div>

        <!-- Studio Cards Grid -->
        <div class="col-lg-9 studio-results-column">
            <div id="standardStudioResults">
            <?php if (empty($studios)): ?>
                <div class="glass-card p-5 text-center">
                    <i class="bi bi-search text-muted fs-1 mb-3"></i>
                    <h4 class="fw-bold text-dark">No Studios Match Your Criteria</h4>
                    <p class="text-muted">Try broadening your search or resetting filters to see more available spaces.</p>
                    <a href="<?= APP_URL ?>/studios" class="btn btn-primary-gradient mt-2">Reset Filters</a>
                </div>
            <?php else: ?>
                <div class="row g-4 studio-results-grid">
                    <?php foreach ($studios as $studio): ?>
                        <?php
                            $primaryImage = trim((string)($studio['primary_image'] ?? ''));
                            $studioCityName = trim((string)($studio['city'] ?? ''));
                            $studioAddressText = trim((string)($studio['address'] ?? ''));
                            if ($studioCityName !== '' && strcasecmp($studioAddressText, $studioCityName) === 0) $studioAddressText = '';
                            if (str_starts_with($primaryImage, 'uploads/')) $primaryImage = rtrim(APP_URL, '/') . '/' . $primaryImage;
                            elseif (str_starts_with($primaryImage, '/uploads/')) $primaryImage = rtrim(APP_URL, '/') . $primaryImage;
                        ?>
                        <div class="col-md-6 col-xl-4 studio-result-col" data-studio-id="<?= (int)$studio['id'] ?>" data-studio-lat="<?= htmlspecialchars((string)($studio['latitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" data-studio-lng="<?= htmlspecialchars((string)($studio['longitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <article class="glass-card h-100 overflow-hidden d-flex flex-column studio-listing-card studio-search-card">
                                <div class="position-relative studio-search-image">
                                    <?php if ($primaryImage !== ''): ?><img src="<?= htmlspecialchars($primaryImage, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($studio['name'], ENT_QUOTES, 'UTF-8') ?>" class="w-100" loading="lazy"><?php else: ?><div class="studio-image-placeholder"><i class="bi bi-camera"></i><span>Photo coming soon</span></div><?php endif; ?>
                                    <?php if (!empty($studio['is_verified'])): ?><span class="verified-studio-pill position-absolute top-0 end-0 m-3"><i class="bi bi-patch-check-fill"></i> Verified</span><?php endif; ?>
                                    <?php $isWishlisted = in_array((int)$studio['id'], $wishlistedStudioIds, true); ?>
                                    <button class="btn btn-sm bg-white shadow-sm rounded-circle position-absolute top-0 end-0 m-3 btn-wishlist studio-result-heart" data-studio-id="<?= (int)$studio['id'] ?>" aria-label="<?= $isWishlisted ? 'Remove ' : 'Save ' ?><?= htmlspecialchars($studio['name'], ENT_QUOTES, 'UTF-8') ?>" aria-pressed="<?= $isWishlisted ? 'true' : 'false' ?>">
                                        <i class="bi <?= $isWishlisted ? 'bi-heart-fill text-danger' : 'bi-heart' ?>"></i>
                                    </button>
                                </div>
                                <div class="p-4 d-flex flex-column flex-grow-1 studio-search-card-body">
                                    <?php $studioCategories = array_values(array_filter(array_map('trim', explode(',', (string)($studio['category'] ?? ''))))); ?>
                                    <div class="studio-search-card-title">
                                        <div class="studio-search-title-copy"><h5 class="fw-bold text-dark mb-0 text-truncate"><?= htmlspecialchars($studio['name']) ?></h5><?php if ($studioCityName !== ''): ?><span class="studio-search-city"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i><?= htmlspecialchars($studioCityName, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?></div>
                                        <div class="studio-search-rating <?= (int)$studio['review_count'] === 0 ? 'is-new' : '' ?>"><?php if ((int)$studio['review_count'] > 0): ?><i class="bi bi-star-fill"></i> <?= number_format((float)$studio['avg_rating'], 1) ?> (<?= (int)$studio['review_count'] ?>)<?php else: ?><i class="bi bi-stars" aria-hidden="true"></i> New<?php endif; ?></div>
                                    </div>
                                    <?php if ($studioAddressText !== ''): ?><p class="text-muted small mb-2 studio-search-location"><i class="bi bi-geo-alt me-1 text-primary"></i> <?= htmlspecialchars($studioAddressText, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

                                    <?php if ($studioCategories): ?><div class="studio-search-categories" aria-label="Studio categories"><?php foreach ($studioCategories as $studioCategory): ?><span class="studio-search-category"><i class="bi bi-grid"></i><?= htmlspecialchars($studioCategory, ENT_QUOTES, 'UTF-8') ?></span><?php endforeach; ?><?php if (count($studioCategories) > 1): ?><span class="studio-search-category-more" aria-label="<?= count($studioCategories) - 1 ?> more categories">+<?= count($studioCategories) - 1 ?></span><?php endif; ?></div><?php else: ?><p class="text-muted small mb-3 text-truncate" style="max-width:300px;"><?= htmlspecialchars($studio['description'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

                                    <div class="mt-auto d-flex justify-content-between align-items-center pt-3 border-top" style="border-color:#edf2f7 !important;">
                                        <div>
                                            <?php if ((float)$studio['hourly_rate'] > 0): ?><span class="fs-4 fw-bold text-dark">&#8377;<?= number_format((float)$studio['hourly_rate'], 0) ?></span><span class="text-muted small">/ hour</span><?php else: ?><span class="fs-6 fw-bold text-dark">Price on request</span><?php endif; ?>
                                        </div>
                                        <div class="studio-search-actions"><a href="<?= APP_URL ?>/studios/<?= rawurlencode($studio['slug'] ?? (string)$studio['id']) ?>" class="btn studio-view-details">View Details</a><a href="<?= APP_URL ?>/studios/<?= rawurlencode($studio['slug'] ?? (string)$studio['id']) ?>#bookingCheckoutForm" class="btn btn-primary-gradient studio-result-book">Book Now <i class="bi bi-arrow-right"></i></a></div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            </div>
            <section class="studio-map-layout" data-studio-map-panel aria-label="Map and studio listings" hidden>
                <div class="studio-map-list" id="studioMapListings" aria-label="Studios on the map"></div>
                <div class="studio-map-wrap"><div class="studio-map" id="studiosLeafletMap" role="application" aria-label="Map of studio locations"></div><div class="studio-map-actions"><button type="button" data-map-current-location><i class="bi bi-crosshair"></i><span>My location</span></button><button type="button" data-map-search-area><i class="bi bi-search"></i><span>Search this area</span></button></div><p class="studio-map-status" data-map-status role="status" aria-live="polite"></p></div>
            </section>
            <?php if ($currentPage > 1 || $hasNextPage): ?>
                <nav class="studio-pagination" aria-label="Studio listing pages">
                    <span class="studio-pagination-label">Page <?= $currentPage ?></span>
                    <div class="studio-pagination-actions">
                        <?php if ($currentPage > 1): ?><a class="btn btn-outline-custom" href="<?= htmlspecialchars($studioPageUrl($currentPage - 1), ENT_QUOTES, 'UTF-8') ?>" rel="prev"><i class="bi bi-chevron-left me-1" aria-hidden="true"></i>Previous</a><?php endif; ?>
                        <?php if ($hasNextPage): ?><a class="btn btn-primary-gradient" href="<?= htmlspecialchars($studioPageUrl($currentPage + 1), ENT_QUOTES, 'UTF-8') ?>" rel="next">Next<i class="bi bi-chevron-right ms-1" aria-hidden="true"></i></a><?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js" defer></script>
<script src="<?= APP_URL ?>/js/studios-map.js?v=20261024-map-selection-no-scroll-1" defer></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const card = document.querySelector('.studios-filter-card');
    const toggles = document.querySelectorAll('.studio-filter-toggle, .studio-filter-header-toggle');
    if (!card || !toggles.length) return;
    const setOpen = open => {
        card.classList.toggle('is-open', open);
        document.body.classList.toggle('studio-filter-open', open && window.matchMedia('(max-width: 767.98px)').matches);
        toggles.forEach(toggle => {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            const label = toggle.querySelector('[data-filter-toggle-label], [data-header-filter-label]');
            if (label) label.textContent = open ? 'Close Filters' : 'Filters';
        });
    };
    toggles.forEach(toggle => toggle.addEventListener('click', () => {
        const open = card.classList.toggle('is-open');
        setOpen(open);
    }));
});
</script>
