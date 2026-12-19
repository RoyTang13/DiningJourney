import { createGoogleMapsRouteSegments, createRouteShareText } from './route-links';

const container = document.querySelector('[data-attraction-map]');

if (container instanceof HTMLElement) {
    const status = container.querySelector('[data-map-status]');
    const form = container.querySelector('[data-route-form]');
    const originInput = container.querySelector('#route-origin');
    const destinationInput = container.querySelector('#route-destination');
    const modeInput = container.querySelector('#route-mode');
    const locationButton = container.querySelector('[data-use-location]');
    const routeActions = container.querySelector('[data-route-actions]');
    const startRouteLink = container.querySelector('[data-route-start]');
    const shareRouteButton = container.querySelector('[data-route-share]');
    const routeLinkNote = container.querySelector('[data-route-link-note]');
    const routeLegs = container.querySelector('[data-route-legs]');
    const routeActionStatus = container.querySelector('[data-route-action-status]');
    const itinerary = container.querySelector('[data-map-itinerary]');
    const places = JSON.parse(container.dataset.places);
    let routeStops = [...places];
    let currentLocation = null;
    let currentLocationMarker = null;
    let activeRouteStops = [...places];
    let map;
    let Route;
    let AdvancedMarkerElement;
    let stopMarkers = [];
    let polylines = [];
    let routeSegments = [];
    let requestNumber = 0;
    let locationRequest = 0;

    const say = (message) => { status.textContent = message; };
    const clearDirections = () => {
        polylines.forEach((line) => line.setMap(null));
        polylines = [];
        routeSegments = [];
        routeActions.hidden = true;
        routeLegs.replaceChildren();
        routeActionStatus.textContent = '';
        routeLinkNote.hidden = true;
    };
    const createStopMarkerContent = (index) => {
        const marker = document.createElement('span');
        const number = document.createElement('span');
        marker.className = 'map-route-marker';
        number.textContent = String(index + 1);
        marker.append(number);

        return marker;
    };
    const renderStopMarkers = () => {
        stopMarkers.forEach((marker) => { marker.map = null; });
        stopMarkers = routeStops.map((place, index) => new AdvancedMarkerElement({
            map,
            position: { lat: place.lat, lng: place.lng },
            title: `Stop ${index + 1}: ${place.name}`,
            content: createStopMarkerContent(index),
        }));
    };
    const showCurrentLocationMarker = () => {
        if (currentLocationMarker) {
            currentLocationMarker.map = null;
        }

        const markerContent = document.createElement('span');
        markerContent.className = 'map-current-location-marker';
        markerContent.textContent = 'You';
        currentLocationMarker = new AdvancedMarkerElement({
            map,
            position: currentLocation,
            title: 'Your current location',
            content: markerContent,
        });
    };
    const updateItineraryOrder = (stops) => {
        const items = new Map(Array.from(itinerary.querySelectorAll('[data-route-stop]'))
            .map((item) => [String(item.dataset.routeStop), item]));

        stops.forEach((place, index) => {
            const item = items.get(String(place.id));
            if (!item) {
                return;
            }

            item.querySelector('[data-stop-number]').textContent = String(index + 1).padStart(2, '0');
            itinerary.append(item);
        });
    };
    const showRouteActions = (origin, stops, travelMode) => {
        routeSegments = createGoogleMapsRouteSegments(origin, stops, travelMode);
        if (!routeSegments.length) {
            return;
        }

        startRouteLink.href = routeSegments[0].url;
        routeLegs.replaceChildren();
        routeSegments.slice(1).forEach((segment) => {
            const item = document.createElement('li');
            const link = document.createElement('a');
            link.href = segment.url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = `Start leg ${segment.number}: ${segment.startName} to ${segment.endName}`;
            item.append(link);
            routeLegs.append(item);
        });
        routeLegs.hidden = routeSegments.length < 2;
        routeLinkNote.hidden = routeSegments.length < 2;
        routeLinkNote.textContent = routeSegments.length > 1
            ? 'Google Maps limits stops per mobile directions link, so longer routes continue in separate legs.'
            : '';
        routeActionStatus.textContent = '';
        routeActions.hidden = false;
    };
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
        const [maps, markers, routes] = await Promise.all([
            google.maps.importLibrary('maps'), google.maps.importLibrary('marker'), google.maps.importLibrary('routes'),
        ]);
        Route = routes.Route;
        AdvancedMarkerElement = markers.AdvancedMarkerElement;
        map = new maps.Map(container.querySelector('[data-map-canvas]'), {
            center: { lat: places[0].lat, lng: places[0].lng },
            zoom: 12,
            mapId: container.dataset.mapId,
        });
        const bounds = new google.maps.LatLngBounds();
        routeStops.forEach((place) => bounds.extend({ lat: place.lat, lng: place.lng }));
        renderStopMarkers();
        if (places.length > 1) {
            map.fitBounds(bounds);
        }
        say('Choose a starting location. Your route will be optimized and shown on the map.');
        return true;
    }).catch(() => {
        say('The map could not be loaded. Check your connection and Google Maps configuration, then try again.');
        return false;
    });

    const showDirections = async () => {
        const request = ++requestNumber;
        clearDirections();
        const origin = currentLocation || originInput.value.trim();
        const destination = destinationInput.value;
        const travelMode = modeInput.value;
        const optimizeOrder = destination === 'all' && places.length > 2 && travelMode !== 'TRANSIT';

        if (!origin) {
            return say('Enter a starting location or use your current location.');
        }
        if (typeof origin === 'string' && origin.length > 200) {
            return say('The starting location must be 200 characters or fewer.');
        }
        if (!['DRIVING', 'WALKING', 'BICYCLING', 'TRANSIT'].includes(travelMode)) {
            return say('Choose a valid travel mode.');
        }
        if (destination === 'all' && container.dataset.complete !== '1') {
            return say('The complete route is unavailable because some attractions have no valid coordinates. Choose an individual destination.');
        }
        const stops = destination === 'all' ? places : places.filter((place) => String(place.id) === destination);
        if (!stops.length) {
            return say('Choose a valid destination.');
        }
        if (stops.length > 26) {
            return say('Directions support up to 26 attractions at once. Choose an individual destination.');
        }
        if (travelMode === 'TRANSIT' && stops.length > 1) {
            return say('Public transit directions support one destination at a time. Choose an individual attraction.');
        }

        say('Finding the best route...');
        if (!await ready) {
            return say('The map is unavailable. Check your connection and Google Maps configuration, then try again.');
        }
        if (request !== requestNumber) {
            return;
        }

        try {
            const point = (place) => ({ lat: place.lat, lng: place.lng });
            const response = await Route.computeRoutes({
                origin,
                destination: point(stops[stops.length - 1]),
                intermediates: stops.slice(0, -1).map((place) => ({ location: point(place) })),
                travelMode,
                ...(optimizeOrder ? { optimizeWaypointOrder: true } : {}),
                fields: [
                    'path', 'viewport', 'distanceMeters', 'durationMillis', 'warnings',
                    ...(optimizeOrder ? ['optimizedIntermediateWaypointIndices'] : []),
                ],
            });
            if (request !== requestNumber) {
                return;
            }
            if (!response.routes?.length) {
                return say('No route was found. Try another starting location or travel mode.');
            }

            const route = response.routes[0];
            let directionsStops = [...stops];
            const optimizedIndices = route.optimizedIntermediateWaypointIndices;
            const validOptimizedOrder = Array.isArray(optimizedIndices)
                && optimizedIndices.length === stops.length - 1
                && optimizedIndices.every((index) => Number.isInteger(index) && index >= 0 && index < stops.length - 1)
                && new Set(optimizedIndices).size === optimizedIndices.length;
            if (destination === 'all') {
                routeStops = optimizeOrder && validOptimizedOrder
                    ? optimizedIndices.map((index) => stops[index]).concat(stops[stops.length - 1])
                    : [...stops];
                directionsStops = routeStops;
                updateItineraryOrder(routeStops);
                renderStopMarkers();
            }
            activeRouteStops = directionsStops;
            polylines = route.createPolylines();
            polylines.forEach((line) => line.setMap(map));
            if (route.viewport) {
                map.fitBounds(route.viewport);
            }
            showRouteActions(origin, directionsStops, travelMode);

            const details = [];
            if (Number.isFinite(route.distanceMeters)) {
                details.push(`${(route.distanceMeters / 1000).toFixed(1)} km`);
            }
            if (Number.isFinite(route.durationMillis)) {
                details.push(`${Math.ceil(route.durationMillis / 60000)} min`);
            }
            const warnings = Array.isArray(route.warnings) ? route.warnings.join(' ') : '';
            say(`Optimized directions shown on the map.${details.length ? ` ${details.join(' · ')}.` : ''}${warnings ? ` ${warnings}` : ''}`);
        } catch {
            if (request === requestNumber) {
                clearDirections();
                say('Directions could not be loaded. Check the location and travel mode, then try again.');
            }
        }
    };

    originInput.addEventListener('input', () => {
        locationButton.disabled = false;
        currentLocation = null;
        locationRequest++;
        if (currentLocationMarker) {
            currentLocationMarker.map = null;
            currentLocationMarker = null;
        }
        requestNumber++;
        clearDirections();
    });

    locationButton.addEventListener('click', () => {
        const locationId = ++locationRequest;
        if (!navigator.geolocation) {
            say('Your browser does not support current location. Enter an address instead.');
            return;
        }

        locationButton.disabled = true;
        say('Finding your current location...');
        navigator.geolocation.getCurrentPosition(async (position) => {
            if (locationId !== locationRequest) {
                return;
            }
            const { latitude, longitude } = position.coords;
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)
                || Math.abs(latitude) > 90 || Math.abs(longitude) > 180) {
                locationButton.disabled = false;
                say('Your browser returned an invalid location. Enter an address instead.');
                return;
            }

            currentLocation = { lat: latitude, lng: longitude };
            originInput.value = 'Current location';
            if (await ready && locationId === locationRequest) {
                showCurrentLocationMarker();
            }
            locationButton.disabled = false;
            if (locationId === locationRequest) {
                say('Current location found. Showing your route...');
                form.requestSubmit();
            }
        }, () => {
            if (locationId === locationRequest) {
                locationButton.disabled = false;
                say('Could not access your location. Allow location access or enter an address.');
            }
        }, { timeout: 10000, maximumAge: 60000 });
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        showDirections();
    });

    shareRouteButton.addEventListener('click', async () => {
        const text = createRouteShareText(activeRouteStops, routeSegments);
        try {
            if (navigator.share) {
                await navigator.share({ title: 'My attraction route', text });
            } else if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(text);
                routeActionStatus.textContent = 'Route details copied. You can paste and share them.';
            } else {
                throw new Error('Route sharing is unavailable in this browser.');
            }
        } catch (error) {
            if (error instanceof DOMException && error.name === 'AbortError') {
                return;
            }
            routeActionStatus.textContent = 'Unable to share the route from this browser. You can still open each Google Maps leg.';
        }
    });
}
