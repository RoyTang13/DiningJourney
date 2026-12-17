export function rankTrip(places, matrix, maximum) {
    const remaining = places.map((place, index) => ({ ...place, index }));
    const chosen = [];
    let row = 0;
    while (remaining.length && chosen.length < maximum) {
        const reachable = remaining.filter((place) => {
            const route = matrix.rows[row]?.items[place.index];
            return route?.condition === 'ROUTE_EXISTS' && Number.isFinite(route.distanceMeters);
        });
        if (!reachable.length) break;
        const values = (key) => reachable.map((place) => key(place));
        const normalize = (value, list, reversed = false) => {
            const low = Math.min(...list); const high = Math.max(...list);
            if (high === low) return 1;
            const score = (value - low) / (high - low);
            return reversed ? 1 - score : score;
        };
        const distances = values((place) => matrix.rows[row].items[place.index].distanceMeters);
        const reviews = values((place) => place.reviews);
        const ratings = values((place) => place.rating);
        const matches = values((place) => place.matches);
        reachable.forEach((place) => {
            const distance = matrix.rows[row].items[place.index].distanceMeters;
            place.score = (normalize(distance, distances, true) + normalize(place.reviews, reviews)
                + normalize(place.rating, ratings) + normalize(place.matches, matches)) / 4;
        });
        reachable.sort((a, b) => b.score - a.score || a.id - b.id);
        const next = reachable[0];
        chosen.push(next);
        remaining.splice(remaining.findIndex((place) => place.id === next.id), 1);
        row = next.index + 1;
    }
    return chosen;
}
