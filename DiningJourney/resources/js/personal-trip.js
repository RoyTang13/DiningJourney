import { rankTrip } from './trip-ranking';
import { createGoogleMapsRouteSegments, createRouteShareText } from './route-links';

const trip = document.querySelector('[data-personal-trip]');

if (trip instanceof HTMLElement) {
    const generate = trip.querySelector('[data-trip-generate]');
    const add = trip.querySelector('[data-trip-add]');
    const results = trip.querySelector('[data-trip-results]');
    const fields = trip.querySelector('[data-trip-fields]');
    const status = trip.querySelector('[data-trip-status]');
    const resultsHeading = trip.querySelector('[data-trip-heading]');
    const mapPreview = trip.querySelector('[data-trip-map]');
    const mapCanvas = trip.querySelector('[data-trip-map-canvas]');
    const originInput = trip.querySelector('#trip-origin');
    const useLocationButton = trip.querySelector('[data-trip-use-location]');
    const routeActions = trip.querySelector('[data-trip-route-actions]');
    const startRouteLink = trip.querySelector('[data-trip-route-start]');
    const shareRouteButton = trip.querySelector('[data-trip-route-share]');
    const routeLinkNote = trip.querySelector('[data-trip-route-link-note]');
    const routeLegs = trip.querySelector('[data-trip-route-legs]');
    const routeActionStatus = trip.querySelector('[data-trip-route-status]');
    const generateButton = generate.querySelector('button[type="submit"]');
    const places = JSON.parse(trip.dataset.places);
    let generation = 0;
    let locationRequest = 0;
    let currentLocation = null;
    let mapsPromise;
    let mapLibrariesPromise;
    let map;
    let mapPolylines = [];
    let markers = [];
    let routeSegments = [];
    let routeStops = [];
    let previousTripIds = new Set();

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

    const loadMapLibraries = () => {
        if (!mapLibrariesPromise) {
            mapLibrariesPromise = Promise.all([
                google.maps.importLibrary('maps'),
                google.maps.importLibrary('marker'),
            ]).catch((error) => {
                mapLibrariesPromise = null;
                throw error;
            });
        }
        return mapLibrariesPromise;
    };

    const clearRouteActions = () => {
        routeSegments = [];
        routeActions.hidden = true;
        routeLegs.replaceChildren();
        routeActionStatus.textContent = '';
        routeLinkNote.hidden = true;
    };

    const showRouteActions = (origin, stops) => {
        routeSegments = createGoogleMapsRouteSegments(origin, stops, 'DRIVING');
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
            link.textContent = `Continue leg ${segment.number}: ${segment.startName} to ${segment.endName}`;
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

    const renderTripResults = (chosen, matrix) => {
        results.querySelectorAll('[data-trip-place]').forEach((item) => { item.hidden = true; });
        fields.replaceChildren();
        chosen.forEach((place, index) => {
            const item = results.querySelector(`[data-trip-place="${place.id}"]`);
            item.hidden = false;
            results.append(item);
            item.querySelector('[data-trip-order]').textContent = String(index + 1);
            const row = index === 0 ? 0 : chosen[index - 1].index + 1;
            const route = matrix.rows?.[row]?.items[place.index];
            item.querySelector('[data-trip-distance]').textContent = Number.isFinite(route?.distanceMeters)
                ? `${(route.distanceMeters / 1000).toFixed(1)} km from previous stop`
                : '';
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'places[]';
            input.value = String(place.id);
            fields.append(input);
        });
    };

    const showTripMap = async (chosen, origin, route) => {
        const [maps, marker] = await loadMapLibraries();
        mapPreview.hidden = false;
        if (!map) {
            map = new maps.Map(mapCanvas, {
                center: { lat: chosen[0].lat, lng: chosen[0].lng },
                zoom: 12,
                mapId: trip.dataset.mapId,
            });
        }

        markers.forEach((currentMarker) => { currentMarker.map = null; });
        markers = [];
        mapPolylines.forEach((line) => line.setMap(null));
        mapPolylines = [];
        const bounds = new google.maps.LatLngBounds();
        if (typeof origin === 'object') {
            bounds.extend(origin);
            const currentMarkerContent = document.createElement('span');
            currentMarkerContent.className = 'map-current-location-marker';
            currentMarkerContent.textContent = 'You';
            markers.push(new marker.AdvancedMarkerElement({
                map,
                position: origin,
                title: 'Your current location',
                content: currentMarkerContent,
            }));
        }
        chosen.forEach((place, index) => {
            const position = { lat: place.lat, lng: place.lng };
            const pin = document.createElement('span');
            const pinNumber = document.createElement('span');
            pin.className = 'trip-map-marker';
            pinNumber.textContent = String(index + 1);
            pin.append(pinNumber);
            bounds.extend(position);
            markers.push(new marker.AdvancedMarkerElement({
                map,
                position,
                title: `Stop ${index + 1}: ${place.name}`,
                content: pin,
            }));
        });

        if (route) {
            mapPolylines = route.createPolylines();
            mapPolylines.forEach((line) => line.setMap(map));
        }
        if (route?.viewport) {
            map.fitBounds(route.viewport);
        } else if (chosen.length > 1 || typeof origin === 'object') {
            map.fitBounds(bounds);
        } else {
            map.setCenter(bounds.getCenter());
            map.setZoom(13);
        }
    };

    const optimizeRoute = async (chosen, origin, Route) => {
        if (chosen.length < 2) {
            return { stops: chosen, route: null };
        }

        const optimizeOrder = chosen.length > 2;
        const response = await Route.computeRoutes({
            origin,
            destination: { lat: chosen[chosen.length - 1].lat, lng: chosen[chosen.length - 1].lng },
            intermediates: chosen.slice(0, -1).map((place) => ({ location: { lat: place.lat, lng: place.lng } })),
            travelMode: 'DRIVING',
            ...(optimizeOrder ? { optimizeWaypointOrder: true } : {}),
            fields: [
                'path', 'viewport', 'distanceMeters', 'durationMillis',
                ...(optimizeOrder ? ['optimizedIntermediateWaypointIndices'] : []),
            ],
        });
        const route = response.routes?.[0] ?? null;
        if (!route || !optimizeOrder || !Array.isArray(route.optimizedIntermediateWaypointIndices)) {
            return { stops: chosen, route };
        }

        const order = route.optimizedIntermediateWaypointIndices;
        const validOrder = order.length === chosen.length - 1
            && order.every((index) => Number.isInteger(index) && index >= 0 && index < chosen.length - 1)
            && new Set(order).size === order.length;

        return {
            stops: validOrder ? order.map((index) => chosen[index]).concat(chosen[chosen.length - 1]) : chosen,
            route,
        };
    };

    originInput.addEventListener('input', () => {
        currentLocation = null;
        locationRequest++;
        generation++;
        useLocationButton.disabled = false;
        generateButton.disabled = false;
        add.hidden = true;
        mapPreview.hidden = true;
        clearRouteActions();
        resultsHeading.textContent = 'Your route will appear here';
        status.textContent = 'Generate a new trip to use this starting point.';
    });

    useLocationButton.addEventListener('click', () => {
        const request = ++locationRequest;
        if (!navigator.geolocation) {
            status.textContent = 'Your browser does not support current location. Enter an address instead.';
            return;
        }

        useLocationButton.disabled = true;
        status.textContent = 'Finding your current location...';
        navigator.geolocation.getCurrentPosition((position) => {
            if (request !== locationRequest) {
                return;
            }
            const { latitude, longitude } = position.coords;
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)
                || Math.abs(latitude) > 90 || Math.abs(longitude) > 180) {
                useLocationButton.disabled = false;
                status.textContent = 'Your browser returned an invalid location. Enter an address instead.';
                return;
            }

            currentLocation = { lat: latitude, lng: longitude };
            originInput.value = 'Current location';
            useLocationButton.disabled = false;
            generate.requestSubmit(generateButton);
        }, () => {
            if (request === locationRequest) {
                useLocationButton.disabled = false;
                status.textContent = 'Could not access your location. Allow location access or enter an address.';
            }
        }, { timeout: 10000, maximumAge: 60000 });
    });

    generate.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (generateButton.disabled) {
            return;
        }

        const request = ++generation;
        const origin = currentLocation || originInput.value.trim();
        generateButton.disabled = true;
        add.hidden = true;
        mapPreview.hidden = true;
        clearRouteActions();
        resultsHeading.textContent = 'Building your route...';
        fields.replaceChildren();
        if (!origin || (typeof origin === 'string' && origin.length > 200)) {
            status.textContent = 'Enter a starting location of 200 characters or fewer.';
            resultsHeading.textContent = 'Your route will appear here';
            generateButton.disabled = false;
            return;
        }
        status.textContent = 'Finding attractions and optimizing your trip...';

        try {
            const { RouteMatrix, Route } = await loadRoutes();
            const alternatives = previousTripIds.size ? places.filter((place) => !previousTripIds.has(place.id)) : [];
            let routeCandidates = alternatives.length ? alternatives : places;
            const fetchMatrix = async (candidates) => {
                const points = candidates.map((place) => ({ lat: place.lat, lng: place.lng }));
                if (points.length === 1) {
                    const response = await Route.computeRoutes({ origin, destination: points[0], travelMode: 'DRIVING', fields: ['distanceMeters'] });
                    const distance = response.routes?.[0]?.distanceMeters;

                    return { rows: [{ items: [{ condition: Number.isFinite(distance) ? 'ROUTE_EXISTS' : 'ROUTE_NOT_FOUND', distanceMeters: distance }] }] };
                }

                const response = await RouteMatrix.computeRouteMatrix({
                    origins: [origin, ...points], destinations: points, travelMode: 'DRIVING',
                    fields: ['distanceMeters', 'condition'],
                });

                return response.matrix;
            };
            let matrix = await fetchMatrix(routeCandidates);
            if (request !== generation) {
                return;
            }

            let rankedStops = rankTrip(routeCandidates, matrix, Number(trip.dataset.max));
            let regenerationNotice = previousTripIds.size && !alternatives.length
                ? ' No more matching alternatives were available, so the available attractions were ranked again.'
                : '';
            if (!rankedStops.length && routeCandidates !== places) {
                routeCandidates = places;
                matrix = await fetchMatrix(places);
                rankedStops = rankTrip(places, matrix, Number(trip.dataset.max));
                if (rankedStops.length) {
                    regenerationNotice = ' No different reachable attractions were available, so your previous suggestions were included.';
                }
            }
            if (!rankedStops.length) {
                resultsHeading.textContent = 'No suitable route found';
                status.textContent = 'No suitable route was found from that location. Try another starting location.';
                return;
            }

            let optimized = { stops: rankedStops, route: null };
            let routeNotice = regenerationNotice;
            try {
                optimized = await optimizeRoute(rankedStops, origin, Route);
            } catch {
                routeNotice = ' The route line is unavailable, but the suggested stops are ready.';
            }
            if (request !== generation) {
                return;
            }

            routeStops = optimized.stops;
            previousTripIds = new Set(routeStops.map((place) => place.id));
            renderTripResults(routeStops, matrix);
            try {
                await showTripMap(routeStops, origin, optimized.route);
            } catch (error) {
                console.error('The trip was generated, but its map preview could not be displayed.', error);
                mapPreview.hidden = true;
                routeNotice += ' The map preview could not be displayed.';
            }
            if (request !== generation) {
                return;
            }

            showRouteActions(origin, routeStops);
            add.hidden = false;
            resultsHeading.textContent = 'Your suggested route';
            generateButton.textContent = 'Regenerate with new suggestions';
            const skipped = routeStops.length < Math.min(routeCandidates.length, Number(trip.dataset.max));
            status.textContent = `Found ${routeStops.length} attraction${routeStops.length === 1 ? '' : 's'}.${skipped ? ' Some remaining attractions could not be reached.' : ''}${routeNotice} Review the route and add these stops to your list.`;
        } catch {
            if (request === generation) {
                resultsHeading.textContent = 'Route unavailable';
                status.textContent = 'Trip routes are unavailable. Check your connection, starting location, and Maps configuration, then try again.';
            }
        } finally {
            if (request === generation) {
                generateButton.disabled = false;
            }
        }
    });

    shareRouteButton.addEventListener('click', async () => {
        const text = createRouteShareText(routeStops, routeSegments);
        try {
            if (navigator.share) {
                await navigator.share({ title: 'My personal trip route', text });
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
