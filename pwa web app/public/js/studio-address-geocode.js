(() => {
    const endpoint = new URL('../api/v1/studios/resolve-location', document.currentScript.src).href;
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-studio-geocode-form]').forEach((form) => {
            const button = form.querySelector('[data-geocode-address]');
            const status = form.querySelector('[data-geocode-status]');
            const latitude = form.querySelector('[name="latitude"]');
            const longitude = form.querySelector('[name="longitude"]');
            const mapLink = form.querySelector('[name="google_map_link"]');
            if (!button || !status || !latitude || !longitude || !mapLink) return;
            let revision = 0;
            let activeRequest = null;
            const clearLocation = () => {
                revision++;
                activeRequest?.abort();
                latitude.value = '';
                longitude.value = '';
                status.textContent = 'Location changed. Verify the map pin again, or enter its coordinates.';
            };
            mapLink.addEventListener('input', clearLocation);
            ['address', 'city', 'state', 'pincode'].forEach((name) => {
                form.querySelector('[name="' + name + '"]')?.addEventListener('input', clearLocation);
            });
            [latitude, longitude].forEach((input) => input.addEventListener('input', () => {
                revision++;
                activeRequest?.abort();
                status.textContent = 'Coordinates entered manually. Confirm they match the studio pin before saving.';
            }));
            button.addEventListener('click', async () => {
                const url = mapLink.value.trim();
                if (!url) {
                    status.textContent = 'Paste the studio map pin link first.';
                    mapLink.focus();
                    return;
                }
                const requestRevision = revision;
                activeRequest = new AbortController();
                const timeout = setTimeout(() => activeRequest?.abort(), 23000);
                button.disabled = true;
                status.textContent = 'Resolving the studio map pin...';
                try {
                    const response = await fetch(endpoint, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-Token': form.querySelector('[name="csrf_token"]')?.value || ''
                        },
                        body: JSON.stringify({ url }),
                        signal: activeRequest.signal
                    });
                    const data = await response.json();
                    if (revision !== requestRevision) return;
                    if (!response.ok || !data.success) throw new Error(data.message || 'Could not resolve this pin.');
                    const lat = Number(data.coordinates.latitude);
                    const lng = Number(data.coordinates.longitude);
                    if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) {
                        throw new Error('This link returned invalid coordinates.');
                    }
                    latitude.value = lat.toFixed(8);
                    longitude.value = lng.toFixed(8);
                    status.textContent = 'Map pin found. Save the studio to use this location for Near Me.';
                } catch (error) {
                    if (revision !== requestRevision) return;
                    latitude.value = '';
                    longitude.value = '';
                    status.textContent = error.name === 'AbortError'
                        ? 'Map lookup timed out. Try again or enter the exact pin coordinates.'
                        : error.message || 'Map lookup failed. Try again or enter the exact pin coordinates.';
                } finally {
                    clearTimeout(timeout);
                    activeRequest = null;
                    button.disabled = false;
                }
            });
        });
    });
})();
