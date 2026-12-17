import test from 'node:test';
import assert from 'node:assert/strict';
import { rankTrip } from '../resources/js/trip-ranking.js';

const route = (distanceMeters) => ({ condition: 'ROUTE_EXISTS', distanceMeters });

test('distance and popularity have equal influence while rating and interests also contribute', () => {
    const places = [
        { id: 1, matches: 1, rating: 4, reviews: 100 },
        { id: 2, matches: 1, rating: 4, reviews: 1000 },
        { id: 3, matches: 2, rating: 5, reviews: 100 },
    ];
    const matrix = { rows: [{ items: [route(100), route(1000), route(1000)] }] };
    // The third attraction wins because interest and rating outweigh the other two dimensions.
    assert.equal(rankTrip(places, matrix, 1)[0].id, 3);
    // With only distance and popularity differing, equal scores use the stable ID tie-break.
    assert.equal(rankTrip(places.slice(0, 2), matrix, 1)[0].id, 1);
});

test('successive legs choose reachable destinations once and respect the configured limit', () => {
    const places = [1, 2, 3].map((id) => ({ id, matches: 1, rating: 4, reviews: 100 }));
    const missing = { condition: 'ROUTE_NOT_FOUND' };
    const matrix = { rows: [
        { items: [route(5), route(10), missing] },
        { items: [route(0), missing, route(3)] },
        { items: [route(10), route(0), route(10)] },
        { items: [route(3), route(5), route(0)] },
    ] };
    assert.deepEqual(rankTrip(places, matrix, 2).map((place) => place.id), [1, 3]);
    assert.deepEqual(rankTrip(places, matrix, 6).map((place) => place.id), [1, 3, 2]);
    assert.deepEqual(rankTrip(places, { rows: [{ items: [missing, missing, missing] }] }, 6), []);
});
