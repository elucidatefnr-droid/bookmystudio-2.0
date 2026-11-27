<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color:#0f172a;">My Studio Listings</h4>
        <p class="mb-0" style="color:#64748b;">Manage your studios, facilities, and availability</p>
    </div>
    <a href="<?= APP_URL ?>/owner/studios/create" class="btn btn-primary-gradient"><i class="bi bi-plus-lg me-1"></i> Create Studio</a>
</div>

<div class="glass-card p-4">
    <?php if (empty($studios)): ?>
        <div class="text-center py-5" style="color:#64748b;">
            <i class="bi bi-building-lock fs-1 mb-3 d-block text-primary opacity-50"></i>
            <h5>No Studios Assigned Yet</h5>
            <p>Create your first studio listing to start managing bookings and facilities.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr style="font-size:0.78rem;text-transform:uppercase;letter-spacing:.05em;color:#64748b;border-bottom:1px solid #f1f5f9;">
                        <th class="py-3 px-3" style="background:#f8fafc;">Studio</th>
                        <th class="py-3 px-3" style="background:#f8fafc;">Category</th>
                        <th class="py-3 px-3" style="background:#f8fafc;">Location</th>
                        <th class="py-3 px-3" style="background:#f8fafc;">Hourly Rate</th>
                        <th class="py-3 px-3" style="background:#f8fafc;">Status</th>
                        <th class="py-3 px-3 text-end" style="background:#f8fafc;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($studios as $s): ?>
                        <tr style="border-bottom:1px solid #f1f5f9;">
                            <td class="px-3">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= htmlspecialchars($s['primary_image'] ?? 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04') ?>" class="rounded" style="width:50px; height:50px; object-fit:cover;">
                                    <div>
                                        <div class="fw-semibold" style="color:#0f172a;"><?= htmlspecialchars($s['name']) ?></div>
                                        <small style="color:#64748b;"><?= htmlspecialchars($s['phone']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3"><span class="category-badge"><?= htmlspecialchars($s['category']) ?></span></td>
                            <td class="px-3"><?= htmlspecialchars($s['city']) ?>, <?= htmlspecialchars($s['state']) ?></td>
                            <td class="px-3 fw-bold" style="color:#0f172a;"><?php if ((float)$s['hourly_rate'] > 0): ?>&#8377;<?= number_format((float)$s['hourly_rate'], 2) ?>/hr<?php else: ?>Price not disclosed<?php endif; ?></td>
                            <td class="px-3">
                                    <?php if (empty($s['is_approved'])): ?><span class="badge bg-warning text-dark">Not published</span>
                                    <?php elseif ($s['status'] === 'active'): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Paused</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 text-end">
                                <div class="btn-group">
                                    <?php if (!empty($s['is_approved'])): ?><a href="<?= APP_URL ?>/studios/<?= $s['id'] ?>" target="_blank" class="btn btn-sm btn-outline-custom" title="View Public Page"><i class="bi bi-eye"></i></a><?php endif; ?>
                                    <a href="<?= APP_URL ?>/owner/studios/edit/<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit studio details"><i class="bi bi-pencil-square"></i> Edit</a>
                                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#facilities<?= (int)$s['id'] ?>">Facilities</button>
                                    <?php if (!empty($s['is_approved'])): ?><a href="<?= APP_URL ?>/owner/studios/toggle/<?= $s['id'] ?>" class="btn btn-sm btn-outline-warning" title="Pause / Activate">
                                        <?= $s['status'] === 'active' ? 'Pause' : 'Activate' ?>
                                    </a><?php endif; ?>
                                    <form method="POST" action="<?= APP_URL ?>/owner/studios/delete/<?= (int)$s['id'] ?>" onsubmit="return confirm('Remove this studio from your listings? Its bookings and invoices will be kept.');">
                                        <?= $csrfField ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete studio"><i class="bi bi-trash3"></i> Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr class="collapse" id="facilities<?= (int)$s['id'] ?>"><td colspan="6" class="p-3 bg-light">
                            <?php $studioFacilities = array_map('intval', array_column((new \App\Models\Studio())->getFacilities((int)$s['id']), 'id')); ?>
                            <form method="POST" action="<?= APP_URL ?>/owner/studios/facilities/<?= (int)$s['id'] ?>">
                                <?= $csrfField ?>
                                <div class="d-flex flex-wrap gap-3 mb-3"><?php foreach ($allFacilities as $facility): ?><label class="form-check"><input class="form-check-input" type="checkbox" name="facilities[]" value="<?= (int)$facility['id'] ?>" <?= in_array($facility['id'], $studioFacilities) ? 'checked' : '' ?>> <i class="bi <?= htmlspecialchars($facility['icon'] ?? 'bi-check-circle', ENT_QUOTES, 'UTF-8') ?> me-1"></i><?= htmlspecialchars($facility['name']) ?></label><?php endforeach; ?></div>
                                <div class="studio-facility-manage">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2"><strong>Add a custom facility</strong><button type="button" class="studio-feature-add" data-feature-add="facility"><i class="bi bi-plus-circle me-1"></i>Add row</button></div>
                                    <div class="studio-feature-list" data-feature-list="facility">
                                        <div class="studio-feature-row studio-facility-row">
                                            <input type="text" name="custom_facilities[0][name]" class="form-control" maxlength="80" placeholder="Facility name">
                                            <i class="bi bi-stars studio-feature-row-icon" data-facility-icon></i>
                                            <select name="custom_facilities[0][icon]" class="form-select" aria-label="Facility icon">
                                                <?php foreach (['bi-stars'=>'Sparkles','bi-snow'=>'Air conditioning','bi-wifi'=>'Wi-Fi','bi-camera'=>'Camera','bi-lightbulb'=>'Lighting','bi-people'=>'People','bi-display'=>'Display','bi-mic'=>'Microphone','bi-music-note-beamed'=>'Music','bi-cup-hot'=>'Refreshments','bi-shield-check'=>'Shield','bi-check-circle'=>'Check'] as $icon => $label): ?><option value="<?= $icon ?>" data-icon="<?= $icon ?>"><?= $label ?></option><?php endforeach; ?>
                                            </select>
                                            <button type="button" class="studio-feature-remove" aria-label="Remove facility row"><i class="bi bi-x-lg"></i></button>
                                        </div>
                                    </div>
                                    <button class="btn btn-sm btn-primary mt-2" type="submit">Save facilities</button>
                                </div>
                            </form>
                        </td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<script src="<?= APP_URL ?>/js/studio-features.js?v=20261005-1" defer></script>

