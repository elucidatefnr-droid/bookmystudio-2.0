<?php
$studioEscape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<section class="admin-studios-page">
    <header class="admin-studios-heading">
        <div>
            <h1>Studio management</h1>
            <p>Review listings, bookings, and verification in one place.</p>
        </div>
        <div class="admin-studios-heading-actions">
            <a href="<?= APP_URL ?>/admin/studios/import" class="btn btn-outline-custom"><i class="bi bi-file-earmark-arrow-up"></i><span>Import</span></a>
            <a href="<?= APP_URL ?>/admin/studios/create" class="btn btn-primary-gradient"><i class="bi bi-plus-lg"></i><span>Add studio</span></a>
            <a href="<?= APP_URL ?>/admin/reports/export?type=studios&amp;format=excel" class="btn btn-outline-custom"><i class="bi bi-file-earmark-excel text-success"></i><span>Export</span></a>
        </div>
    </header>

    <div class="admin-studios-card">
        <?php if (empty($studios)): ?>
            <div class="admin-studios-empty"><span><i class="bi bi-building"></i></span><h2>No studios yet</h2><p>Add a studio or import listings to begin managing them.</p><a href="<?= APP_URL ?>/admin/studios/create" class="btn btn-primary-gradient"><i class="bi bi-plus-lg me-1"></i>Add a studio</a></div>
        <?php else: ?>
            <div class="admin-studios-toolbar">
                <label for="adminStudioSearch"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">Search studios</span></label>
                <input id="adminStudioSearch" type="search" class="form-control" data-admin-studio-search placeholder="Search studio, owner, email, or city" autocomplete="off">
                <span class="admin-studios-search-count" data-admin-studio-count><?= count($studios) ?> studios</span>
            </div>
            <div class="admin-studios-table-wrap">
                <table class="admin-studios-table">
                    <thead><tr><th>Studio</th><th>Owner &amp; location</th><th>Rate &amp; bookings</th><th>Admin rating</th><th>Listing status</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                        <?php foreach ($studios as $s): ?>
                            <?php $studioCategories = array_filter(array_map('trim', explode(',', (string)($s['category'] ?? '')))); ?>
                            <?php $studioSearchText = strtolower(implode(' ', [(string)$s['name'], (string)$s['owner_name'], (string)$s['owner_email'], (string)$s['city'], implode(' ', $studioCategories)])); ?>
                            <tr data-admin-studio-row data-search="<?= $studioEscape($studioSearchText) ?>">
                                <td class="admin-studio-listing-cell" data-label="Studio">
                                    <strong><?= $studioEscape($s['name']) ?></strong>
                                    <div class="admin-studio-categories"><?php foreach ($studioCategories as $category): ?><span><?= $studioEscape($category) ?></span><?php endforeach; ?></div>
                                </td>
                                <td class="admin-studio-owner-cell" data-label="Owner &amp; location">
                                    <strong><?= $studioEscape($s['owner_name']) ?></strong>
                                    <span><?= $studioEscape($s['owner_email']) ?></span>
                                    <small><i class="bi bi-geo-alt"></i> <?= $studioEscape($s['city']) ?></small>
                                </td>
                                <td class="admin-studio-bookings-cell" data-label="Rate &amp; bookings">
                                    <strong><?php if ((float)$s['hourly_rate'] > 0): ?>&#8377;<?= number_format((float)$s['hourly_rate'], 0) ?><small>/ hour</small><?php else: ?>Price not disclosed<?php endif; ?></strong>
                                    <span><?= (int)$s['booking_count'] ?> <?= (int)$s['booking_count'] === 1 ? 'booking' : 'bookings' ?></span>
                                    <small>₹<?= number_format((float)$s['booking_revenue'], 0) ?> paid</small>
                                </td>
                                <td class="admin-studio-rating-cell" data-label="Admin rating">
                                    <form action="<?= APP_URL ?>/admin/studios/rate/<?= (int)$s['id'] ?>" method="POST" class="admin-studio-rating-form">
                                        <?= $csrfField ?>
                                        <select class="form-select form-select-sm" name="admin_rating" aria-label="Admin rating for <?= $studioEscape($s['name']) ?>" required>
                                            <option value="" disabled <?= empty($s['admin_rating']) ? 'selected' : '' ?>>Set rating</option>
                                            <?php for ($rating = 1; $rating <= 5; $rating++): ?><option value="<?= $rating ?>" <?= (int)($s['admin_rating'] ?? 0) === $rating ? 'selected' : '' ?>><?= $rating ?> <?= $rating === 1 ? 'star' : 'stars' ?></option><?php endfor; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary" aria-label="Save admin rating for <?= $studioEscape($s['name']) ?>" title="Save rating"><i class="bi bi-check2"></i></button>
                                    </form>
                                </td>
                                <td class="admin-studio-status-cell" data-label="Listing status">
                                    <div><?php if (!empty($s['is_verified'])): ?><span class="admin-studio-status is-verified"><i class="bi bi-patch-check-fill"></i> Verified</span><?php else: ?><span class="admin-studio-status is-unverified">Unverified</span><?php endif; ?></div>
                                    <div><?php if (!empty($s['deleted_at'])): ?><span class="admin-studio-status is-archived">Archived</span><?php elseif (!empty($s['is_approved'])): ?><span class="admin-studio-status is-live">Live</span><?php else: ?><span class="admin-studio-status is-pending">Pending review</span><?php endif; ?></div>
                                </td>
                                <td class="admin-studio-actions-cell" data-label="Actions">
                                    <a href="<?= APP_URL ?>/admin/studios/edit/<?= (int)$s['id'] ?>" class="btn btn-sm btn-primary-gradient"><i class="bi bi-pencil-square"></i> Edit</a>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-custom" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="More actions for <?= $studioEscape($s['name']) ?>"><i class="bi bi-three-dots"></i><span>More</span></button>
                                        <div class="dropdown-menu dropdown-menu-end admin-studio-actions-menu">
                                            <a class="dropdown-item" href="<?= APP_URL ?>/studios/<?= (int)$s['id'] ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> View public page</a>
                                            <a class="dropdown-item" href="<?= APP_URL ?>/admin/reports/export?type=bookings&amp;studio_id=<?= (int)$s['id'] ?>&amp;format=excel"><i class="bi bi-file-earmark-excel"></i> Export bookings</a>
                                            <div class="dropdown-divider"></div>
                                            <form class="admin-studio-transfer-form" method="POST" action="<?= APP_URL ?>/admin/studios/transfer/<?= (int)$s['id'] ?>">
                                                <?= $csrfField ?>
                                                <label for="studioOwner<?= (int)$s['id'] ?>">Transfer ownership</label>
                                                <?php if (!empty($studioOwners)): ?>
                                                    <div class="admin-studio-owner-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" class="form-control form-control-sm" data-owner-search placeholder="Find by owner name or email" aria-label="Search studio owners" autocomplete="off"></div>
                                                    <select class="form-select form-select-sm" id="studioOwner<?= (int)$s['id'] ?>" name="owner_id" required>
                                                        <option value="">Select studio owner</option>
                                                        <?php foreach ($studioOwners as $studioOwner): ?><option value="<?= (int)$studioOwner['id'] ?>"><?= $studioEscape($studioOwner['name']) ?> · <?= $studioEscape($studioOwner['email']) ?></option><?php endforeach; ?>
                                                    </select>
                                                    <button class="btn btn-sm btn-primary-gradient" type="submit">Transfer studio</button>
                                                <?php else: ?>
                                                    <small>No active studio owners are available.</small>
                                                <?php endif; ?>
                                            </form>
                                            <?php if (!empty($s['deleted_at'])): ?>
                                                <form method="POST" action="<?= APP_URL ?>/admin/studios/restore/<?= (int)$s['id'] ?>" onsubmit="return confirm('Restore this studio listing?');"><?= $csrfField ?><button type="submit" class="dropdown-item"><i class="bi bi-arrow-counterclockwise"></i> Restore listing</button></form>
                                            <?php else: ?>
                                                <a class="dropdown-item" href="<?= APP_URL ?>/admin/studios/verify/<?= (int)$s['id'] ?>"><i class="bi bi-patch-check"></i><?= !empty($s['is_verified']) ? 'Remove verified badge' : 'Mark as verified' ?></a>
                                                <div class="dropdown-divider"></div>
                                                <form method="POST" action="<?= APP_URL ?>/admin/studios/delete/<?= (int)$s['id'] ?>" onsubmit="return confirm('Archive this studio listing? Its bookings and invoices will be kept.');"><?= $csrfField ?><button type="submit" class="dropdown-item text-danger"><i class="bi bi-archive"></i> Archive listing</button></form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="admin-studios-no-results" data-admin-studio-empty hidden>No studios match that search.</p>
        <?php endif; ?>
    </div>
</section>
<script src="<?= APP_URL ?>/js/admin-studios.js?v=search-owner-1" defer></script>
