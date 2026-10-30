<?php
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$currentUser = $currentUser ?? \App\Core\Auth::user();
$images = $studio['images'] ?? [];
$facilities = $studio['facilities'] ?? [];
$equipmentRaw = (string)($studio['equipment'] ?? '');
$equipmentDecoded = json_decode($equipmentRaw, true);
if (is_array($equipmentDecoded) && (!isset($equipmentDecoded[0]) || is_array($equipmentDecoded[0]))) {
    $equipment = array_values(array_filter(array_map(static function ($item): array {
        if (is_string($item)) return ['name' => trim($item), 'icon' => 'bi-camera-reels'];
        if (!is_array($item)) return ['name' => '', 'icon' => 'bi-camera-reels'];
        $icon = is_string($item['icon'] ?? null) && preg_match('/^bi-[a-z0-9-]+$/', $item['icon']) ? $item['icon'] : 'bi-camera-reels';
        return ['name' => trim((string)($item['name'] ?? '')), 'icon' => $icon];
    }, $equipmentDecoded), static fn($item): bool => $item['name'] !== ''));
} else {
    $legacyEquipment = preg_split('/\r\n|\r|\n/', $equipmentRaw, -1, PREG_SPLIT_NO_EMPTY);
    $equipment = array_map(static fn($item): array => ['name' => trim($item), 'icon' => 'bi-camera-reels'], array_values(array_filter($legacyEquipment, static fn($item): bool => trim($item) !== '')));
}
$today = date('Y-m-d');
$priceUndisclosed = (float)($studio['hourly_rate'] ?? 0) <= 0;
$studioPublicUrl = rtrim(APP_URL, '/') . '/studios/' . rawurlencode((string)($studio['slug'] ?? $studio['id']));
$priceInquiryLink = $priceUndisclosed ? \App\Helpers\WhatsAppHelper::createLink((string)($studio['phone'] ?? ''), 'Hi, I am interested in ' . (string)($studio['name'] ?? 'your studio') . '. Please share the pricing.' . "\n\nListed on BookMyStudio: " . $studioPublicUrl) : null;
$requestedDate = is_string($_GET['date'] ?? null) ? $_GET['date'] : $today;
$parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $requestedDate);
$selectedDate = $parsedDate && $parsedDate->format('Y-m-d') === $requestedDate && $requestedDate >= $today ? $requestedDate : $today;
$openingTime = $studio['opening_time'] ?? '08:00:00';
$closingTime = $studio['closing_time'] ?? '22:00:00';
$studioCategories = array_filter(array_map('trim', explode(',', (string)($studio['category'] ?? 'Studio'))));
$socialProfiles = [];
foreach (['instagram' => 'instagram.com', 'linkedin' => 'linkedin.com', 'twitter' => 'x.com', 'youtube' => 'youtube.com', 'facebook' => 'facebook.com'] as $socialKey => $socialDomain) {
    $socialValue = trim((string)($studio[$socialKey . '_url'] ?? ''));
    if ($socialValue === '') continue;
    if (preg_match('/^https?:\/\//i', $socialValue)) {
        $parts = parse_url($socialValue);
        $host = strtolower((string)($parts['host'] ?? ''));
        $allowedHosts = [$socialDomain];
        if ($socialKey === 'twitter') $allowedHosts[] = 'twitter.com';
        if ($socialKey === 'youtube') $allowedHosts[] = 'youtu.be';
        $hostIsAllowed = in_array($host, $allowedHosts, true);
        foreach ($allowedHosts as $allowedHost) if (str_ends_with($host, '.' . $allowedHost)) $hostIsAllowed = true;
        if (filter_var($socialValue, FILTER_VALIDATE_URL) && $hostIsAllowed) $socialProfiles[$socialKey] = $socialValue;
    } elseif (preg_match('/^@?[A-Za-z0-9._-]{1,100}$/', $socialValue)) {
        $socialProfiles[$socialKey] = 'https://' . $socialDomain . '/' . rawurlencode(ltrim($socialValue, '@'));
    }
}
$portfolioVideos = [];
foreach ([1, 2, 3] as $videoIndex) {
    $videoUrl = trim((string)($studio['portfolio_video_' . $videoIndex] ?? ''));
    if (preg_match('~(?:youtube\.com/(?:watch\?.*v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $videoUrl, $videoMatch)) {
        $portfolioVideos[] = 'https://www.youtube-nocookie.com/embed/' . $videoMatch[1];
    }
}
$mapLink = trim((string)($studio['google_map_link'] ?? ''));
$mapParts = $mapLink !== '' ? parse_url($mapLink) : false;
if (!filter_var($mapLink, FILTER_VALIDATE_URL) || !in_array(strtolower((string)($mapParts['scheme'] ?? '')), ['http', 'https'], true)) {
    $mapLink = '';
}
$mapSearchParts = array_filter([
    trim((string)($studio['name'] ?? '')),
    trim((string)($studio['address'] ?? '')),
    trim((string)($studio['city'] ?? '')),
    trim((string)($studio['state'] ?? '')),
    trim((string)($studio['pincode'] ?? ''))
], static fn(string $part): bool => $part !== '');
if ($mapSearchParts) {
    $mapLink = 'https://www.google.com/maps/search/?api=1&query=' . urlencode(implode(', ', $mapSearchParts));
}
if ($mapLink === '' && is_numeric($studio['latitude'] ?? null) && is_numeric($studio['longitude'] ?? null)) {
    $latitude = (float)$studio['latitude'];
    $longitude = (float)$studio['longitude'];
    if ($latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180) {
        $mapLink = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($latitude . ',' . $longitude);
    }
}
$formatTime = static function ($time): string {
    $timestamp = strtotime((string)$time);
    return $timestamp ? date('g:i A', $timestamp) : (string)$time;
};
?>
<div class="studio-detail-page">
    <div class="container studio-detail-container py-4 py-lg-5">
        <div class="studio-detail-layout">
            <main class="studio-detail-main">
                <header class="studio-detail-heading">
                    <div class="studio-category-label"><?= $escape(implode(' · ', $studioCategories)) ?></div>
                    <div class="studio-title-line"><h1><?= $escape($studio['name'] ?? 'Studio') ?></h1><?php if (!empty($studio['is_verified'])): ?><span class="verified-badge" title="Verified studio" aria-label="Verified studio"><i class="bi bi-patch-check-fill"></i> Verified</span><?php endif; ?></div>
                    <p class="studio-location"><i class="bi bi-geo-alt"></i>
                        <?= $escape(implode(', ', array_filter([$studio['address'] ?? '', $studio['city'] ?? '', $studio['state'] ?? '', $studio['pincode'] ?? '']))) ?>
                    </p>
                    <?php if ($mapLink !== ''): ?><a class="studio-map-link" href="<?= $escape($mapLink) ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-map me-1"></i>Open map</a><?php endif; ?>
                    <div class="studio-rating-pill studio-mobile-rating"><?php if ((int)($studio['review_count'] ?? 0) > 0): ?><i class="bi bi-star-fill"></i><strong><?= number_format((float)$studio['avg_rating'], 1) ?></strong><span>(<?= (int)$studio['review_count'] ?> reviews)</span><?php else: ?><strong>New</strong><span>No reviews yet</span><?php endif; ?></div>
                    <div class="studio-desktop-actions">
                        <div class="studio-rating-pill"><?php if ((int)($studio['review_count'] ?? 0) > 0): ?><i class="bi bi-star-fill"></i><strong><?= number_format((float)$studio['avg_rating'], 1) ?></strong><span>(<?= (int)$studio['review_count'] ?> reviews)</span><?php else: ?><strong>New</strong><span>No reviews yet</span><?php endif; ?></div>
                        <button class="btn-wishlist studio-desktop-icon" type="button" data-studio-id="<?= (int)$studio['id'] ?>" aria-label="Save studio"><i class="bi bi-heart<?= !empty($isWishlisted) ? '-fill' : '' ?>"></i></button>
                        <button class="studio-desktop-icon" type="button" data-share-studio aria-label="Share studio"><i class="bi bi-share"></i></button>
                    </div>
                </header>

                <section class="studio-photo-gallery" aria-label="Studio photos">
                    <div class="studio-desktop-gallery" aria-label="Studio photo gallery">
                        <?php if ($images): ?>
                            <?php foreach (array_slice(array_values($images), 0, 3) as $index => $image): ?>
                                <figure class="studio-desktop-photo <?= $index === 0 ? 'studio-desktop-photo-main' : '' ?>">
                                    <img src="<?= $escape($image['image_url'] ?? '') ?>" alt="<?= $escape($studio['name'] ?? 'Studio') ?> photo <?= $index + 1 ?>" loading="<?= $index ? 'lazy' : 'eager' ?>">
                                    <?php if ($index === 2 && count($images) > 3): ?><span class="studio-photo-more">+<?= count($images) - 3 ?> photos</span><?php endif; ?>
                                </figure>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="studio-desktop-gallery-empty"><i class="bi bi-camera-reels"></i><span>Studio photos coming soon</span></div>
                        <?php endif; ?>
                    </div>
                    <div class="mobile-gallery-actions">
                        <a href="<?= APP_URL ?>/studios" aria-label="Back to studios"><i class="bi bi-chevron-left"></i></a>
                        <div>
                            <button class="btn-wishlist" type="button" data-studio-id="<?= (int)$studio['id'] ?>" aria-label="Save studio"><i class="bi bi-heart<?= !empty($isWishlisted) ? '-fill' : '' ?>"></i></button>
                            <button type="button" data-share-studio aria-label="Share studio"><i class="bi bi-share"></i></button>
                        </div>
                    </div>
                    <?php if ($images): ?>
                        <div id="studioGalleryCarousel" class="carousel slide carousel-fade studio-gallery-carousel" data-bs-ride="carousel" data-bs-interval="3500" data-bs-pause="false">
                            <div class="carousel-indicators">
                                <?php foreach (array_values($images) as $index => $image): ?>
                                    <button type="button" data-bs-target="#studioGalleryCarousel" data-bs-slide-to="<?= $index ?>" class="<?= $index === 0 ? 'active' : '' ?>" <?= $index === 0 ? 'aria-current="true"' : '' ?> aria-label="Show studio photo <?= $index + 1 ?>"></button>
                                <?php endforeach; ?>
                            </div>
                            <div class="carousel-inner">
                                <?php foreach (array_values($images) as $index => $image): ?>
                                    <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                                        <img class="studio-gallery-image" src="<?= $escape($image['image_url'] ?? '') ?>" alt="<?= $escape($studio['name'] ?? 'Studio') ?> photo <?= $index + 1 ?>" loading="<?= $index ? 'lazy' : 'eager' ?>">
                                        <span class="studio-gallery-count"><?= $index + 1 ?> / <?= count($images) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($images) > 1): ?>
                                <button class="carousel-control-prev" type="button" data-bs-target="#studioGalleryCarousel" data-bs-slide="prev" aria-label="Previous photo"><span class="carousel-control-prev-icon"></span></button>
                                <button class="carousel-control-next" type="button" data-bs-target="#studioGalleryCarousel" data-bs-slide="next" aria-label="Next photo"><span class="carousel-control-next-icon"></span></button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="studio-gallery-placeholder"><i class="bi bi-camera-reels"></i><span>Studio photos coming soon</span></div>
                    <?php endif; ?>
                </section>

                    <section class="studio-info-section studio-portfolio-section" aria-labelledby="studioPortfolioHeading">
                        <div class="studio-portfolio-heading"><div><h2 id="studioPortfolioHeading">Studio portfolio</h2><p>Watch the work and follow this studio.</p></div>
                            <?php if ($socialProfiles): ?><div class="studio-social-links"><?php foreach (['instagram'=>'Instagram','linkedin'=>'LinkedIn','twitter'=>'X / Twitter','youtube'=>'YouTube','facebook'=>'Facebook'] as $key => $label): if (empty($socialProfiles[$key])) continue; ?><a href="<?= $escape($socialProfiles[$key]) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= $escape($label) ?>"><i class="bi bi-<?= $key === 'twitter' ? 'twitter-x' : $key ?>"></i></a><?php endforeach; ?></div><?php endif; ?>
                        </div>
                        <?php if ($portfolioVideos): ?><div class="studio-portfolio-videos"><?php foreach ($portfolioVideos as $videoIndex => $videoEmbed): ?><iframe src="<?= $escape($videoEmbed) ?>" title="<?= $escape($studio['name']) ?> portfolio video <?= $videoIndex + 1 ?>" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe><?php endforeach; ?></div><?php else: ?><p class="studio-muted">Work samples coming soon. See the studio photos above for a preview.</p><?php endif; ?>
                    </section>

                <?php if ($facilities || $equipment): ?>
                <div class="mobile-amenity-strip">
                    <?php $highlightsAreFacilities = (bool)$facilities; $highlights = $facilities ?: $equipment; ?>
                    <?php foreach (array_slice($highlights, 0, 4) as $facility): ?>
                        <div><span><i class="bi <?= $highlightsAreFacilities ? 'bi-check-circle-fill' : $escape($facility['icon'] ?? 'bi-camera-reels') ?>"></i></span><small><?= $escape($facility['name']) ?></small></div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <nav class="mobile-detail-tabs" aria-label="Studio details">
                    <a class="active" href="#studio-about" data-detail-tab="about" aria-current="true">About</a>
                    <a href="#studio-amenities" data-detail-tab="amenities">Amenities</a>
                    <a href="#reviews" data-detail-tab="reviews">Reviews</a>
                    <a href="#studio-location" data-detail-tab="location">Location</a>
                </nav>
                <section class="studio-overview-section" id="studio-about" data-mobile-panel="about">
                    <p class="studio-description"><?= nl2br($escape($studio['description'] ?? '')) ?></p>
                    <?php if ($images): ?>
                        <div class="mobile-gallery-thumbnails">
                            <?php foreach (array_values($images) as $index => $image): ?>
                                <button type="button" data-bs-target="#studioGalleryCarousel" data-bs-slide-to="<?= $index ?>" aria-label="View photo <?= $index + 1 ?>"><img src="<?= $escape($image['image_url'] ?? '') ?>" alt="Studio photo <?= $index + 1 ?>" loading="lazy"></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="studio-facts-grid">
                        <div class="studio-fact"><span class="studio-fact-icon"><i class="bi bi-grid-fill"></i></span><div><span>Category</span><strong><?= $escape($studio['category'] ?? 'Studio') ?></strong></div></div>
                        <div class="studio-fact"><span class="studio-fact-icon"><i class="bi bi-currency-rupee"></i></span><div><span>Hourly rate</span><strong><?= $priceUndisclosed ? 'Price on request' : '&#8377;' . number_format((float)$studio['hourly_rate'], 2) . ' / hour' ?></strong></div></div>
                        <div class="studio-fact"><span class="studio-fact-icon"><i class="bi bi-clock"></i></span><div><span>Open</span><strong><?= $escape($formatTime($openingTime)) ?> &ndash; <?= $escape($formatTime($closingTime)) ?></strong></div></div>
                        <div class="studio-fact"><span class="studio-fact-icon"><i class="bi bi-star-fill"></i></span><div><span>Reviews</span><strong><?= (int)($studio['review_count'] ?? 0) ?> customer reviews</strong></div></div>
                    </div>
                </section>

                <section class="studio-info-section" id="studio-amenities" data-mobile-panel="amenities">
                    <h2>Amenities</h2>
                    <?php if ($facilities): ?>
                        <ul class="studio-amenities-list">
                            <?php foreach ($facilities as $facility): ?><li><span class="studio-amenity-icon"><i class="bi bi-check-circle-fill"></i></span><?= $escape($facility['name'] ?? '') ?></li><?php endforeach; ?>
                        </ul>
                    <?php else: ?><p class="studio-muted">The studio has not listed amenities yet.</p><?php endif; ?>
                </section>

                <?php if ($equipment): ?>
                    <section class="studio-info-section studio-equipment-section" data-mobile-panel="amenities">
                        <h2>Equipment included</h2>
                        <ul class="studio-amenities-list">
                            <?php foreach ($equipment as $item): ?><li><span class="studio-amenity-icon"><i class="bi <?= $escape($item['icon'] ?? 'bi-camera-reels') ?>"></i></span><?= $escape($item['name'] ?? '') ?></li><?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>

                <section class="studio-info-section studio-reviews-section" id="reviews" data-mobile-panel="reviews">
                    <div class="studio-reviews-heading"><div><h2>Guest reviews <span><?= (int)($studio['review_count'] ?? 0) ?></span></h2><p>Feedback from guests who booked this studio.</p></div><div class="studio-reviews-score"><?php if ((int)($studio['review_count'] ?? 0) > 0): ?><i class="bi bi-star-fill"></i><strong><?= number_format((float)$studio['avg_rating'], 1) ?></strong><span><?= (int)$studio['review_count'] ?> reviews</span><?php else: ?><strong>New</strong><span>No reviews yet</span><?php endif; ?></div></div>
                    <?php if (!empty($canReview)): ?>
                        <form class="studio-review-form" action="<?= APP_URL ?>/reviews/store" method="POST">
                            <?= $csrfField ?? '' ?>
                            <input type="hidden" name="studio_id" value="<?= (int)$studio['id'] ?>">
                            <input type="hidden" name="booking_id" value="<?= (int)($canReview['id'] ?? 0) ?>">
                            <fieldset class="studio-star-picker mb-2"><legend class="form-label">Your rating</legend><div><?php for ($star = 1; $star <= 5; $star++): ?><label><input type="radio" name="rating" value="<?= $star ?>" required><span aria-label="<?= $star ?> stars">★</span></label><?php endfor; ?></div></fieldset>
                            <textarea class="form-control mb-2" name="comment" rows="3" maxlength="1000" placeholder="Share your experience" required></textarea>
                            <button class="btn btn-outline-primary" type="submit">Submit review</button>
                        </form>
                    <?php endif; ?>
                    <?php if (!empty($reviews)): ?>
                        <div class="studio-review-list">
                            <?php foreach ($reviews as $review): ?>
                                <article class="studio-review">
                                    <div class="studio-review-top"><div class="studio-review-author"><?php if (!empty($review['user_photo'])): ?><img src="<?= $escape($review['user_photo']) ?>" alt="" loading="lazy"><?php else: ?><span class="studio-review-avatar" aria-hidden="true"><?= $escape(mb_strtoupper(mb_substr((string)($review['user_name'] ?? 'G'), 0, 1))) ?></span><?php endif; ?><strong><?= $escape($review['user_name'] ?? 'Guest') ?></strong></div><span><i class="bi bi-star-fill"></i> <?= (int)($review['rating'] ?? 0) ?> · <?= $escape(date('M j, Y', strtotime($review['created_at'] ?? 'now'))) ?></span></div>
                                    <p><?= nl2br($escape($review['comment'] ?? '')) ?></p>
                                    <?php if (!empty($review['owner_reply'])): ?><div class="studio-owner-reply"><strong>Studio response</strong><p><?= nl2br($escape($review['owner_reply'])) ?></p></div><?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?><div class="studio-reviews-empty"><span><i class="bi bi-chat-heart"></i></span><div><strong>No reviews yet</strong><p>Be the first to share your experience at this studio.</p></div></div><?php endif; ?>
                </section>
                <section class="mobile-location-panel" id="studio-location" data-mobile-panel="location">
                    <h2>Location</h2>
                    <p><?= $escape(implode(', ', array_filter([$studio['address'] ?? '', $studio['city'] ?? '', $studio['state'] ?? '']))) ?></p>
                    <?php if ($mapLink !== ''): ?><a href="<?= $escape($mapLink) ?>" target="_blank" rel="noopener">Open in Maps <i class="bi bi-arrow-up-right"></i></a><?php endif; ?>
                </section>
            </main>

            <aside class="studio-detail-sidebar">
                <section class="studio-booking-card">
                    <?php if ($priceUndisclosed): ?>
                    <div class="studio-booking-price"><strong>Price on request</strong></div>
                    <p class="studio-muted">Choose your date and time. The studio will send you a price quote for your request.</p>
                    <?php else: ?>
                    <div class="studio-booking-price"><strong>&#8377;<?= number_format((float)($studio['hourly_rate'] ?? 0), 2) ?></strong><span> / hour</span></div>
                    <?php endif; ?>
                    <form id="bookingCheckoutForm" action="<?= APP_URL ?>/booking/create" method="POST">
                        <?= $csrfField ?? '' ?>
                        <input type="hidden" name="studio_id" value="<?= (int)$studio['id'] ?>">
                        <div class="mobile-date-heading"><h2>Select Date &amp; Time</h2><button type="button" data-open-booking-calendar><i class="bi bi-calendar-event"></i> View Calendar</button></div>
                        <div class="mb-3 booking-date-field">
                            <label class="form-label" for="formBookingDate">Date</label>
                            <input class="form-control" type="date" id="formBookingDate" name="booking_date" value="<?= $selectedDate ?>" min="<?= $today ?>" required>
                        </div>
                        <div class="mobile-date-strip" aria-label="Choose booking date"></div>
                        <div class="mb-3 booking-slot-field">
                            <div class="form-label">Select one or more time slots</div>
                            <div id="availabilityCalendarContainer" aria-live="polite"></div>
                            <small class="studio-muted d-block mt-2">Choose every hour you need. Greyed out times are unavailable.</small>
                        </div>
                        <div id="selectedSlotsFields"></div>
                        <?php if ($currentUser && ($currentUser['role'] ?? '') === 'user'): ?>
                            <div class="mb-3 studio-booking-phone-field">
                                <label class="form-label" for="bookingCustomerPhone">Your phone number <span aria-hidden="true">*</span></label>
                                <input class="form-control" type="tel" id="bookingCustomerPhone" name="customer_phone" value="<?= $escape($currentUser['phone'] ?? '') ?>" autocomplete="tel" inputmode="tel" maxlength="20" placeholder="e.g. +91 98765 43210" pattern="[+]?[0-9() .-]{7,20}" required aria-describedby="bookingPhoneHelp">
                                <small id="bookingPhoneHelp" class="studio-muted">Required so the studio can contact you about your booking.</small>
                            </div>
                        <?php endif; ?>
                        <div class="mobile-pricing-heading"><h2>Pricing</h2><strong><?= $priceUndisclosed ? 'Price on request' : '&#8377;' . number_format((float)($studio['hourly_rate'] ?? 0), 0) . '<small>/hour</small>' ?></strong></div>
                        <div class="studio-booking-summary" aria-live="polite">
                            <div id="selectedSlotLabel" class="studio-selected-slot">Choose available time slots</div>
                            <div><span>Duration</span><strong id="calcHours">&mdash;</strong></div>
                            <div><span>Studio fee</span><strong id="calcBasePrice">&mdash;</strong></div>
                            <div class="studio-summary-total"><span><?= $priceUndisclosed ? 'Final quote' : 'Estimated total' ?></span><strong id="calcFinalAmount">&mdash;</strong></div>
                        </div>
                        <?php if (!$priceUndisclosed): ?><details class="studio-coupon-details"><summary>Add a coupon code</summary><input class="form-control mt-2" name="coupon_code" type="text" maxlength="50" placeholder="Coupon code"></details><?php endif; ?>
                        <details class="studio-coupon-details booking-note-details"><summary>Note for the studio (optional)</summary><label class="visually-hidden" for="studioBookingNote">Note for the studio</label><textarea class="form-control mt-2" id="studioBookingNote" name="notes" rows="2" maxlength="1000" placeholder="Anything the studio should know?"></textarea></details>
                        <?php if ($currentUser && ($currentUser['role'] ?? '') === 'user'): ?>
                            <div class="studio-booker-summary"><i class="bi bi-person-circle"></i><span>Booking as <strong><?= $escape($currentUser['name'] ?? 'User') ?></strong><?= !empty($currentUser['phone']) ? ' Ã‚Â· ' . $escape($currentUser['phone']) : '' ?></span></div>
                            <button class="btn studio-booking-submit" id="requestBookingBtn" type="submit" disabled><i class="bi bi-person"></i><span><?= $priceUndisclosed ? 'Request This Time' : 'Book This Studio' ?></span><i class="bi bi-arrow-right-circle-fill"></i></button>
                            <p class="studio-booking-footnote"><i class="bi bi-shield-check"></i> Your request stays pending until the studio confirms it.</p>
                        <?php else: ?>
                            <a class="btn studio-booking-submit" href="<?= APP_URL ?>/login?redirect=<?= rawurlencode('/studios/' . ($studio['slug'] ?? (int)$studio['id'])) ?>"><i class="bi bi-person"></i><span>Sign in to Book</span><i class="bi bi-arrow-right-circle-fill"></i></a>
                            <p class="studio-booking-footnote">Sign in with a customer account to request this slot.</p>
                        <?php endif; ?>
                    </form>
                </section>
            </aside>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const studioId = <?= (int)$studio['id'] ?>;
    const openingTime = <?= json_encode(substr((string)$openingTime, 0, 5)) ?>;
    const closingTime = <?= json_encode(substr((string)$closingTime, 0, 5)) ?>;
    const rate = <?= json_encode((float)($studio['hourly_rate'] ?? 0)) ?>;
    const dateInput = document.getElementById('formBookingDate');
    const selectedSlotsFields = document.getElementById('selectedSlotsFields');
    if (!dateInput || !selectedSlotsFields) return;
    const button = document.getElementById('requestBookingBtn');
    const money = value => new Intl.NumberFormat('en-IN', {style: 'currency', currency: 'INR'}).format(Number(value));
    const prettyTime = value => {
        const [hour, minute] = value.split(':').map(Number);
        const suffix = hour >= 12 ? 'PM' : 'AM';
        return `${hour % 12 || 12}:${String(minute).padStart(2, '0')} ${suffix}`;
    };
    const recalculate = () => {
        const selected = Array.from(document.querySelectorAll('#slotsContainer .slot-btn.selected'))
            .map(slot => ({start: slot.dataset.startTime, end: slot.dataset.endTime}))
            .sort((a, b) => a.start.localeCompare(b.start));
        const hours = selected.length;
        const valid = hours > 0;
        document.getElementById('calcHours').textContent = valid ? `${hours} ${hours === 1 ? 'hour' : 'hours'}` : '\u2014';
        document.getElementById('calcBasePrice').textContent = valid ? (rate > 0 ? money(rate * hours) : 'Set by studio') : '\u2014';
        document.getElementById('calcFinalAmount').textContent = valid ? (rate > 0 ? money(rate * hours) : 'Quote pending') : '\u2014';
        if (button) button.disabled = !valid;
        selectedSlotsFields.replaceChildren(...selected.flatMap(slot => {
            const start = document.createElement('input'); start.type = 'hidden'; start.name = 'slot_start[]'; start.value = slot.start;
            const end = document.createElement('input'); end.type = 'hidden'; end.name = 'slot_end[]'; end.value = slot.end;
            return [start, end];
        }));
        document.getElementById('selectedSlotLabel').textContent = valid
            ? hours + " selected: " + selected.map(slot => prettyTime(slot.start) + " - " + prettyTime(slot.end)).join(", ")
            : 'Choose available time slots';
    };
    window.onAvailabilityDateChange = () => {
        document.querySelectorAll('#slotsContainer .slot-btn').forEach(slot => slot.classList.remove('selected'));
        recalculate();
    };
    window.onSlotSelect = recalculate;
    if (dateInput && window.StudioCalendar) {
        window.studioAvailabilityCalendar = new StudioCalendar('availabilityCalendarContainer', studioId, openingTime, closingTime, {compact: true, dateInputId: 'formBookingDate'});
    }
    recalculate();
});
</script>


