document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('[data-studios-page]');
    if (!page) return;

    const viewButtons = [...page.querySelectorAll('[data-studio-view]')];
    const grid = page.querySelector('#standardStudioResults');
    const mapPanel = page.querySelector('[data-studio-map-panel]');
    const mapList = page.querySelector('#studioMapListings');
    const mapNode = page.querySelector('#studiosLeafletMap');
    const status = page.querySelector('[data-map-status]');
    const form = page.querySelector('#filterForm');
    const sort = page.querySelector('[name="sort"]');
    const mapEndpoint = page.dataset.mapEndpoint;
    if (!viewButtons.length || !grid || !mapPanel || !mapNode || !form || !mapEndpoint) return;

    let map = null;
    let clusters = null;
    let request = null;
    let markerById = new Map();
    let itemById = new Map();
    let selectedId = null;
    let userMarker = null;
    let fittedInitialResults = false;
    let nearbySearch = null;
    let boundsSearchTimer = 0;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
    const safeImage = value => {
        const image = String(value || '').trim();
        if (/^https:\/\//i.test(image)) return image;
        if (image.startsWith('/uploads/')) return `${window.BMS_BASE_URL || ''}${image}`;
        if (image.startsWith('uploads/')) return `${window.BMS_BASE_URL || ''}/${image}`;
        return '';
    };
    const studioUrl = studio => `${window.BMS_BASE_URL || ''}/studios/${encodeURIComponent(studio.slug || studio.id)}`;
    const mapsSearchUrl = studio => {
        const query = [studio.name, studio.address, studio.city, studio.state, studio.pincode]
            .map(value => String(value || '').trim()).filter(Boolean).join(', ');
        const params = new URLSearchParams({ api: '1', query: query || `${studio.latitude},${studio.longitude}` });
        return `https://www.google.com/maps/search/?${params.toString()}`;
    };
    const priceLabel = rate => Number(rate) > 0 ? `₹${Number(rate).toLocaleString('en-IN')}` : 'Price on request';

    const setView = view => {
        page.dataset.view = view;
        viewButtons.forEach(button => {
            const active = button.dataset.studioView === view;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        mapPanel.hidden = view !== 'map';
        grid.hidden = view === 'map';
        if (view === 'map') {
            initializeMap();
            window.setTimeout(() => map?.invalidateSize(), 80);
        }
    };

    const popupFor = studio => {
        const url = escapeHtml(studioUrl(studio));
        const mapsUrl = escapeHtml(mapsSearchUrl(studio));
        const image = safeImage(studio.primary_image);
        const rating = Number(studio.review_count) > 0
            ? `<span class="studio-map-popup-rating">★ ${Number(studio.avg_rating).toFixed(1)} (${Number(studio.review_count)})</span>`
            : '<span class="studio-map-popup-rating">No reviews yet</span>';
        const distance = studio.distance_km !== null && studio.distance_km !== '' && Number.isFinite(Number(studio.distance_km)) ? ` · ${Number(studio.distance_km).toFixed(1)} km away` : '';
        return `<article class="studio-map-popup">${image ? `<img src="${escapeHtml(image)}" alt="" loading="lazy">` : ''}<div>${studio.is_verified ? '<span class="studio-map-popup-verified"><i class="bi bi-patch-check-fill"></i> Verified</span>' : ''}<strong>${escapeHtml(studio.name)}</strong><span>${escapeHtml([studio.city, studio.address].filter(Boolean).join(' · '))}${escapeHtml(distance)}</span><div>${rating}<b>${escapeHtml(priceLabel(studio.hourly_rate))}</b></div><a href="${url}">View Details <i class="bi bi-arrow-up-right"></i></a><a href="${mapsUrl}" target="_blank" rel="noopener noreferrer">Open in Google Maps <i class="bi bi-map"></i></a></div></article>`;
    };

    const markerFor = studio => {
        const label = Number(studio.hourly_rate) > 0 ? `₹${Number(studio.hourly_rate).toLocaleString('en-IN')}` : 'Ask';
        const icon = L.divIcon({ className: 'studio-price-marker-wrap', html: `<span class="studio-price-marker">${escapeHtml(label)}</span>`, iconSize: [0, 0], iconAnchor: [34, 16] });
        const marker = L.marker([Number(studio.latitude), Number(studio.longitude)], { icon });
        marker.bindPopup(popupFor(studio), { maxWidth: 310, minWidth: 240 });
        marker.on('click', () => selectStudio(studio.id, false));
        return marker;
    };

    const selectStudio = (id, panToMarker = true) => {
        selectedId = String(id);
        itemById.forEach((item, itemId) => item.classList.toggle('is-selected', itemId === selectedId));
        markerById.forEach((item, itemId) => {
            item.setZIndexOffset(itemId === selectedId ? 1000 : 0);
            item.getElement()?.classList.toggle('is-selected', itemId === selectedId);
        });
        const marker = markerById.get(selectedId);
        if (marker && panToMarker) map.setView(marker.getLatLng(), Math.max(map.getZoom(), 13), { animate: true });
        if (marker) marker.openPopup();
        window.requestAnimationFrame(() => marker?.getElement()?.classList.add('is-selected'));
    };

    const renderStudios = (studios, hasMore = false) => {
        if (!clusters) return;
        clusters.clearLayers();
        markerById.clear();
        itemById.clear();
        mapList.replaceChildren();
        const fragment = document.createDocumentFragment();
        studios.forEach(studio => {
            const id = String(studio.id);
            const lat = Number(studio.latitude);
            const lng = Number(studio.longitude);
            if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return;
            const marker = markerFor(studio);
            markerById.set(id, marker);
            clusters.addLayer(marker);

            const item = document.createElement('article');
            item.className = 'studio-map-listing';
            item.dataset.mapStudioId = id;
            const image = safeImage(studio.primary_image);
            const category = String(studio.category || '').split(',')[0].trim();
            const rating = Number(studio.review_count) > 0 ? `★ ${Number(studio.avg_rating).toFixed(1)} · ${Number(studio.review_count)}` : 'No reviews yet';
            const distance = studio.distance_km !== null && studio.distance_km !== '' && Number.isFinite(Number(studio.distance_km)) ? `<span class="studio-map-distance">${Number(studio.distance_km).toFixed(1)} km</span>` : '';
            const mapsUrl = escapeHtml(mapsSearchUrl(studio));
            item.innerHTML = `${image ? `<img src="${escapeHtml(image)}" alt="" loading="lazy">` : '<span class="studio-map-image-placeholder"><i class="bi bi-camera"></i></span>'}<div><div class="studio-map-listing-top">${studio.is_verified ? '<span class="studio-map-verified"><i class="bi bi-patch-check-fill"></i> Verified</span>' : ''}<span>${escapeHtml(category)}</span></div><h3>${escapeHtml(studio.name)}</h3><p><i class="bi bi-geo-alt"></i> ${escapeHtml([studio.city, studio.address].filter(Boolean).join(', '))} ${distance}</p><div class="studio-map-listing-bottom"><span>${escapeHtml(rating)}</span><strong>${escapeHtml(priceLabel(studio.hourly_rate))}${Number(studio.hourly_rate) > 0 ? '<small> / hour</small>' : ''}</strong></div><div class="studio-map-listing-actions"><a href="${escapeHtml(studioUrl(studio))}#bookingCheckoutForm">Book Now <i class="bi bi-arrow-right"></i></a><a href="${mapsUrl}" target="_blank" rel="noopener noreferrer">Open in Google Maps <i class="bi bi-map"></i></a></div></div>`;
            item.addEventListener('click', event => {
                if (!event.target.closest('a')) selectStudio(id);
            });
            itemById.set(id, item);
            fragment.append(item);
        });
        mapList.append(fragment);
        if (!nearbySearch && !fittedInitialResults && markerById.size) {
            const resultBounds = L.featureGroup([...markerById.values()]).getBounds();
            if (resultBounds.isValid()) map.fitBounds(resultBounds, { padding: [36, 36], maxZoom: 12 });
            fittedInitialResults = true;
        }
        status.textContent = studios.length
            ? `${nearbySearch ? 'Nearby' : 'Mapped'} studios: ${studios.length}${hasMore ? '+' : ''}. ${hasMore ? 'Zoom in to load a smaller area.' : 'Markers require a saved studio map pin.'}`
            : nearbySearch ? `No studios with map pins were found within ${nearbySearch.radius} km and this visible map area.` : 'No studios with saved map coordinates match this area and these filters.';
    };

    const fetchStudios = async (includeBounds = true) => {
        if (!map) return;
        if (request) request.abort();
        request = new AbortController();
        const query = new URLSearchParams(new FormData(form));
        if (sort?.value) query.set('sort', sort.value);
        query.delete('page');
        if (nearbySearch) {
            query.set('latitude', String(nearbySearch.latitude));
            query.set('longitude', String(nearbySearch.longitude));
            query.set('radius', String(nearbySearch.radius));
        } else {
            query.delete('latitude');
            query.delete('longitude');
            query.delete('radius');
        }
        if (includeBounds) {
            const bounds = map.getBounds();
            query.set('south', bounds.getSouth().toFixed(6));
            query.set('north', bounds.getNorth().toFixed(6));
            query.set('west', bounds.getWest().toFixed(6));
            query.set('east', bounds.getEast().toFixed(6));
        }
        status.textContent = 'Loading studios on the map…';
        const nearbyRequest = Boolean(nearbySearch);
        const mapRequestData = Object.fromEntries(query.entries());
        mapRequestData.facilities = query.getAll('facilities[]');
        try {
            const response = await fetch(nearbyRequest ? mapEndpoint : `${mapEndpoint}?${query.toString()}`, {
                method: nearbyRequest ? 'POST' : 'GET',
                credentials: 'same-origin',
                headers: nearbyRequest ? { Accept: 'application/json', 'Content-Type': 'application/json' } : { Accept: 'application/json' },
                body: nearbyRequest ? JSON.stringify(mapRequestData) : undefined,
                signal: request.signal
            });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not load map studios.');
            renderStudios(data.studios || [], Boolean(data.has_more));
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = error.message || 'Could not load map studios. Please try again.';
        }
    };

    function initializeMap() {
        if (!window.L) {
            status.textContent = 'The map library could not load. Check your internet connection and try again.';
            return;
        }
        if (map) return;
        map = L.map(mapNode, { scrollWheelZoom: false }).setView([22.8, 79.0], 4.5);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors'
        }).addTo(map);
        clusters = window.L.markerClusterGroup({ showCoverageOnHover: false, chunkedLoading: true, maxClusterRadius: 48 });
        map.addLayer(clusters);
        fetchStudios(true);
        map.on('moveend', () => {
            window.clearTimeout(boundsSearchTimer);
            boundsSearchTimer = window.setTimeout(() => fetchStudios(true), 350);
        });
    }

    viewButtons.forEach(button => button.addEventListener('click', () => {
        nearbySearch = null;
        setView(button.dataset.studioView);
        if (button.dataset.studioView === 'map' && map) fetchStudios(true);
    }));
    window.addEventListener('bms:nearby-map-location', event => {
        const detail = event.detail || {};
        const latitude = Number(detail.latitude);
        const longitude = Number(detail.longitude);
        const radius = Number(detail.radius);
        if (!Number.isFinite(latitude) || !Number.isFinite(longitude) || !Number.isFinite(radius)) return;
        nearbySearch = { latitude, longitude, radius };
        setView('map');
        if (!map || !window.L) return;
        const zoom = radius <= 5 ? 12 : radius <= 10 ? 11 : radius <= 25 ? 10 : 9;
        setUserLocation(latitude, longitude, Number(detail.accuracy) || 1000);
        map.setView([latitude, longitude], zoom);
        fetchStudios(true);
    });
    page.querySelector('[data-map-search-area]')?.addEventListener('click', () => fetchStudios(true));
    page.querySelector('[data-map-current-location]')?.addEventListener('click', () => {
        if (!navigator.geolocation) { status.textContent = 'Location is not available in this browser. You can pan the map to a city.'; return; }
        status.textContent = 'Getting your current location…';
        navigator.geolocation.getCurrentPosition(position => {
            const point = [position.coords.latitude, position.coords.longitude];
            const accuracy = Number.isFinite(position.coords.accuracy) ? Math.max(100, Math.min(position.coords.accuracy, 10000)) : 1000;
            if (nearbySearch) nearbySearch = { latitude: point[0], longitude: point[1], radius: Number(page.querySelector('[data-nearby-radius]')?.value || nearbySearch.radius) };
            setUserLocation(point[0], point[1], accuracy);
            map.setView(point, 12);
            status.textContent = 'Map centered on your approximate location. Choose Search this area to find studios nearby.';
            if (nearbySearch) fetchStudios(true);
        }, error => {
            status.textContent = error.code === 1 ? 'Location permission was denied. Pan the map to your area or use Near Me.' : 'Could not get your location. Pan the map to your area or use Near Me.';
        }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 });
    });

    function setUserLocation(latitude, longitude, rawAccuracy) {
        const point = [latitude, longitude];
        const accuracy = Math.max(100, Math.min(Number(rawAccuracy) || 1000, 10000));
        if (userMarker) userMarker.clearLayers();
        else userMarker = L.layerGroup().addTo(map);
        L.circle(point, { radius: accuracy, color: '#1677ff', weight: 1, fillColor: '#1677ff', fillOpacity: .1 }).addTo(userMarker);
        L.circleMarker(point, { radius: 7, color: '#fff', weight: 3, fillColor: '#1677ff', fillOpacity: 1 }).addTo(userMarker)
            .bindTooltip('Approximate location');
    }

    document.querySelectorAll('#standardStudioResults [data-studio-id]').forEach(card => {
        card.addEventListener('click', event => {
            if (page.dataset.view !== 'map' || event.target.closest('a,button')) return;
            const id = card.dataset.studioId;
            const lat = Number(card.dataset.studioLat);
            const lng = Number(card.dataset.studioLng);
            if (Number.isFinite(lat) && Number.isFinite(lng)) {
                selectStudio(id);
            } else {
                map?.setView([20.5937, 78.9629], 5);
                status.textContent = 'This studio has no saved map pin yet.';
            }
        });
    });
});
