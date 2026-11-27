<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Review Moderation</h2>
            <p class="text-white-50 mb-0">Hide or approve customer reviews submitted across studios</p>
        </div>
    </div>

    <div class="glass-card p-4">
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0">
                <thead>
                    <tr class="text-white-50 border-secondary">
                        <th>Studio</th>
                        <th>User</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Status</th>
                        <th class="text-end">Moderation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $r): ?>
                        <tr>
                            <td class="fw-bold text-white"><?= htmlspecialchars($r['studio_name']) ?></td>
                            <td><?= htmlspecialchars($r['user_name']) ?></td>
                            <td class="text-warning"><?= str_repeat('&#9733;', max(0, min(5, (int)$r['rating']))) ?></td>
                            <td class="text-white-50 small" style="max-width:300px;"><?= htmlspecialchars($r['comment']) ?></td>
                            <td>
                                <?php if ($r['status'] === 'approved'): ?>
                                    <span class="badge bg-success">Approved</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Hidden</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= APP_URL ?>/admin/reviews/toggle/<?= $r['id'] ?>" class="btn btn-sm <?= $r['status'] === 'approved' ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                    <?= $r['status'] === 'approved' ? 'Hide Review' : 'Approve' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
