<?php
$userCount = count($users);
$activeCount = count(array_filter($users, static fn($user): bool => ($user['status'] ?? '') === 'active'));
$suspendedCount = count(array_filter($users, static fn($user): bool => ($user['status'] ?? '') !== 'active'));
$userEscape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<section class="admin-list-page">
    <header class="admin-list-header">
        <div><span class="admin-list-eyebrow">Accounts</span><h1>Users</h1><p>Manage customer accounts and view their booking activity.</p></div>
        <div class="admin-list-header-actions"><span class="admin-list-count"><?= $userCount ?> users</span><a href="<?= APP_URL ?>/admin/reports/export?type=users&amp;format=excel" class="btn btn-sm btn-outline-primary"><i class="bi bi-download me-1"></i> Export</a></div>
    </header>

    <div class="admin-list-stats">
        <div><span>Total users</span><strong><?= $userCount ?></strong></div>
        <div><span>Active</span><strong><?= $activeCount ?></strong></div>
        <div><span>Suspended</span><strong><?= $suspendedCount ?></strong></div>
    </div>

    <div class="admin-list-surface">
        <div class="admin-list-table-wrap">
            <table class="admin-list-table">
                <thead><tr><th>User</th><th>Bookings</th><th>Account status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><div class="admin-account-cell"><span class="admin-account-icon"><i class="bi bi-person"></i></span><div><strong><?= $userEscape($user['name']) ?></strong><span><?= $userEscape($user['email']) ?></span><span><?= $userEscape($user['phone'] ?? 'No phone added') ?></span></div></div></td>
                            <td><span class="admin-count-pill"><?= (int)$user['total_bookings'] ?></span></td>
                            <td><span class="admin-status-pill <?= $userEscape($user['status']) ?>"><?= $userEscape(ucfirst($user['status'])) ?></span></td>
                            <td class="text-end"><a href="<?= APP_URL ?>/admin/users/toggle/<?= (int)$user['id'] ?>" class="btn btn-sm <?= $user['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= $user['status'] === 'active' ? 'Suspend' : 'Reactivate' ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$users): ?><tr><td colspan="4" class="admin-list-empty">No customer accounts yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="admin-list-mobile">
            <?php foreach ($users as $user): ?>
                <article class="admin-account-card">
                    <div class="admin-account-cell"><span class="admin-account-icon"><i class="bi bi-person"></i></span><div><strong><?= $userEscape($user['name']) ?></strong><span><?= $userEscape($user['email']) ?></span><span><?= $userEscape($user['phone'] ?? 'No phone added') ?></span></div></div>
                    <div class="admin-account-meta"><span><?= (int)$user['total_bookings'] ?> bookings</span><span class="admin-status-pill <?= $userEscape($user['status']) ?>"><?= $userEscape(ucfirst($user['status'])) ?></span></div>
                    <a href="<?= APP_URL ?>/admin/users/toggle/<?= (int)$user['id'] ?>" class="btn btn-sm <?= $user['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?> w-100"><?= $user['status'] === 'active' ? 'Suspend account' : 'Reactivate account' ?></a>
                </article>
            <?php endforeach; ?>
            <?php if (!$users): ?><div class="admin-list-empty">No customer accounts yet.</div><?php endif; ?>
        </div>
    </div>
</section>
