const container = document.querySelector('[data-attraction-map]');

if (container instanceof HTMLElement) {
    const status = container.querySelector('[data-map-status]');
    const form = container.querySelector('[data-route-form]');
    const originInput = container.querySelector('#route-origin');
    const locationButton = container.querySelector('[data-use-location]');
    const places = JSON.parse(container.dataset.places);
    let currentLocation = null;
    let map;
    let Route;
    let polylines = [];
    let requestNumber = 0;
    let locationRequest = 0;

    const say = (message) => { status.textContent = message; };
    const loadMaps = () => new Promise((resolve, reject) => {
        const callback = 'diningJourneyMapsReady';
        const timeout = window.setTimeout(() => reject(new Error('Map loading timed out')), 15000);
        window[callback] = () => { window.clearTimeout(timeout); resolve(); };
        window.gm_authFailure = () => { window.clearTimeout(timeout); say('Google Maps could not authenticate. Check the map configuration.'); reject(new Error('Map authentication failed')); };
        const script = document.createElement('script');
        const params = new URLSearchParams({ key: container.dataset.key, v: 'weekly', loading: 'async', callback });
        script.src = `https://maps.googleapis.com/maps/api/js?${params}`;
        script.async = true;
        script.onerror = () => { window.clearTimeout(timeout); reject(new Error('Map failed to load')); };
        document.head.append(script);
    });

    const ready = loadMaps().then(async () => {
        const [{ Map }, { AdvancedMarkerElement }, routes] = await Promise.all([
            google.maps.importLibrary('maps'), google.maps.importLibrary('marker'), google.maps.importLibrary('routes'),
        ]);
        Route = routes.Route;
        map = new Map(container.querySelector('[data-map-canvas]'), { center: { lat: places[0].lat, lng: places[0].lng }, zoom: 12, mapId: container.dataset.mapId });
        const bounds = new google.maps.LatLngBounds();
        places.forEach((place) => {
            const position = { lat: place.lat, lng: place.lng };
            bounds.extend(position);
            new AdvancedMarkerElement({ map, position, title: place.name });
        });
        if (places.length > 1) map.fitBounds(bounds);
        say('Choose a starting location and destination to show directions.');
        return true;
    }).catch(() => {
        say('The map could not be loaded. Check your connection and Google Maps configuration, then try again.');
        return false;
    });

    originInput.addEventListener('input', () => { currentLocation = null; locationRequest++; });
    locationButton.addEventListener('click', () => {
        const locationId = ++locationRequest;
        if (!navigator.geolocation) {
            say('Your browser does not support current location. Enter an address instead.');
            return;
        }
        say('Finding your current location…');
        navigator.geolocation.getCurrentPosition((position) => {
            if (locationId !== locationRequest) return;
            currentLocation = { lat: position.coords.latitude, lng: position.coords.longitude };
            originInput.value = 'Current location';
            say('Current location selected. Choose a destination and show directions.');
        }, () => {
            if (locationId === locationRequest) say('Could not access your location. Allow location access or enter an address.');
        }, { timeout: 10000 });
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = ++requestNumber;
        polylines.forEach((line) => line.setMap(null));
        polylines = [];
        const data = new FormData(form);
        const origin = currentLocation || String(data.get('origin')).trim();
        const destination = String(data.get('destination'));
        const travelMode = String(data.get('mode'));
        if (!origin) return say('Enter a starting location or use your current location.');
        if (typeof origin === 'string' && origin.length > 200) return say('The starting location must be 200 characters or fewer.');
        if (!['DRIVING', 'WALKING', 'BICYCLING', 'TRANSIT'].includes(travelMode)) return say('Choose a valid travel mode.');
        if (destination === 'all' && container.dataset.complete !== '1') return say('The complete route is unavailable because some attractions have no valid coordinates. Choose an individual destination.');
        const stops = destination === 'all' ? places : places.filter((place) => String(place.id) === destination);
        if (!stops.length) return say('Choose a valid destination.');
        if (stops.length > 26) return say('Directions support up to 26 attractions at once. Choose an individual destination.');
        if (travelMode === 'TRANSIT' && stops.length > 1) return say('Public transit directions support one destination at a time. Choose an individual attraction.');
        say('Finding directions…');
        if (!await ready || id !== requestNumber) return;
        try {
            const point = (place) => ({ lat: place.lat, lng: place.lng });
            const response = await Route.computeRoutes({
                origin, destination: point(stops[stops.length - 1]),
                intermediates: stops.slice(0, -1).map((place) => ({ location: point(place) })),
                travelMode, fields: ['path', 'viewport', 'distanceMeters', 'durationMillis', 'warnings'],
            });
            if (id !== requestNumber) return;
            if (!response.routes?.length) return say('No route was found. Try another starting location or travel mode.');
            polylines = response.routes[0].createPolylines();
            polylines.forEach((line) => line.setMap(map));
            if (response.routes[0].viewport) map.fitBounds(response.routes[0].viewport);
            const route = response.routes[0];
            const details = [];
            if (Number.isFinite(route.distanceMeters)) details.push(`${(route.distanceMeters / 1000).toFixed(1)} km`);
            if (Number.isFinite(route.durationMillis)) details.push(`${Math.ceil(route.durationMillis / 60000)} min`);
            const warnings = Array.isArray(route.warnings) ? route.warnings.join(' ') : '';
            say(`Directions shown on the map.${details.length ? ` ${details.join(' · ')}.` : ''}${warnings ? ` ${warnings}` : ''}`);
        } catch {
            if (id === requestNumber) {
                polylines.forEach((line) => line.setMap(null));
                polylines = [];
                say('Directions could not be loaded. Check the location and travel mode, then try again.');
            }
        }
    });
}
