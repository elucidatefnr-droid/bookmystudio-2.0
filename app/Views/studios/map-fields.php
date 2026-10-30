<div class="mb-4">
    <label class="form-label text-white-50 small fw-bold" for="studioMapLink">Studio map link</label>
    <input id="studioMapLink" type="url" name="google_map_link" class="form-control form-control-dark" maxlength="2000" value="<?= htmlspecialchars((string)($studio['google_map_link'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Paste the studio pin or share link" required>
    <button type="button" class="btn btn-outline-custom mt-2" data-geocode-address><i class="bi bi-geo-alt me-1"></i> Verify map location</button>
    <p class="small text-white-50 mt-2 mb-0" data-geocode-status aria-live="polite">Use a Google Maps, Apple Maps, Bing Maps or OpenStreetMap pin. The saved coordinates make your studio discoverable in Near Me.</p>
    <details class="mt-3">
        <summary>Enter exact pin coordinates manually</summary>
        <p class="small mt-2">If a share link cannot be resolved, copy the latitude and longitude from the studio's map pin. Do not use the city centre.</p>
        <div class="row g-2">
            <label class="col-md-6">Latitude
                <input type="number" name="latitude" min="-90" max="90" step="any" class="form-control form-control-dark" value="<?= htmlspecialchars((string)($studio['latitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label class="col-md-6">Longitude
                <input type="number" name="longitude" min="-180" max="180" step="any" class="form-control form-control-dark" value="<?= htmlspecialchars((string)($studio['longitude'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            </label>
        </div>
    </details>
</div>
