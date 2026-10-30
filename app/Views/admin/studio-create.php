<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary px-2.5 py-1 text-uppercase fs-xs">Admin Exclusive</span>
                <h2 class="fw-bold mb-0">Create Studio Listing</h2>
            </div>
            <p class="text-white-50 mb-0">Onboard a verified studio, assign it to a studio owner, and configure equipment &amp; media</p>
        </div>
        <a href="<?= APP_URL ?>/admin/studios" class="btn btn-outline-custom">&larr; Back to Studios</a>
    </div>

    <div class="glass-card p-4 p-md-5">
        <form action="<?= APP_URL ?>/admin/studios/create" method="POST" enctype="multipart/form-data" data-studio-geocode-form>
            <?= $csrfField ?>

            <!-- Studio Owner Assignment Section -->
            <div class="p-3 rounded-3 bg-primary-subtle border border-primary-subtle mb-4">
                <div class="row align-items-center g-3">
                    <div class="col-md-5">
                        <label class="form-label text-white fw-bold mb-1">
                            <i class="bi bi-person-badge text-primary me-1"></i> Assign Studio Owner
                        </label>
                        <p class="text-white-50 small mb-0">Select the studio owner who will manage bookings for this location.</p>
                    </div>
                    <div class="col-md-7">
                        <select name="owner_id" class="form-select form-select-dark" required>
                            <option value="">-- Select Studio Owner --</option>
                            <?php foreach ($owners as $owner): ?>
                                <option value="<?= $owner['id'] ?>">
                                    <?= htmlspecialchars($owner['name']) ?> (<?= htmlspecialchars($owner['email']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($owners)): ?>
                            <small class="text-warning mt-1 d-block"><i class="bi bi-exclamation-triangle"></i> No active studio owners found. A studio owner must register before a listing can be assigned.</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Basic Studio Info -->
            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <label class="form-label text-white-50 small fw-bold">Studio Name</label>
                    <input type="text" name="name" class="form-control form-control-dark" placeholder="e.g. Acoustic Waves Recording Suite" required>
                </div>
                <div class="col-12"><fieldset class="studio-category-options"><legend class="form-label text-white-50 small fw-bold">Studio categories</legend><p class="small text-white-50">Choose all that describe this studio.</p><div><?php foreach ($categories as $category): ?><label><input type="checkbox" name="category[]" value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>" <?= $category === 'Recording Studios' ? 'checked' : '' ?>> <?= htmlspecialchars($category) ?></label><?php endforeach; ?></div></fieldset></div>
            </div>

            <div class="mb-4">
                <label class="form-label text-white-50 small fw-bold">Detailed Description & Specifications</label>
                <textarea name="description" class="form-control form-control-dark" rows="4" placeholder="Describe studio amenities, acoustic treatment, microphone lockers, console gear, lighting rigs..." required></textarea>
            </div>

            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">Portfolio &amp; social links</h5>
            <p class="text-white-50 small">Add up to three YouTube videos and public social handles. Existing studio photos and approved guest reviews appear in the portfolio.</p>
            <div class="row g-3 mb-4">
                <?php foreach ([1,2,3] as $videoIndex): ?><div class="col-md-4"><label class="form-label text-white-50 small fw-bold">YouTube video <?= $videoIndex ?></label><input type="url" name="portfolio_video_<?= $videoIndex ?>" class="form-control form-control-dark" placeholder="https://youtube.com/watch?v=..."></div><?php endforeach; ?>
                <?php foreach (['instagram'=>'Instagram','linkedin'=>'LinkedIn','twitter'=>'X / Twitter','youtube'=>'YouTube','facebook'=>'Facebook'] as $socialKey => $socialLabel): ?><div class="col-md-6"><label class="form-label text-white-50 small fw-bold"><?= $socialLabel ?> handle or profile URL</label><input type="text" name="<?= $socialKey ?>_url" class="form-control form-control-dark" placeholder="@yourstudio"></div><?php endforeach; ?>
            </div>

            <!-- Location & Address -->
            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">
                <i class="bi bi-geo-alt text-primary me-2"></i> Location & Address
            </h5>
            <div class="mb-3">
                <label class="form-label text-white-50 small fw-bold">Full Street Address</label>
                <input type="text" name="address" class="form-control form-control-dark" placeholder="e.g. 102 Soundscape Tower, Andheri West" required>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold">City</label>
                    <input type="text" name="city" class="form-control form-control-dark" placeholder="Mumbai" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold">State</label>
                    <input type="text" name="state" class="form-control form-control-dark" placeholder="Maharashtra" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold">Pincode</label>
                    <input type="text" name="pincode" class="form-control form-control-dark" placeholder="400053" required>
                </div>
            </div>

            <?php require __DIR__ . '/../studios/map-fields.php'; ?>

            <!-- Pricing & Hours -->
            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">
                <i class="bi bi-currency-rupee text-success me-2"></i> Pricing & Operating Hours
            </h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold">Hourly Rate (₹)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary text-white-50">₹</span>
                        <input type="number" name="hourly_rate" class="form-control form-control-dark" placeholder="1500" step="50" min="100" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold">Opening Time</label>
                    <input type="time" name="opening_time" class="form-control form-control-dark" value="08:00" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-white-50 small fw-bold">Closing Time</label>
                    <input type="time" name="closing_time" class="form-control form-control-dark" value="22:00" required>
                </div>
            </div>

            <!-- Contact Info -->
            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">
                <i class="bi bi-telephone text-info me-2"></i> Studio Contact Information
            </h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label text-white-50 small fw-bold">Public Contact Email</label>
                    <input type="email" name="email" class="form-control form-control-dark" placeholder="studio@example.com" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-white-50 small fw-bold">Studio WhatsApp Number</label>
                    <input type="text" name="phone" class="form-control form-control-dark" placeholder="+91 98765 43210" required>
                    <small class="text-white-50">Use the number that should receive booking requests. Include the country code.</small>
                </div>
            </div>

            <!-- Studio Images -->
            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">
                <i class="bi bi-images text-warning me-2"></i> Studio photos
            </h5>
            <div class="alert bg-primary-subtle border-primary text-primary mb-3 small">
                <i class="bi bi-info-circle-fill me-1"></i> Photos are optional. Add up to <strong><?= MAX_STUDIO_IMAGES ?> images</strong> (JPG, PNG, or WEBP, up to <?= (int)(MAX_IMAGE_SIZE_BYTES / 1024 / 1024) ?> MB each). The first photo is used as the cover; the studio carousel shows only uploaded photos.
            </div>

            <div class="studio-image-upload mb-4" data-studio-image-upload data-max-images="<?= (int)MAX_STUDIO_IMAGES ?>" data-max-file-size="<?= (int)MAX_IMAGE_SIZE_BYTES ?>">
                <div class="studio-image-grid">
                    <?php for ($imageSlot = 1; $imageSlot <= MAX_STUDIO_IMAGES; $imageSlot++): ?>
                        <section class="studio-image-slot">
                            <div class="studio-image-preview">
                                <img alt="Preview for studio image <?= $imageSlot ?>" data-image-preview hidden>
                                <div class="studio-image-empty" data-image-empty>
                                    <i class="bi bi-image"></i>
                                    <span>Image <?= $imageSlot ?> preview</span>
                                </div>
                                <button type="button" class="studio-image-remove" data-image-remove aria-label="Remove image <?= $imageSlot ?>" hidden>
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                            <label class="form-label text-white-50 small fw-bold" for="adminStudioImage<?= $imageSlot ?>">
                                Image <?= $imageSlot ?><?= $imageSlot === 1 ? ' · Cover photo' : '' ?>
                            </label>
                            <input type="file" id="adminStudioImage<?= $imageSlot ?>" name="images[]" class="form-control form-control-dark" accept="image/jpeg,image/png,image/webp" data-studio-image-input>
                            <small class="studio-image-filename text-white-50" data-image-filename>No image selected</small>
                        </section>
                    <?php endfor; ?>
                </div>
                <p class="small text-white-50 mt-3 mb-1" data-image-count aria-live="polite"></p>
                <p class="small text-danger mb-0" data-image-feedback role="alert"></p>
            </div>

            <!-- Facilities Checkboxes -->
            <h5 class="fw-bold text-white mb-3 pt-2 border-top border-secondary">
                <i class="bi bi-check2-square text-primary me-2"></i> Facilities & Amenities
            </h5>
            <div class="row g-3 mb-4">
                <?php foreach ($facilities as $fac): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="form-check p-3 rounded-3 bg-dark border border-secondary">
                            <input class="form-check-input ms-0 me-2" type="checkbox" name="facilities[]" value="<?= $fac['id'] ?>" id="admin_fac_<?= $fac['id'] ?>">
                            <label class="form-check-label text-white small fw-semibold" for="admin_fac_<?= $fac['id'] ?>">
                                <i class="bi <?= $fac['icon'] ?> text-primary me-1"></i> <?= htmlspecialchars($fac['name']) ?>
                            </label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary">
                <a href="<?= APP_URL ?>/admin/studios" class="btn btn-outline-custom px-4">Cancel</a>
                <button type="submit" class="btn btn-primary-gradient py-3 px-5 fw-bold fs-5">
                    <i class="bi bi-shield-check me-2"></i> Create & Publish Studio
                </button>
            </div>
        </form>
    </div>
</div>
<script src="<?= APP_URL ?>/js/studio-image-upload.js?v=photos-5" defer></script>
