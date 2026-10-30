<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">CMS Management</h2>
            <p class="text-white-50 mb-0">Edit content for About Us, Contact Us, Privacy Policy, and Terms & Conditions</p>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach ($pages as $p): ?>
            <div class="col-md-6">
                <div class="glass-card p-4">
                    <h5 class="fw-bold text-white mb-3"><i class="bi bi-file-earmark-text text-primary me-2"></i> <?= htmlspecialchars($p['title']) ?></h5>
                    <form action="<?= APP_URL ?>/admin/cms/update" method="POST">
                        <?= $csrfField ?>
                        <input type="hidden" name="slug" value="<?= $p['slug'] ?>">
                        <div class="mb-3">
                            <label class="form-label text-white-50 small fw-bold">Page Title</label>
                            <input type="text" name="title" class="form-control form-control-dark" value="<?= htmlspecialchars($p['title']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-white-50 small fw-bold">HTML Content</label>
                            <textarea name="content" class="form-control form-control-dark" rows="6" required><?= htmlspecialchars($p['content']) ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary-gradient btn-sm w-100">Update <?= htmlspecialchars($p['title']) ?></button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
