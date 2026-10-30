document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('[data-nearby-results]');
    const page = document.querySelector('[data-studios-page]');
    const baseUrl = window.BMS_BASE_URL || '';
    const mapUrl = `${baseUrl}/studios?view=map&nearby=1`;
    const triggers = document.querySelectorAll('[data-nearby-trigger]');

    const showMap = () => {
        if (!page) {
            window.location.assign(mapUrl);
            return;
        }

        section?.setAttribute('hidden', '');
        page.querySelector('[data-studio-view="map"]')?.click();

        const status = page.querySelector('[data-map-status]');
        if (!navigator.geolocation) {
            if (status) status.textContent = 'Location is unavailable in this browser. The map is ready; pan to your area and choose Search this area.';
            page.querySelector('[data-studio-map-panel]')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }

        if (status) status.textContent = 'Finding your location…';
        navigator.geolocation.getCurrentPosition(position => {
            window.dispatchEvent(new CustomEvent('bms:nearby-map-location', { detail: {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
                accuracy: position.coords.accuracy,
                radius: 25
            }}));
            page.querySelector('[data-studio-map-panel]')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, error => {
            if (status) status.textContent = error.code === error.PERMISSION_DENIED
                ? 'Location permission was denied. The map is ready; pan to your area and choose Search this area.'
                : 'Could not get your location. The map is ready; pan to your area and choose Search this area.';
            page.querySelector('[data-studio-map-panel]')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 });
    };

    triggers.forEach(button => button.addEventListener('click', showMap));

    const query = new URLSearchParams(window.location.search);
    if (page && query.get('view') === 'map') page.querySelector('[data-studio-view="map"]')?.click();
    if (page && query.get('nearby') === '1') showMap();
});
