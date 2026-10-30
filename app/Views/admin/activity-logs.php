<?php
$totalPages = max(1, (int)ceil($totalLogs / $perPage));
$pageUrl = static function (int $page) use ($filters): string {
    return APP_URL . '/admin/activity-logs?' . http_build_query(array_filter($filters + ['page' => $page], static fn($value) => $value !== ''));
};
?>
<div class="container-fluid py-4 activity-log-page">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Activity Logs</h1>
            <p class="text-muted mb-0">Request history across the site, including page visits, form actions, API requests, and failed responses.</p>
        </div>
        <span class="badge text-bg-light border px-3 py-2">Newest first - <?= number_format($totalLogs) ?> records</span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6">
            <div class="stat-card h-100"><span class="text-muted small">Requests in the last 24 hours</span><strong class="d-block fs-3"><?= number_format((int)($summary['total_24h'] ?? 0)) ?></strong></div>
        </div>
        <div class="col-12 col-md-6">
            <div class="stat-card h-100"><span class="text-muted small">Failed requests in the last 24 hours</span><strong class="d-block fs-3 <?= (int)($summary['failed_24h'] ?? 0) ? 'text-danger' : '' ?>"><?= number_format((int)($summary['failed_24h'] ?? 0)) ?></strong></div>
        </div>
    </div>

    <form class="activity-log-filters mb-3" method="GET" action="<?= APP_URL ?>/admin/activity-logs">
        <div class="activity-log-search"><label for="activityLogSearch" class="visually-hidden">Search logs</label><input id="activityLogSearch" class="form-control" type="search" name="q" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Search action, user, or IP"></div>
        <select class="form-select" name="role" aria-label="Filter by role">
            <option value="">All actors</option>
            <?php foreach (['guest' => 'Guest', 'user' => 'User', 'owner' => 'Owner', 'admin' => 'Admin'] as $value => $label): ?><option value="<?= $value ?>" <?= $filters['role'] === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
        </select>
        <select class="form-select" name="method" aria-label="Filter by request method">
            <option value="">All methods</option>
            <?php foreach (['GET', 'POST'] as $value): ?><option value="<?= $value ?>" <?= $filters['method'] === $value ? 'selected' : '' ?>><?= $value ?></option><?php endforeach; ?>
        </select>
        <select class="form-select" name="status" aria-label="Filter by result">
            <option value="">All results</option>
            <option value="successful" <?= $filters['status'] === 'successful' ? 'selected' : '' ?>>Successful</option>
            <option value="failed" <?= $filters['status'] === 'failed' ? 'selected' : '' ?>>Failed (4xx/5xx)</option>
        </select>
        <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Filter</button>
        <?php if ($filters['q'] !== '' || $filters['role'] !== '' || $filters['method'] !== '' || $filters['status'] !== ''): ?><a class="btn btn-outline-secondary" href="<?= APP_URL ?>/admin/activity-logs">Clear</a><?php endif; ?>
    </form>

    <div class="activity-log-table-wrap">
        <table class="table align-middle mb-0 activity-log-table">
            <thead><tr><th scope="col">Time</th><th scope="col">Actor</th><th scope="col">Activity</th><th scope="col">Result</th><th scope="col">Error detail</th><th scope="col">IP address</th><th scope="col">Browser</th></tr></thead>
            <tbody>
            <?php if (!$logs): ?>
                <tr><td colspan="7" class="text-center text-muted py-5">No activity records match these filters.</td></tr>
            <?php else: foreach ($logs as $log): ?>
                <tr>
                    <td class="text-nowrap"><strong><?= htmlspecialchars(date('d M Y', strtotime($log['created_at'])), ENT_QUOTES, 'UTF-8') ?></strong><small class="d-block text-muted"><?= htmlspecialchars(date('h:i:s A', strtotime($log['created_at'])), ENT_QUOTES, 'UTF-8') ?></small></td>
                    <td><strong><?= htmlspecialchars($log['user_name'] ?: ($log['user_id'] ? 'User #' . $log['user_id'] : 'Guest'), ENT_QUOTES, 'UTF-8') ?></strong><small class="d-block text-muted"><?= htmlspecialchars($log['user_role'] ?: 'Unauthenticated', ENT_QUOTES, 'UTF-8') ?><?= !empty($log['user_email']) ? ' | ' . htmlspecialchars($log['user_email'], ENT_QUOTES, 'UTF-8') : '' ?></small></td>
                    <td class="activity-log-action"><strong><?= htmlspecialchars($log['action'], ENT_QUOTES, 'UTF-8') ?></strong><small class="d-block text-muted"><?= htmlspecialchars($log['request_method'] . ' ' . $log['request_path'], ENT_QUOTES, 'UTF-8') ?></small></td>
                    <td><span class="activity-log-status <?= (int)$log['status_code'] >= 400 ? 'is-failed' : 'is-success' ?>"><?= (int)$log['status_code'] ?></span></td>
                    <td class="text-nowrap"><?php if (!empty($log['error_type'])): ?><strong><?= htmlspecialchars($log['error_type'], ENT_QUOTES, 'UTF-8') ?></strong><small class="d-block text-muted"><?= htmlspecialchars($log['error_location'] ?? '', ENT_QUOTES, 'UTF-8') ?></small><?php else: ?>-<?php endif; ?></td>
                    <td class="text-nowrap"><?= htmlspecialchars($log['ip_address'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="activity-log-agent" title="<?= htmlspecialchars($log['user_agent'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($log['user_agent'] ?: '-', ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <nav class="d-flex align-items-center justify-content-between gap-3 mt-3" aria-label="Activity log pages">
        <span class="text-muted small">Page <?= $currentPage ?> of <?= $totalPages ?></span>
        <div class="d-flex gap-2">
            <?php if ($currentPage > 1): ?><a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars($pageUrl($currentPage - 1), ENT_QUOTES, 'UTF-8') ?>">Previous</a><?php endif; ?>
            <?php if ($currentPage < $totalPages): ?><a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars($pageUrl($currentPage + 1), ENT_QUOTES, 'UTF-8') ?>">Next</a><?php endif; ?>
        </div>
    </nav>
    <?php endif; ?>
</div>
