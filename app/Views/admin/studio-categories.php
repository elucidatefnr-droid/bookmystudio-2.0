<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h1 class="h3 fw-bold mb-1">Studio Categories</h1><p class="text-muted mb-0">Manage the categories owners can assign to studio listings.</p></div>
    </div>

    <section class="glass-card p-4 mb-4">
        <h2 class="h5 fw-bold mb-3">Add a category</h2>
        <form action="<?= APP_URL ?>/admin/studio-categories/create" method="POST" class="d-flex flex-wrap gap-2">
            <?= $csrfField ?>
            <input type="text" name="name" class="form-control form-control-dark" maxlength="120" placeholder="Category name" required style="max-width:420px">
            <button class="btn btn-primary-gradient" type="submit"><i class="bi bi-plus-lg me-1"></i>Add category</button>
        </form>
    </section>

    <section class="glass-card p-4">
        <h2 class="h5 fw-bold mb-3">Current categories</h2>
        <?php if (!$categories): ?><p class="text-muted mb-0">No categories have been added.</p><?php else: ?>
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th>Category</th><th>Listings using it</th><th class="text-end">Actions</th></tr></thead>
                <tbody><?php foreach ($categories as $category): ?>
                    <tr>
                        <td><form id="rename-category-<?= (int)$category['id'] ?>" action="<?= APP_URL ?>/admin/studio-categories/rename/<?= (int)$category['id'] ?>" method="POST"><?= $csrfField ?><input class="form-control form-control-dark" type="text" name="name" value="<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>" maxlength="120" required style="max-width:420px"></form></td>
                        <td><?= (int)$category['usage_count'] ?></td>
                        <td class="text-end text-nowrap"><button form="rename-category-<?= (int)$category['id'] ?>" class="btn btn-sm btn-outline-primary" type="submit">Rename</button>
                            <?php if ((int)$category['usage_count'] === 0): ?><form class="d-inline" action="<?= APP_URL ?>/admin/studio-categories/delete/<?= (int)$category['id'] ?>" method="POST" onsubmit="return confirm('Delete this category?')"><?= $csrfField ?><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form><?php else: ?><button class="btn btn-sm btn-outline-secondary" type="button" disabled title="Remove it from assigned listings before deleting">Delete</button><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </section>
</div>
