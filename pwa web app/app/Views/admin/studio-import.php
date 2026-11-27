<?php
$previewRows = is_array($previewRows ?? null) ? $previewRows : null;
$result = is_array($result ?? null) ? $result : null;
$photoCoverage = is_array($photoCoverage ?? null) ? $photoCoverage : [];
$totalStudioImages = (int)($totalStudioImages ?? 0);
$studiosWithPhotos = count(array_filter($photoCoverage, static fn(array $studio): bool => !empty($studio['images'])));
$studiosWithoutPhotos = count($photoCoverage) - $studiosWithPhotos;
$photoPreviewUrl = static function (string $url): string {
    $url = trim($url);
    if (str_starts_with($url, '/uploads/')) return rtrim(APP_URL, '/') . $url;
    if (str_starts_with($url, 'uploads/')) return rtrim(APP_URL, '/') . '/' . $url;
    return $url;
};
$readyCount = 0;
$invalidCount = 0;
if ($previewRows) {
    foreach ($previewRows as $previewRow) {
        if (!$previewRow['errors']) $readyCount++;
        else $invalidCount++;
    }
}
?>

<main class="admin-import-page">
    <header class="admin-import-header">
        <div>
            <span class="admin-import-eyebrow"><i class="bi bi-shield-check"></i> Admin studio tools</span>
            <h1>Import studios</h1>
            <p>Upload listings in one Excel workbook. Imported studios belong to the admin account until you transfer them to a studio owner.</p>
        </div>
        <div class="admin-import-header-actions">
            <a href="<?= APP_URL ?>/admin/studios/import/template" class="btn btn-outline-custom">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Download Excel template
            </a>
            <a href="<?= APP_URL ?>/admin/studios" class="btn btn-outline-custom">Back to studios</a>
        </div>
    </header>

    <div class="admin-import-photo-note">
        <span class="admin-import-photo-icon"><i class="bi bi-images"></i></span>
        <div><strong>Import studios first, then add their photos here.</strong><span>Use the Studio ID shown in the import results to match every image to its listing.</span></div>
    </div>

    <section class="admin-import-upload glass-card" aria-labelledby="uploadWorkbookHeading">
        <div class="admin-import-section-heading">
            <span class="admin-import-step">1</span>
            <div><h2 id="uploadWorkbookHeading">Upload a workbook</h2><p>Use the Studios sheet and exact column names from the template.</p></div>
        </div>
        <form action="<?= APP_URL ?>/admin/studios/import/preview" method="POST" enctype="multipart/form-data" class="admin-import-upload-form">
            <?= $csrfField ?>
            <div class="admin-import-file-field">
            <label class="admin-import-file-picker" for="studioImportFile">
                <span class="admin-import-file-icon"><i class="bi bi-cloud-arrow-up"></i></span>
                <span><strong data-import-file-label>Choose an Excel workbook</strong><small>.xlsx or .xls · Maximum 5 MB · Up to 250 studio rows</small></span>
                <input id="studioImportFile" type="file" name="studio_file" accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required>
            </label>
            <button type="button" class="admin-import-file-clear" data-clear-import-file hidden><i class="bi bi-x-circle"></i> Remove selected file</button>
            </div>
            <button type="submit" class="btn btn-primary-gradient"><i class="bi bi-eye me-1"></i> Preview records</button>
        </form>
        <div class="admin-import-upload-help"><i class="bi bi-info-circle"></i> In the rent_per_hour column, enter <strong>No</strong> to publish without showing a price. Download the sample workbook for the full column list and instructions.</div>
    </section>

    <section class="admin-import-images glass-card" aria-labelledby="uploadStudioImagesHeading">
        <div class="admin-import-section-heading">
            <span class="admin-import-image-heading-icon"><i class="bi bi-images"></i></span>
            <div><h2 id="uploadStudioImagesHeading">Bulk upload studio photos</h2><p>Preview every selected image before upload. Exact duplicate images and filename repeats are skipped automatically while other valid studio matches continue.</p></div>
        </div>
        <div class="admin-import-image-format">
            <span><i class="bi bi-123"></i></span>
            <div><strong>Name images with the studio mobile number</strong><small>For one photo, use <code>9876543210.jpg</code>. For multiple photos, use <code>9876543210_01.jpg</code>, <code>9876543210_02.jpg</code>. Studio ID names such as <code>42_01.jpg</code> are also supported.</small></div>
        </div>
        <form action="<?= APP_URL ?>/admin/studios/import/images" method="POST" enctype="multipart/form-data" class="admin-import-image-form">
            <?= $csrfField ?>
            <label class="admin-import-file-picker admin-import-image-picker" for="studioImagesFile" data-image-dropzone>
                <span class="admin-import-file-icon"><i class="bi bi-cloud-arrow-up"></i></span>
                <span><strong data-image-file-label>Choose or drop studio photos</strong><small>JPG, PNG or WebP &middot; Maximum 3 MB each &middot; 50 images per batch</small></span>
                <input id="studioImagesFile" type="file" name="images[]" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-max-files="50" multiple required>
            </label>
            <div class="admin-import-image-selection" data-image-selection hidden aria-live="polite"></div>
            <div class="admin-import-image-form-footer">
                <p><i class="bi bi-info-circle"></i> Name files with a studio mobile number or Studio ID. Duplicate image contents are skipped; other matched files upload. Each studio supports up to 5 photos.</p>
                <button type="submit" class="btn btn-primary-gradient"><i class="bi bi-cloud-arrow-up me-1"></i> Upload matched photos</button>
            </div>
        </form>

        <div class="admin-import-photo-coverage" aria-labelledby="photoCoverageHeading">
            <div class="admin-import-photo-coverage-header">
            <div><h3 id="photoCoverageHeading">All studio photos</h3><p>Every active studio and every saved photo is shown here. Select photos to remove them, then upload replacements above.</p></div>
                <div class="admin-import-photo-coverage-counts"><span><strong><?= count($photoCoverage) ?></strong> studios</span><span class="has-photos"><strong><?= $studiosWithPhotos ?></strong> with photos</span><span class="no-photos"><strong><?= $studiosWithoutPhotos ?></strong> without</span></div>
            </div>
            <div class="admin-import-photo-coverage-tools">
                <label class="visually-hidden" for="photoCoverageSearch">Search studios by ID or name</label>
                <input id="photoCoverageSearch" type="search" placeholder="Find by studio ID, name or city" data-photo-coverage-search>
                <label class="visually-hidden" for="photoCoverageFilter">Filter studios by photo status</label>
                <select id="photoCoverageFilter" data-photo-coverage-filter>
                    <option value="all">All studios</option><option value="with">With photos</option><option value="without">Without photos</option>
                </select>
            </div>
            <?php if ($photoCoverage): ?>
                <form action="<?= APP_URL ?>/admin/studios/import/images/delete" method="POST" data-photo-delete-form>
                    <?= $csrfField ?>
                    <div class="admin-import-photo-delete-toolbar">
                        <label class="admin-import-photo-select-all"><input type="checkbox" data-photo-select-all> <span>Select all shown photos</span></label>
                        <span data-photo-selection-count aria-live="polite">0 photos selected</span>
                        <button type="submit" name="delete_mode" value="selected" class="btn btn-sm btn-outline-danger" data-delete-selected disabled><i class="bi bi-trash3 me-1"></i> Delete selected photos</button>
                        <button type="submit" name="delete_mode" value="all" class="btn btn-sm btn-danger" data-delete-all <?= $totalStudioImages ? '' : 'disabled' ?>><i class="bi bi-trash me-1"></i> Delete all photos</button>
                        <small>Selected photos are removed individually. “Delete all photos” clears every studio gallery.</small>
                    </div>
                <div class="admin-import-photo-coverage-grid" data-photo-coverage-grid>
                    <?php foreach ($photoCoverage as $photoStudio): ?>
                        <?php
                            $photoCount = count($photoStudio['images'] ?? []);
                            $photoDigits = preg_replace('/\D+/', '', (string)($photoStudio['phone'] ?? '')) ?? '';
                            $photoSearchText = strtolower(implode(' ', [(string)$photoStudio['id'], (string)$photoStudio['name'], (string)$photoStudio['city'], (string)($photoStudio['phone'] ?? ''), $photoDigits]));
                        ?>
                        <article class="admin-import-photo-studio" data-photo-studio data-photo-count="<?= $photoCount ?>" data-photo-search="<?= htmlspecialchars($photoSearchText, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="admin-import-photo-studio-thumbs <?= $photoCount === 1 ? 'is-single' : ($photoCount === 2 ? 'is-two' : '') ?>">
                                <?php if ($photoCount): ?>
                                    <?php foreach ($photoStudio['images'] as $imageIndex => $photo): ?>
                                        <label class="admin-import-photo-thumb-option"><img src="<?= htmlspecialchars($photoPreviewUrl((string)$photo['url']), ENT_QUOTES, 'UTF-8') ?>" alt="Photo <?= $imageIndex + 1 ?> for studio <?= (int)$photoStudio['id'] ?>" loading="lazy"><input type="checkbox" value="<?= (int)$photo['id'] ?>" data-photo-delete-check><span class="visually-hidden">Select photo <?= $imageIndex + 1 ?> for <?= htmlspecialchars((string)$photoStudio['name'], ENT_QUOTES, 'UTF-8') ?></span></label>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="admin-import-photo-empty"><i class="bi bi-image"></i><small>No photos yet</small></span>
                                <?php endif; ?>
                            </div>
                            <div class="admin-import-photo-studio-meta">
                                <div><strong>#<?= (int)$photoStudio['id'] ?> · <?= htmlspecialchars((string)$photoStudio['name'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars((string)$photoStudio['city'], ENT_QUOTES, 'UTF-8') ?><?= trim((string)($photoStudio['phone'] ?? '')) !== '' ? ' · ' . htmlspecialchars((string)$photoStudio['phone'], ENT_QUOTES, 'UTF-8') : ' · No mobile number saved' ?></small></div>
                                <span class="admin-import-photo-status <?= $photoCount ? 'has-photos' : 'no-photos' ?>"><?= $photoCount ? $photoCount . ' photo' . ($photoCount === 1 ? '' : 's') : 'No photos' ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <p class="admin-import-photo-empty-filter" data-photo-coverage-empty hidden>No studios match this filter.</p>
                </form>
            <?php else: ?>
                <div class="admin-import-photo-empty-state"><i class="bi bi-images"></i><strong>No studios to preview yet</strong><span>Import studio listings first. Their image status will appear here.</span></div>
                <?php if ($totalStudioImages): ?><form action="<?= APP_URL ?>/admin/studios/import/images/delete" method="POST" class="admin-import-photo-delete-all-empty" data-photo-delete-form><?= $csrfField ?><p><?= $totalStudioImages ?> stored studio photos are outside this preview.</p><button type="submit" name="delete_mode" value="all" class="btn btn-danger" data-delete-all><i class="bi bi-trash me-1"></i> Delete all photos</button></form><?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($previewRows): ?>
        <section class="admin-import-preview glass-card" aria-labelledby="previewHeading">
            <div class="admin-import-section-heading">
                <span class="admin-import-step">2</span>
                <div><h2 id="previewHeading">Review studio listings</h2><p>Imported studios are assigned to your admin account. You can transfer ownership from All Studios after import.</p></div>
            </div>
            <div class="admin-import-counts">
                <span class="admin-import-count" data-import-count="total"><strong><?= count($previewRows) ?></strong> total rows</span>
                <span class="admin-import-count is-ready" data-import-count="ready"><strong><?= $readyCount ?></strong> ready</span>
                <span class="admin-import-count is-owner"><strong>Admin</strong> temporary owner</span>
                <span class="admin-import-count is-invalid" data-import-count="invalid"><strong><?= $invalidCount ?></strong> need correction</span>
            </div>

            <form action="<?= APP_URL ?>/admin/studios/import/process" method="POST">
                <?= $csrfField ?>
                <input type="hidden" name="import_token" value="<?= htmlspecialchars((string)$importToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="admin-import-table-wrap">
                    <table class="admin-import-table">
                        <thead><tr>
                            <th>Row</th><th>Studio name</th><th>Initial owner</th><th>Studio email</th><th>City</th><th>Category</th><th>Rent/hr</th><th>Hours</th><th>Validation</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($previewRows as $row): ?>
                            <?php
                            $statusClass = $row['status'] === 'Valid' ? 'is-ready' : 'is-invalid';
                            $rowMessages = $row['errors'];
                            if (!empty($row['owner_error'])) $rowMessages[] = $row['owner_error'];
                            ?>
                            <tr>
                                <td data-label="Row"><span class="admin-import-row-number"><?= (int)$row['row_number'] ?></span></td>
                                <td data-label="Studio"><strong><?= htmlspecialchars($row['data']['name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                        <td data-label="Initial owner"><span class="admin-import-admin-owner"><i class="bi bi-shield-check"></i> Admin account</span></td>
                                <td data-label="Studio email"><?= htmlspecialchars($row['data']['email'], ENT_QUOTES, 'UTF-8') ?: '<span class="text-muted">—</span>' ?></td>
                                <td data-label="City"><?= htmlspecialchars($row['data']['city'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Category"><?= htmlspecialchars($row['data']['category'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Rent/hr"><?= \App\Helpers\StudioImportHelper::isPriceUndisclosed((string)$row['data']['rent_per_hour']) ? 'Price on request' : ($row['data']['rent_per_hour'] !== '' && is_numeric($row['data']['rent_per_hour']) ? '₹' . number_format((float)$row['data']['rent_per_hour'], 2) : htmlspecialchars($row['data']['rent_per_hour'], ENT_QUOTES, 'UTF-8')) ?></td>
                                <td data-label="Hours"><?= htmlspecialchars($row['data']['opening_time'] . ' – ' . $row['data']['closing_time'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td data-label="Validation">
                                    <span class="admin-import-status <?= $statusClass ?>" data-import-status data-has-errors="<?= $row['errors'] ? '1' : '0' ?>"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($rowMessages): ?><ul class="admin-import-errors"><?php foreach ($rowMessages as $message): ?><li <?= str_starts_with($message, 'Owner Not Found') || str_starts_with($message, 'Owner email') ? 'data-owner-error' : '' ?>><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="admin-import-preview-footer">
                    <p>Rows with field errors are skipped. Valid studios are published under your admin account. Transfer ownership later from All Studios.</p>
                    <button type="submit" class="btn btn-primary-gradient" <?= !$readyCount ? 'disabled' : '' ?>>
                        <i class="bi bi-cloud-check me-1"></i> Import valid studios
                    </button>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($result): ?>
        <section class="admin-import-result glass-card" aria-labelledby="resultHeading">
            <div class="admin-import-section-heading">
                <span class="admin-import-step is-complete"><i class="bi bi-check-lg"></i></span>
                <div><h2 id="resultHeading">Import results</h2><p>Imported studios belong to the admin account. Transfer them from All Studios when you are ready.</p></div>
            </div>
            <div class="admin-import-result-counts">
                <div><span>Total rows</span><strong><?= (int)$result['total_rows'] ?></strong></div>
                <div class="is-ready"><span>Imported</span><strong><?= (int)$result['imported'] ?></strong></div>
                <div><span>Initial owner</span><strong>Admin</strong></div>
                <div class="is-owner"><span>Skipped</span><strong><?= (int)$result['skipped'] ?></strong></div>
                <div class="is-invalid"><span>Failed</span><strong><?= (int)$result['failed'] ?></strong></div>
            </div>
            <div class="admin-import-table-wrap">
                <table class="admin-import-table">
                    <thead><tr><th>Row</th><th>Studio name</th><th>Initial owner</th><th>Studio email</th><th>City</th><th>Category</th><th>Rent/hr</th><th>Hours</th><th>Result</th></tr></thead>
                    <tbody>
                    <?php foreach ($result['rows'] as $row): ?>
                        <?php $statusClass = $row['status'] === 'Imported' ? 'is-ready' : ($row['status'] === 'Skipped' ? 'is-owner' : 'is-invalid'); ?>
                        <tr>
                            <td data-label="Row"><?= (int)$row['row_number'] ?></td>
                            <td data-label="Studio"><strong><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></strong><?php if ($row['studio_id']): ?><small class="admin-import-owner-source">Studio ID: <?= (int)$row['studio_id'] ?></small><?php endif; ?></td>
                            <td data-label="Initial owner"><span class="admin-import-admin-owner"><i class="bi bi-shield-check"></i> Admin account</span></td>
                            <td data-label="Studio email"><?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td data-label="City"><?= htmlspecialchars($row['city'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td data-label="Category"><?= htmlspecialchars($row['category'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td data-label="Rent/hr"><?= \App\Helpers\StudioImportHelper::isPriceUndisclosed((string)$row['rate']) ? 'Price on request' : (is_numeric($row['rate']) ? '₹' . number_format((float)$row['rate'], 2) : htmlspecialchars($row['rate'], ENT_QUOTES, 'UTF-8')) ?></td>
                            <td data-label="Hours"><?= htmlspecialchars($row['opening'] . ' – ' . $row['closing'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td data-label="Result"><span class="admin-import-status <?= $statusClass ?>"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></span><?php if ($row['errors']): ?><ul class="admin-import-errors"><?php foreach ($row['errors'] as $message): ?><li><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul><?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</main>
<script>
document.getElementById('studioImportFile')?.addEventListener('change', function () {
    const picker = this.closest('.admin-import-file-picker');
    const label = picker?.querySelector('[data-import-file-label]');
    if (!label) return;
    label.textContent = this.files?.[0]?.name || 'Choose an Excel workbook';
    picker.classList.toggle('is-selected', Boolean(this.files?.length));
    const clearButton = this.form?.querySelector('[data-clear-import-file]');
    if (clearButton) clearButton.hidden = !this.files?.length;
});
document.querySelector('[data-clear-import-file]')?.addEventListener('click', function () {
    const input = document.getElementById('studioImportFile');
    const picker = input?.closest('.admin-import-file-picker');
    const label = picker?.querySelector('[data-import-file-label]');
    if (!input || !picker || !label) return;
    input.value = '';
    label.textContent = 'Choose an Excel workbook';
    picker.classList.remove('is-selected');
    this.hidden = true;
});
const studioImagesInput = document.getElementById('studioImagesFile');
const imageDropzone = document.querySelector('[data-image-dropzone]');
const imageSelection = document.querySelector('[data-image-selection]');
let selectedImagePreviewUrls = [];
studioImagesInput?.addEventListener('change', function () {
    const files = Array.from(this.files || []);
    const label = document.querySelector('[data-image-file-label]');
    if (label) label.textContent = files.length > 50 ? `Maximum 50 photos per upload (${files.length} selected)` : files.length ? `${files.length} photo${files.length === 1 ? '' : 's'} selected` : 'Choose or drop studio photos';
    imageDropzone?.classList.toggle('is-selected', files.length > 0);
    if (!imageSelection) return;
    selectedImagePreviewUrls.forEach(url => URL.revokeObjectURL(url));
    selectedImagePreviewUrls = [];
    imageSelection.hidden = files.length === 0;
    imageSelection.replaceChildren();
    imageSelection.setAttribute('aria-label', `${files.length} selected photo${files.length === 1 ? '' : 's'}`);
    const byteLabel = bytes => bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
    files.forEach((file, index) => {
        const item = document.createElement('figure');
        item.className = 'admin-import-image-preview-card';
        item.setAttribute('aria-label', `Selected photo ${index + 1}: ${file.name}`);
        const image = document.createElement('img');
        const previewUrl = URL.createObjectURL(file);
        selectedImagePreviewUrls.push(previewUrl);
        image.src = previewUrl;
        image.alt = '';
        image.loading = 'lazy';
        const caption = document.createElement('figcaption');
        const name = document.createElement('strong');
        name.textContent = file.name;
        const size = document.createElement('small');
        size.textContent = byteLabel(file.size);
        caption.append(name, size);
        item.append(image, caption);
        imageSelection.append(item);
    });
    if (files.length > 50) {
        const warning = document.createElement('p');
        warning.className = 'admin-import-image-selection-warning';
        warning.textContent = `Remove ${files.length - 50} photo${files.length - 50 === 1 ? '' : 's'} to upload this batch (50 maximum).`;
        imageSelection.append(warning);
    }
});
studioImagesInput?.closest('form')?.addEventListener('submit', event => {
    if ((studioImagesInput.files?.length || 0) > 50) {
        event.preventDefault();
        studioImagesInput.focus();
    }
});
['dragenter', 'dragover'].forEach(eventName => imageDropzone?.addEventListener(eventName, event => {
    event.preventDefault();
    imageDropzone.classList.add('is-dragging');
}));
imageDropzone?.addEventListener('dragleave', event => {
    event.preventDefault();
    imageDropzone.classList.remove('is-dragging');
});
imageDropzone?.addEventListener('drop', event => {
    event.preventDefault();
    imageDropzone.classList.remove('is-dragging');
    if (!studioImagesInput || !event.dataTransfer?.files?.length) return;
    studioImagesInput.files = event.dataTransfer.files;
    studioImagesInput.dispatchEvent(new Event('change', {bubbles: true}));
});
const coverageGrid = document.querySelector('[data-photo-coverage-grid]');
const coverageSearch = document.querySelector('[data-photo-coverage-search]');
const coverageFilter = document.querySelector('[data-photo-coverage-filter]');
const coverageEmpty = document.querySelector('[data-photo-coverage-empty]');
const photoDeleteForm = document.querySelector('[data-photo-delete-form]');
const selectAllPhotos = photoDeleteForm?.querySelector('[data-photo-select-all]');
const photoSelectionCount = photoDeleteForm?.querySelector('[data-photo-selection-count]');
const deleteSelectedButton = photoDeleteForm?.querySelector('[data-delete-selected]');
const visiblePhotoCards = () => coverageGrid ? Array.from(coverageGrid.querySelectorAll('[data-photo-studio]:not([hidden])')) : [];
const visiblePhotoChecks = () => visiblePhotoCards().flatMap(card => Array.from(card.querySelectorAll('[data-photo-delete-check]')));
const updatePhotoSelection = () => {
    if (!photoDeleteForm) return;
    const checks = Array.from(photoDeleteForm.querySelectorAll('[data-photo-delete-check]'));
    const selectedCount = checks.filter(check => check.checked).length;
    const shownChecks = visiblePhotoChecks().filter(check => !check.disabled);
    const shownSelected = shownChecks.filter(check => check.checked).length;
    if (photoSelectionCount) photoSelectionCount.textContent = `${selectedCount} photo${selectedCount === 1 ? '' : 's'} selected`;
    if (deleteSelectedButton) deleteSelectedButton.disabled = selectedCount === 0;
    if (selectAllPhotos) {
        selectAllPhotos.disabled = shownChecks.length === 0;
        selectAllPhotos.checked = shownChecks.length > 0 && shownSelected === shownChecks.length;
        selectAllPhotos.indeterminate = shownSelected > 0 && shownSelected < shownChecks.length;
    }
    photoDeleteForm.querySelectorAll('[data-photo-studio]').forEach(card => card.classList.toggle('is-selected-for-delete', Boolean(card.querySelector('[data-photo-delete-check]:checked'))));
};
const filterPhotoCoverage = () => {
    if (!coverageGrid) return;
    const query = (coverageSearch?.value || '').trim().toLowerCase();
    const mode = coverageFilter?.value || 'all';
    let visible = 0;
    coverageGrid.querySelectorAll('[data-photo-studio]').forEach(studio => {
        const count = Number(studio.dataset.photoCount || 0);
        const matchesQuery = (studio.dataset.photoSearch || '').includes(query);
        const matchesMode = mode === 'all' || (mode === 'with' ? count > 0 : count === 0);
        studio.hidden = !(matchesQuery && matchesMode);
        if (!studio.hidden) visible++;
    });
    if (coverageEmpty) coverageEmpty.hidden = visible > 0;
    updatePhotoSelection();
};
coverageSearch?.addEventListener('input', filterPhotoCoverage);
coverageFilter?.addEventListener('change', filterPhotoCoverage);
photoDeleteForm?.querySelectorAll('[data-photo-delete-check]').forEach(check => check.addEventListener('change', updatePhotoSelection));
selectAllPhotos?.addEventListener('change', () => {
    visiblePhotoChecks().forEach(check => { if (!check.disabled) check.checked = selectAllPhotos.checked; });
    updatePhotoSelection();
});
photoDeleteForm?.addEventListener('submit', event => {
    const mode = event.submitter?.value;
    if (mode === 'selected') {
        const selectedIds = Array.from(photoDeleteForm.querySelectorAll('[data-photo-delete-check]:checked'), check => check.value);
        if (!selectedIds.length) {
            event.preventDefault();
            return;
        }
        let selectedInput = photoDeleteForm.querySelector('[name="selected_image_ids"]');
        if (!selectedInput) {
            selectedInput = document.createElement('input');
            selectedInput.type = 'hidden';
            selectedInput.name = 'selected_image_ids';
            photoDeleteForm.append(selectedInput);
        }
        selectedInput.value = selectedIds.join(',');
    }
    const confirmation = mode === 'all'
        ? 'Delete every studio photo from the database? This cannot be undone.'
        : 'Delete the selected photos? This cannot be undone.';
    if (!window.confirm(confirmation)) event.preventDefault();
});
filterPhotoCoverage();
</script>
