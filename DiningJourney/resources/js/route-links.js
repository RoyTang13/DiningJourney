const MAX_STOPS_PER_MOBILE_DIRECTIONS_URL = 4;

const formatLocation = (location) => {
    if (typeof location === 'string') {
        return location.trim();
    }

    return `${location.lat},${location.lng}`;
};

export function createGoogleMapsRouteSegments(origin, stops, travelMode) {
    if (!origin || !stops.length || typeof travelMode !== 'string') {
        return [];
    }

    const segments = [];
    let segmentOrigin = formatLocation(origin);
    let segmentOriginName = typeof origin === 'string' ? origin.trim() : 'Your starting location';
    if (!segmentOrigin) {
        return [];
    }

    for (let offset = 0; offset < stops.length; offset += MAX_STOPS_PER_MOBILE_DIRECTIONS_URL) {
        const segmentStops = stops.slice(offset, offset + MAX_STOPS_PER_MOBILE_DIRECTIONS_URL);
        const destination = segmentStops[segmentStops.length - 1];
        const parameters = new URLSearchParams({
            api: '1',
            origin: segmentOrigin,
            destination: formatLocation(destination),
            travelmode: travelMode.toLowerCase(),
            dir_action: 'navigate',
        });

        if (segmentStops.length > 1) {
            parameters.set('waypoints', segmentStops.slice(0, -1).map(formatLocation).join('|'));
        }

        segments.push({
            number: segments.length + 1,
            url: `https://www.google.com/maps/dir/?${parameters.toString()}`,
            startName: segmentOriginName,
            endName: destination.name,
            stopNames: segmentStops.map((stop) => stop.name),
        });
        segmentOrigin = formatLocation(destination);
        segmentOriginName = destination.name;
    }

    return segments;
}

export function createRouteShareText(stops, segments) {
    const itinerary = stops.map((stop, index) => `${index + 1}. ${stop.name}`).join('\n');
    const directions = segments.map((segment) => `Leg ${segment.number}: ${segment.url}`).join('\n');

    return `My DiningJourney attraction route:\n${itinerary}\n\nGoogle Maps directions:\n${directions}`;
}
