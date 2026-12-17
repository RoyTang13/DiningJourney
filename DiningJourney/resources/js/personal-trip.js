import { rankTrip } from './trip-ranking';

const trip = document.querySelector('[data-personal-trip]');

if (trip instanceof HTMLElement) {
    const generate = trip.querySelector('[data-trip-generate]');
    const add = trip.querySelector('[data-trip-add]');
    const results = trip.querySelector('[data-trip-results]');
    const fields = trip.querySelector('[data-trip-fields]');
    const status = trip.querySelector('[data-trip-status]');
    const places = JSON.parse(trip.dataset.places);
    let generation = 0;
    let mapsPromise;

    const loadRoutes = () => {
        if (!mapsPromise) {
            mapsPromise = new Promise((resolve, reject) => {
                const timeout = window.setTimeout(() => reject(new Error('Map loading timed out')), 15000);
                window.personalTripMapsReady = () => { window.clearTimeout(timeout); resolve(); };
                window.gm_authFailure = () => { window.clearTimeout(timeout); reject(new Error('Authentication failed')); };
                const script = document.createElement('script');
                const params = new URLSearchParams({ key: trip.dataset.key, v: 'weekly', loading: 'async', callback: 'personalTripMapsReady' });
                script.src = `https://maps.googleapis.com/maps/api/js?${params}`;
                script.async = true;
                script.onerror = () => { window.clearTimeout(timeout); reject(new Error('Map failed to load')); };
                document.head.append(script);
            }).then(() => google.maps.importLibrary('routes')).catch((error) => {
                mapsPromise = null;
                throw error;
            });
        }
        return mapsPromise;
    };

    generate.addEventListener('submit', async (event) => {
        event.preventDefault();
        const request = ++generation;
        const origin = String(new FormData(generate).get('origin')).trim();
        add.hidden = true;
        fields.replaceChildren();
        if (!origin || origin.length > 200) {
            status.textContent = 'Enter a starting location of 200 characters or fewer.';
            return;
        }
        status.textContent = 'Finding routes and preparing your trip…';
        try {
            const { RouteMatrix, Route } = await loadRoutes();
            const points = places.map((place) => ({ lat: place.lat, lng: place.lng }));
            let matrix;
            if (points.length === 1) {
                const response = await Route.computeRoutes({ origin, destination: points[0], travelMode: 'DRIVING', fields: ['distanceMeters'] });
                const distance = response.routes?.[0]?.distanceMeters;
                matrix = { rows: [{ items: [{ condition: Number.isFinite(distance) ? 'ROUTE_EXISTS' : 'ROUTE_NOT_FOUND', distanceMeters: distance }] }] };
            } else {
                ({ matrix } = await RouteMatrix.computeRouteMatrix({
                    origins: [origin, ...points], destinations: points, travelMode: 'DRIVING',
                    fields: ['distanceMeters', 'condition'],
                }));
            }
            if (request !== generation) return;
            const chosen = rankTrip(places, matrix, Number(trip.dataset.max));
            if (!chosen.length) {
                status.textContent = 'No suitable route was found from that location. Try another starting location.';
                return;
            }
            results.querySelectorAll('[data-trip-place]').forEach((item) => { item.hidden = true; });
            chosen.forEach((place) => {
                const item = results.querySelector(`[data-trip-place="${place.id}"]`);
                item.hidden = false;
                results.append(item);
                const input = document.createElement('input');
                input.type = 'hidden'; input.name = 'places[]'; input.value = String(place.id);
                fields.append(input);
            });
            add.hidden = false;
            const skipped = chosen.length < Math.min(places.length, Number(trip.dataset.max));
            status.textContent = `Found ${chosen.length} attraction${chosen.length === 1 ? '' : 's'}.${skipped ? ' Some remaining attractions could not be reached.' : ''} Review the suggestions and add them to your list.`;
        } catch {
            if (request === generation) status.textContent = 'Trip routes are unavailable. Check your connection, starting location, and Maps configuration, then try again.';
        }
    });
}
