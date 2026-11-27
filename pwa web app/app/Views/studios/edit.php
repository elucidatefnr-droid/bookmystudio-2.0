<?php
$equipmentItems = json_decode((string)($studio['equipment'] ?? ''), true);
if (!is_array($equipmentItems) || (isset($equipmentItems[0]) && !is_array($equipmentItems[0]))) {
    $legacyEquipment = preg_split('/\r\n|\r|\n/', (string)($studio['equipment'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    $equipmentItems = array_map(static fn($item) => ['name' => trim($item), 'icon' => 'bi-camera-reels'], $legacyEquipment);
}
$equipmentItems = array_values(array_filter($equipmentItems, static fn($item) => is_array($item) && trim((string)($item['name'] ?? '')) !== ''));
if (!$equipmentItems) $equipmentItems = [['name' => '', 'icon' => 'bi-camera-reels']];
$studioCategories = array_filter(array_map('trim', explode(',', (string)($studio['category'] ?? ''))));
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-1">Edit Studio Details</h2>
            <p class="text-white-50 mb-0">Update the listing information customers see.</p>
        </div>
        <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-custom">&larr; Back to Studios</a>
    </div>

    <div class="glass-card p-4 p-md-5">
        <div class="alert alert-info small">
            Deleting a listing archives it from public search. Existing bookings, invoices, and reviews are retained.
        </div>

        <form action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" method="POST" enctype="multipart/form-data" data-studio-geocode-form>
            <?= $csrfField ?>

            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <label class="form-label text-white-50 small fw-bold" for="editStudioName">Studio Name</label>
                    <input id="editStudioName" type="text" name="name" class="form-control form-control-dark" maxlength="150" value="<?= htmlspecialchars($studio['name'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-12"><fieldset class="studio-category-options"><legend class="form-label text-white-50 small fw-bold">Studio categories</legend><p class="small text-white-50">Choose all that describe this studio.</p><div><?php foreach ($categories as $category): ?><label><input type="checkbox" name="category[]" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" <?= in_array($category, $studioCategories, true) ? 'checked' : '' ?>> <?= htmlspecialchars($category) ?></label><?php endforeach; ?></div></fieldset></div>
            </div>

            <div class="mb-4">
                <label class="form-label text-white-50 small fw-bold" for="editStudioDescription">Description</label>
                <textarea id="editStudioDescription" name="description" class="form-control form-control-dark" rows="4"><?= htmlspecialchars($studio['description'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">Portfolio &amp; social links</h5>
            <p class="text-white-50 small">Up to three YouTube videos. Studio photos and approved guest reviews are shown in the public portfolio.</p>
            <div class="row g-3 mb-4">
                <?php foreach ([1,2,3] as $videoIndex): $videoField = 'portfolio_video_' . $videoIndex; ?><div class="col-md-4"><label class="form-label text-white-50 small fw-bold">YouTube video <?= $videoIndex ?></label><input type="url" name="<?= $videoField ?>" class="form-control form-control-dark" value="<?= htmlspecialchars((string)($studio[$videoField] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="https://youtube.com/watch?v=..."></div><?php endforeach; ?>
                <?php foreach (['instagram'=>'Instagram','linkedin'=>'LinkedIn','twitter'=>'X / Twitter','youtube'=>'YouTube','facebook'=>'Facebook'] as $socialKey => $socialLabel): $socialField = $socialKey . '_url'; ?><div class="col-md-6"><label class="form-label text-white-50 small fw-bold"><?= $socialLabel ?> handle or profile URL</label><input type="text" name="<?= $socialField ?>" class="form-control form-control-dark" value="<?= htmlspecialchars((string)($studio[$socialField] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="@yourstudio"></div><?php endforeach; ?>
            </div>

            <div class="mb-4">
                <label class="form-label text-white-50 small fw-bold" for="editStudioEquipment">Equipment included</label>
                <p class="text-white-50 small">Manage each included item as a separate feature.</p>
                <div class="studio-feature-list" data-feature-list="equipment">
                    <?php foreach ($equipmentItems as $equipmentIndex => $equipmentItem): ?>
                        <div class="studio-feature-row studio-equipment-row"><input <?= $equipmentIndex === 0 ? 'id="editStudioEquipment"' : '' ?> type="text" name="equipment[<?= $equipmentIndex ?>][name]" class="form-control form-control-dark" maxlength="120" value="<?= htmlspecialchars((string)$equipmentItem['name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Sony A7 IV camera"><i class="bi <?= htmlspecialchars((string)($equipmentItem['icon'] ?? 'bi-camera-reels'), ENT_QUOTES, 'UTF-8') ?> studio-feature-row-icon" data-facility-icon></i><select name="equipment[<?= $equipmentIndex ?>][icon]" class="form-select form-select-dark" aria-label="Equipment icon"><?php foreach (['bi-camera-reels'=>'Camera','bi-camera'=>'Camera body','bi-mic'=>'Microphone','bi-headphones'=>'Headphones','bi-lightbulb'=>'Lighting','bi-display'=>'Monitor','bi-speaker'=>'Speakers','bi-music-note-beamed'=>'Instrument','bi-sliders'=>'Audio mixer','bi-pc-display'=>'Computer','bi-webcam'=>'Webcam','bi-box-seam'=>'Other gear'] as $icon => $label): ?><option value="<?= $icon ?>" data-icon="<?= $icon ?>" <?= ($equipmentItem['icon'] ?? 'bi-camera-reels') === $icon ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select><button type="button" class="studio-feature-remove" aria-label="Remove equipment item"><i class="bi bi-x-lg"></i></button></div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="studio-feature-add" data-feature-add="equipment"><i class="bi bi-plus-circle me-1"></i> Add equipment</button>
            </div>

            <?php if (isset($images)): ?>
                <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">Studio Images</h5>
                <p class="text-white-50 small mb-3">Select photos to remove, then save your changes. You can add replacement photos below. Photos are optional, with a maximum of <?= (int)MAX_STUDIO_IMAGES ?> per studio. Choose a cover photo from the images you keep.</p>
                <?php if ($images): ?>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <label class="form-check text-white-50 small mb-0">
                            <input class="form-check-input" type="checkbox" data-select-all-existing-images>
                            Select all photos for removal
                        </label>
                        <span class="text-white-50 small" data-existing-image-selection-count aria-live="polite">0 selected</span>
                    </div>
                <?php endif; ?>
                <div class="row g-3 mb-4">
                    <?php $hasPrimaryImage = (bool)array_filter($images, static fn(array $image): bool => !empty($image['is_primary'])); ?>
                    <?php foreach ($images as $imageIndex => $image): ?>
                        <div class="col-6 col-md-4" data-existing-image-card>
                            <div class="h-100 p-2 rounded-3 border border-secondary bg-dark">
                                <img src="<?= htmlspecialchars($image['image_url'], ENT_QUOTES, 'UTF-8') ?>" alt="Current studio photo" class="w-100 rounded-2 mb-2" style="height:150px;object-fit:cover;" onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
                                <div class="studio-image-empty mb-2" hidden style="height:150px"><i class="bi bi-image"></i><span>Image unavailable</span></div>
                                <label class="form-check text-white-50 small mb-0">
                                    <input class="form-check-input" type="checkbox" name="delete_images[]" value="<?= (int)$image['id'] ?>" data-existing-image>
                                    Remove this photo
                                </label>
                                <label class="form-check text-white-50 small mb-0 mt-2">
                                    <input class="form-check-input" type="radio" name="primary_image_id" value="<?= (int)$image['id'] ?>" <?= !empty($image['is_primary']) || (!$hasPrimaryImage && $imageIndex === 0) ? 'checked' : '' ?>>
                                    Use as cover photo
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$images): ?>
                        <div class="col-12"><p class="text-white-50 small mb-0">No images uploaded yet.</p></div>
                    <?php endif; ?>
                </div>

                <div class="alert bg-primary-subtle border-primary text-primary mb-3 small">
                    Add up to <?= (int)MAX_STUDIO_IMAGES ?> photos total. New JPG, PNG, or WEBP images can be up to <?= (int)(MAX_IMAGE_SIZE_BYTES / 1024 / 1024) ?> MB each. The public carousel adjusts to the photos saved here.
                </div>
                <div class="studio-image-upload mb-4" data-studio-image-upload data-max-images="<?= (int)MAX_STUDIO_IMAGES ?>" data-max-file-size="<?= (int)MAX_IMAGE_SIZE_BYTES ?>">
                    <div class="studio-image-grid">
                        <?php for ($imageSlot = 1; $imageSlot <= MAX_STUDIO_IMAGES; $imageSlot++): ?>
                            <section class="studio-image-slot">
                                <div class="studio-image-preview">
                                    <img alt="Preview for new studio image <?= $imageSlot ?>" data-image-preview hidden>
                                    <div class="studio-image-empty" data-image-empty>
                                        <i class="bi bi-image"></i>
                                        <span>New image <?= $imageSlot ?> preview</span>
                                    </div>
                                    <button type="button" class="studio-image-remove" data-image-remove aria-label="Remove selected image <?= $imageSlot ?>" hidden>
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </div>
                                <label class="form-label text-white-50 small fw-bold" for="editStudioImage<?= $imageSlot ?>">New image <?= $imageSlot ?></label>
                                <input type="file" id="editStudioImage<?= $imageSlot ?>" name="images[]" class="form-control form-control-dark" accept="image/jpeg,image/png,image/webp" data-studio-image-input>
                                <small class="studio-image-filename text-white-50" data-image-filename>No image selected</small>
                            </section>
                        <?php endfor; ?>
                    </div>
                    <p class="small text-white-50 mt-3 mb-1" data-image-count aria-live="polite"></p>
                    <p class="small text-danger mb-0" data-image-feedback role="alert"></p>
                </div>
            <?php endif; ?>

            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">Location</h5>
            <div class="mb-3">
                <label class="form-label text-white-50 small fw-bold" for="editStudioAddress">Street Address</label>
                <input id="editStudioAddress" type="text" name="address" class="form-control form-control-dark" value="<?= htmlspecialchars($studio['address'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold" for="editStudioCity">City</label>
                    <input id="editStudioCity" type="text" name="city" class="form-control form-control-dark" value="<?= htmlspecialchars($studio['city'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold" for="editStudioState">State</label>
                    <input id="editStudioState" type="text" name="state" class="form-control form-control-dark" value="<?= htmlspecialchars($studio['state'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold" for="editStudioPincode">Pincode</label>
                    <input id="editStudioPincode" type="text" name="pincode" class="form-control form-control-dark" maxlength="10" value="<?= htmlspecialchars($studio['pincode'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>

            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">Map location</h5>
            <?php require __DIR__ . '/map-fields.php'; ?>

            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">Pricing &amp; Contact</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <input type="hidden" name="show_price" value="0">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="show_price" value="1" id="showStudioPrice" data-price-toggle <?= (float)$studio['hourly_rate'] > 0 ? 'checked' : '' ?>>
                        <label class="form-check-label text-white-50 small fw-bold" for="showStudioPrice">List hourly price</label>
                    </div>
                    <div data-price-fields>
                        <label class="form-label text-white-50 small fw-bold" for="editStudioRate">Hourly Rate (INR)</label>
                        <input id="editStudioRate" type="number" name="hourly_rate" class="form-control form-control-dark" min="1" step="0.01" value="<?= htmlspecialchars((string)$studio['hourly_rate'], ENT_QUOTES, 'UTF-8') ?>" data-hourly-rate>
                    </div>
                    <small class="text-white-50" data-price-note hidden>Customers will see “Price on request.”</small>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold" for="editStudioOpening">Opening Time</label>
                    <input id="editStudioOpening" type="time" name="opening_time" class="form-control form-control-dark" value="<?= htmlspecialchars(substr((string)$studio['opening_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold" for="editStudioClosing">Closing Time</label>
                    <input id="editStudioClosing" type="time" name="closing_time" class="form-control form-control-dark" value="<?= htmlspecialchars(substr((string)$studio['closing_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-white-50 small fw-bold" for="editStudioEmail">Contact Email</label>
                    <input id="editStudioEmail" type="email" name="email" class="form-control form-control-dark" value="<?= htmlspecialchars($studio['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-white-50 small fw-bold" for="editStudioPhone">WhatsApp Number</label>
                    <input id="editStudioPhone" type="text" name="phone" class="form-control form-control-dark" value="<?= htmlspecialchars($studio['phone'], ENT_QUOTES, 'UTF-8') ?>" required>
                    <small class="text-white-50">Include the country code used for booking requests.</small>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary">
                <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-custom">Cancel</a>
                <button type="submit" class="btn btn-primary-gradient px-4 fw-bold"><i class="bi bi-check2-circle me-1"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>
<?php if (isset($images)): ?>
    <script src="<?= APP_URL ?>/js/studio-image-upload.js?v=photos-6" defer></script>
<?php endif; ?>
<script src="<?= APP_URL ?>/js/studio-features.js?v=20261005-1" defer></script>
<script src="<?= APP_URL ?>/js/studio-pricing-toggle.js?v=20261022-1" defer></script>

