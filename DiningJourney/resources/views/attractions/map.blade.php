@extends('layouts.app')

@section('title', 'Attraction Map - DiningJourney')

@section('content')
    @php
        $mappedPlaces = $places->filter(fn ($place) => $place->latitude !== null && $place->longitude !== null && abs($place->latitude) <= 90 && abs($place->longitude) <= 180);
        $mapData = $mappedPlaces->map(fn ($place) => ['id' => $place->id, 'name' => $place->name, 'lat' => $place->latitude, 'lng' => $place->longitude])->values();
    @endphp
    <main class="content-page">
        <div class="page-heading">
            <h1>Attraction Map</h1>
            <p>View your selected attractions and get directions in your visiting order.</p>
            <a class="outline-button" href="{{ route('selected-attractions.index') }}">Back to my list</a>
        </div>
        @if ($retrievalFailed)
            <p class="form-errors" role="alert">Unable to load your attraction list. Please try again.</p>
        @elseif ($places->isEmpty())
            <p class="empty-state">Your attraction list is empty. Explore attractions to add places.</p>
        @else
            <ol>
                @foreach ($places as $place)
                    <li>{{ $place->name }} @unless ($mappedPlaces->contains('id', $place->id)) (location unavailable) @endunless</li>
                @endforeach
            </ol>
            @if ($mappedPlaces->count() !== $places->count())
                <p role="status">Some attractions do not have valid coordinates. Directions for the complete list are unavailable until their locations are updated.</p>
            @endif
            @if (! config('services.google_maps.browser_key'))
                <p role="status">The map is unavailable because Google Maps is not configured.</p>
            @elseif ($mappedPlaces->isEmpty())
                <p role="status">None of your selected attractions have a valid location for the map.</p>
            @else
                <div data-attraction-map data-key="{{ config('services.google_maps.browser_key') }}" data-map-id="{{ config('services.google_maps.map_id') }}" data-places="{{ $mapData->toJson() }}" data-complete="{{ $mappedPlaces->count() === $places->count() ? '1' : '0' }}">
                    <noscript><p>Enable JavaScript to use the map and directions.</p></noscript>
                    <div class="attraction-map" data-map-canvas aria-label="Map of selected attractions"></div>
                    <p data-map-status role="status" aria-live="polite">Loading map…</p>
                    <form data-route-form>
                        <label for="route-origin">Starting location</label>
                        <input id="route-origin" name="origin" type="text" maxlength="200" placeholder="Enter an address or use your current location">
                        <button type="button" class="outline-button" data-use-location>Use current location</button>
                        <label for="route-destination">Destination</label>
                        <select id="route-destination" name="destination">
                            <option value="all">All attractions in visiting order</option>
                            @foreach ($mappedPlaces as $place)
                                <option value="{{ $place->id }}">{{ $place->name }}</option>
                            @endforeach
                        </select>
                        <label for="route-mode">Travel mode</label>
                        <select id="route-mode" name="mode">
                            <option value="DRIVING">Driving</option>
                            <option value="WALKING">Walking</option>
                            <option value="BICYCLING">Cycling</option>
                            <option value="TRANSIT">Public transit</option>
                        </select>
                        <button type="submit" class="outline-button">Show directions</button>
                    </form>
                </div>
            @endif
        @endif
    </main>
@endsection
