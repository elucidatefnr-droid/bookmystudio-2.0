<?php
$ownerCount = count($owners);
$verifyCount = count(array_filter($owners, static fn($owner): bool => empty($owner['is_verified'])));
$activeCount = count(array_filter($owners, static fn($owner): bool => ($owner['status'] ?? '') === 'active'));
$ownerEscape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<section class="admin-list-page">
    <header class="admin-list-header">
        <div><span class="admin-list-eyebrow">Accounts</span><h1>Studio owners</h1><p>Manage owner accounts and their studio listings. Owners can sign in after verifying their email.</p></div>
        <div class="admin-list-count"><?= $ownerCount ?> owners</div>
    </header>

    <div class="admin-list-stats">
        <div><span>Total owners</span><strong><?= $ownerCount ?></strong></div>
        <div><span>Active</span><strong><?= $activeCount ?></strong></div>
        <div><span>Email verification needed</span><strong><?= $verifyCount ?></strong></div>
    </div>

    <div class="admin-list-surface">
        <div class="admin-list-table-wrap">
            <table class="admin-list-table">
                <thead><tr><th>Owner</th><th>Studios</th><th>Account status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($owners as $owner): ?>
                        <tr>
                            <td><div class="admin-account-cell"><span class="admin-account-icon"><i class="bi bi-person-workspace"></i></span><div><strong><?= $ownerEscape($owner['name']) ?></strong><span><?= $ownerEscape($owner['email']) ?></span><span><?= $ownerEscape($owner['phone'] ?? 'No phone added') ?></span></div></div></td>
                            <td><span class="admin-count-pill"><?= (int)$owner['total_studios'] ?></span></td>
                            <td><span class="admin-status-pill <?= $ownerEscape($owner['status']) ?>"><?= $ownerEscape(($owner['status'] ?? '') === 'pending' ? (empty($owner['is_verified']) ? 'Verify email' : 'Ready to sign in') : ucfirst($owner['status'])) ?></span></td>
                            <td class="text-end">
                                <form action="<?= APP_URL ?>/admin/owners/status/<?= (int)$owner['id'] ?>" method="POST" class="admin-row-actions">
                                    <?= $csrfField ?>
                                    <?php if ($owner['status'] === 'suspended'): ?><button type="submit" name="status" value="active" class="btn btn-sm btn-outline-success">Reactivate</button><?php else: ?><button type="submit" name="status" value="suspended" class="btn btn-sm btn-outline-danger">Suspend</button><?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$owners): ?><tr><td colspan="4" class="admin-list-empty">No studio owner accounts yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="admin-list-mobile">
            <?php foreach ($owners as $owner): ?>
                <article class="admin-account-card">
                    <div class="admin-account-cell"><span class="admin-account-icon"><i class="bi bi-person-workspace"></i></span><div><strong><?= $ownerEscape($owner['name']) ?></strong><span><?= $ownerEscape($owner['email']) ?></span><span><?= $ownerEscape($owner['phone'] ?? 'No phone added') ?></span></div></div>
                    <div class="admin-account-meta"><span><?= (int)$owner['total_studios'] ?> studios</span><span class="admin-status-pill <?= $ownerEscape($owner['status']) ?>"><?= $ownerEscape(($owner['status'] ?? '') === 'pending' ? (empty($owner['is_verified']) ? 'Verify email' : 'Ready to sign in') : ucfirst($owner['status'])) ?></span></div>
                    <form action="<?= APP_URL ?>/admin/owners/status/<?= (int)$owner['id'] ?>" method="POST" class="admin-row-actions">
                        <?= $csrfField ?>
                        <?php if ($owner['status'] === 'suspended'): ?><button type="submit" name="status" value="active" class="btn btn-sm btn-outline-success">Reactivate</button><?php else: ?><button type="submit" name="status" value="suspended" class="btn btn-sm btn-outline-danger">Suspend</button><?php endif; ?>
                    </form>
                </article>
            <?php endforeach; ?>
            <?php if (!$owners): ?><div class="admin-list-empty">No studio owner accounts yet.</div><?php endif; ?>
        </div>
    </div>
</section>
