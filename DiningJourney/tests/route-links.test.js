import test from 'node:test';
import assert from 'node:assert/strict';
import { createGoogleMapsRouteSegments, createRouteShareText } from '../resources/js/route-links.js';

const stops = (count) => Array.from({ length: count }, (_, index) => ({
    name: `Attraction ${index + 1}`,
    lat: 3 + index / 100,
    lng: 101 + index / 100,
}));

test('Google Maps links encode a mobile-safe route segment and its selected travel mode', () => {
    const segments = createGoogleMapsRouteSegments({ lat: 3.1, lng: 101.6 }, stops(4), 'WALKING');
    const url = new URL(segments[0].url);

    assert.equal(segments.length, 1);
    assert.equal(url.searchParams.get('origin'), '3.1,101.6');
    assert.equal(url.searchParams.get('destination'), '3.03,101.03');
    assert.equal(url.searchParams.get('waypoints'), '3,101|3.01,101.01|3.02,101.02');
    assert.equal(url.searchParams.get('travelmode'), 'walking');
    assert.equal(url.searchParams.get('dir_action'), 'navigate');
});

test('long attraction routes continue from one Google Maps segment to the next', () => {
    const segments = createGoogleMapsRouteSegments('Hotel KL', stops(6), 'DRIVING');
    const secondLeg = new URL(segments[1].url);

    assert.equal(segments.length, 2);
    assert.equal(segments[1].startName, 'Attraction 4');
    assert.equal(secondLeg.searchParams.get('origin'), '3.03,101.03');
    assert.equal(secondLeg.searchParams.get('destination'), '3.05,101.05');
    assert.equal(secondLeg.searchParams.get('waypoints'), '3.04,101.04');
    assert.ok(segments.every((segment) => segment.url.length <= 2048));
});

test('route sharing includes the complete ordered stop list and every map leg', () => {
    const itinerary = stops(5);
    const segments = createGoogleMapsRouteSegments('Hotel KL', itinerary, 'BICYCLING');
    const shareText = createRouteShareText(itinerary, segments);

    assert.match(shareText, /1\. Attraction 1/);
    assert.match(shareText, /5\. Attraction 5/);
    assert.match(shareText, /Leg 1: https:\/\/www\.google\.com\/maps\/dir\//);
    assert.match(shareText, /Leg 2: https:\/\/www\.google\.com\/maps\/dir\//);
});

test('route links are not generated without both an origin and selected stops', () => {
    assert.deepEqual(createGoogleMapsRouteSegments('', stops(1), 'DRIVING'), []);
    assert.deepEqual(createGoogleMapsRouteSegments('   ', stops(1), 'DRIVING'), []);
    assert.deepEqual(createGoogleMapsRouteSegments('Hotel KL', [], 'DRIVING'), []);
});
