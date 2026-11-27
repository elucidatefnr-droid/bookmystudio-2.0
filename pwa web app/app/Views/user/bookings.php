<?php
$bookingGroups = [
    'pending' => ['title' => 'Pending requests', 'description' => 'Requests waiting for the studio to respond.', 'icon' => 'bi-hourglass-split', 'bookings' => []],
    'cancelled' => ['title' => 'Cancelled requests', 'description' => 'Booking requests that were cancelled.', 'icon' => 'bi-calendar-x', 'bookings' => []],
    'booked' => ['title' => 'Booked', 'description' => 'Confirmed and completed studio sessions.', 'icon' => 'bi-calendar-check', 'bookings' => []],
];
foreach ($bookings as $booking) {
    if (($booking['status'] ?? '') === 'pending') $bookingGroups['pending']['bookings'][] = $booking;
    elseif (($booking['status'] ?? '') === 'cancelled') $bookingGroups['cancelled']['bookings'][] = $booking;
    elseif (in_array(($booking['status'] ?? ''), ['confirmed', 'completed'], true)) $bookingGroups['booked']['bookings'][] = $booking;
}
$escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$activeCategory = $activeCategory ?? null;
?>
<div class="container py-4 user-bookings-page user-booking-sections-page">
    <div class="user-bookings-heading mb-4">
        <div>
            <h2 class="fw-bold mb-1"><?= $activeCategory ? $bookingGroups[$activeCategory]['title'] : 'My Studio Bookings' ?></h2>
            <p class="text-white-50 mb-0"><?= $activeCategory ? $bookingGroups[$activeCategory]['description'] : 'Choose a booking category to view its details.' ?></p>
        </div>
        <a href="<?= APP_URL ?>/studios" class="btn btn-primary-gradient"><i class="bi bi-plus-lg me-1"></i> Book Studio</a>
    </div>

    <nav class="booking-section-nav" aria-label="Booking categories">
        <?php foreach ($bookingGroups as $key => $group): ?>
            <a href="<?= APP_URL ?>/user/bookings/<?= $key ?>" <?= $activeCategory === $key ? 'aria-current="page"' : '' ?>><i class="bi <?= $group['icon'] ?>"></i><span><?= $group['title'] ?></span><b><?= count($group['bookings']) ?></b></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($activeCategory === null): ?>
        <div class="booking-category-grid">
            <?php foreach ($bookingGroups as $key => $group): ?>
                <a class="booking-category-card <?= $key ?>" href="<?= APP_URL ?>/user/bookings/<?= $key ?>">
                    <span class="booking-category-icon"><i class="bi <?= $group['icon'] ?>"></i></span>
                    <span class="booking-category-count"><?= count($group['bookings']) ?> bookings</span>
                    <strong><?= $group['title'] ?></strong>
                    <small><?= $group['description'] ?></small>
                    <b>View bookings <i class="bi bi-arrow-right"></i></b>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php foreach ($bookingGroups as $key => $group): ?>
        <?php if ($activeCategory !== $key) continue; ?>
        <section class="booking-status-section" id="booking-section-<?= $key ?>">
            <div class="booking-status-heading">
                <span class="booking-status-icon <?= $key ?>"><i class="bi <?= $group['icon'] ?>"></i></span>
                <div><h3><?= $group['title'] ?></h3><p><?= $group['description'] ?></p></div>
                <span class="booking-status-count"><?= count($group['bookings']) ?></span>
            </div>
            <?php if (!$group['bookings']): ?>
                <div class="booking-section-empty"><i class="bi <?= $group['icon'] ?>"></i><span>No <?= strtolower($group['title']) ?> yet.</span></div>
            <?php else: ?>
                <div class="booking-section-list">
                    <?php foreach ($group['bookings'] as $b): ?>
                        <?php
                            $status = (string)($b['status'] ?? '');
                            $awaitingQuote = $status === 'pending' && (float)($b['hourly_rate'] ?? 0) <= 0;
                            $statusLabel = $awaitingQuote ? 'Awaiting studio quote' : ($status === 'pending' ? 'Awaiting studio response' : ucfirst($status));
                            $image = trim((string)($b['primary_image'] ?? '')) ?: 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?auto=format&fit=crop&w=240&q=75';
                        ?>
                        <article class="booking-section-card">
                            <img class="booking-section-photo" src="<?= $escape($image) ?>" alt="<?= $escape($b['studio_name'] ?? 'Studio') ?>" loading="lazy">
                            <div class="booking-section-info">
                                <div class="booking-section-title-row"><h4><?= $escape($b['studio_name'] ?? 'Studio') ?></h4><span class="booking-section-status <?= $key ?>"><?= $escape($statusLabel) ?></span></div>
                                <p class="booking-section-location"><i class="bi bi-geo-alt"></i><?= $escape($b['city'] ?? '') ?></p>
                                <div class="booking-section-meta">
                                    <span><i class="bi bi-calendar3"></i><?= $escape(date('M j, Y', strtotime((string)$b['booking_date']))) ?></span>
                                    <span><i class="bi bi-clock"></i><?= $escape(date('g:i A', strtotime((string)$b['start_time']))) ?> &ndash; <?= $escape(date('g:i A', strtotime((string)$b['end_time']))) ?></span>
                                    <span><i class="bi bi-hourglass"></i><?= number_format((float)($b['total_hours'] ?? 0), 1) ?> hrs</span>
                                </div>
                            </div>
                            <div class="booking-section-total"><small>Booking #<?= $escape($b['booking_number'] ?? '') ?></small><strong><?= $awaitingQuote ? 'Quote pending' : '&#8377;' . number_format((float)($b['final_amount'] ?? 0), 2) ?></strong><?php if (!$awaitingQuote && $status === 'pending' && (float)($b['hourly_rate'] ?? 0) > 0): ?><small>Studio quote: &#8377;<?= number_format((float)$b['hourly_rate'], 2) ?>/hr</small><?php endif; ?></div>
                            <div class="booking-section-actions">
                                <?php if ($status === 'pending'): ?>
                                    <a href="<?= APP_URL ?>/booking/cancel/<?= (int)$b['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Cancel this pending booking request?')">Cancel request</a>
                                <?php elseif ($key === 'booked'): ?>
                                    <a href="<?= APP_URL ?>/booking/invoice/<?= (int)$b['id'] ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-custom"><i class="bi bi-receipt me-1"></i> Invoice</a>
                                <?php else: ?>
                                    <span class="booking-cancelled-note"><i class="bi bi-check2-circle"></i> Request cancelled</span>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
