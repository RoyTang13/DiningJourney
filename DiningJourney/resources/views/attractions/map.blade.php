@extends('layouts.app')

@section('title', 'Attraction Map - DiningJourney')

@section('content')
    @php
        $mappedPlaces = $places->filter(fn ($place) => $place->hasValidCoordinates());
        $mapData = $mappedPlaces->map(fn ($place) => ['id' => $place->id, 'name' => $place->name, 'lat' => $place->latitude, 'lng' => $place->longitude, 'image' => $place->image_path])->values();
    @endphp
    <main class="content-page journey-page attraction-map-page">
        <header class="journey-hero">
            <div class="journey-hero-copy">
                <p class="eyebrow">Your Kuala Lumpur itinerary</p>
                <h1>Attraction Map</h1>
                <p>See your stops in visiting order, choose how you want to travel, and get directions from a starting point.</p>
            </div>
            <nav class="journey-actions" aria-label="Map actions">
                <a class="journey-secondary-link" href="{{ route('selected-attractions.index') }}">Back to my list</a>
                <a class="journey-primary-link" href="{{ route('personal-trip.index') }}">Plan a trip</a>
            </nav>
        </header>

        @if ($retrievalFailed)
            <p class="journey-alert" role="alert">Unable to load your attraction list. Please try again.</p>
        @elseif ($places->isEmpty())
            <div class="journey-empty-state">
                <span class="journey-empty-icon" aria-hidden="true">⌖</span>
                <h2>No stops to map yet</h2>
                <p>Your attraction list is empty. Add a few attractions to your list and your map will be ready here.</p>
                <a class="journey-primary-link" href="{{ route('places.attractions') }}">Explore attractions</a>
            </div>
        @else
            @if ($mappedPlaces->count() !== $places->count())
                <p class="journey-notice" role="status">Some attractions have no valid coordinates. Directions for the complete list are unavailable until their locations are updated.</p>
            @endif
            @if (! config('services.google_maps.browser_key'))
                <p class="journey-notice" role="status">The map is unavailable because Google Maps is not configured.</p>
            @elseif ($mappedPlaces->isEmpty())
                <p class="journey-notice" role="status">None of your selected attractions have a valid location for the map.</p>
            @else
                <div class="map-workspace" data-attraction-map
                    data-key="{{ config('services.google_maps.browser_key') }}"
                    data-map-id="{{ config('services.google_maps.map_id') }}"
                    data-places="{{ $mapData->toJson() }}"
                    data-complete="{{ $mappedPlaces->count() === $places->count() ? '1' : '0' }}">
                    <section class="map-panel" aria-label="Selected attraction map">
                        <div class="map-panel-heading">
                            <div>
                                <p class="eyebrow">Your stops</p>
                                <h2>Explore the route area</h2>
                            </div>
                            <span class="map-stop-count">{{ $mappedPlaces->count() }} mapped</span>
                        </div>
                        <div class="map-canvas-frame">
                            <div class="attraction-map" data-map-canvas aria-label="Map of selected attractions"></div>
                        </div>
                        <p class="map-status" data-map-status role="status" aria-live="polite">Loading your map…</p>
                        <noscript><p class="journey-notice">Enable JavaScript to use the map and directions.</p></noscript>
                    </section>

                    <aside class="map-sidebar">
                        <section class="journey-panel route-panel" aria-labelledby="route-planner-heading">
                            <p class="eyebrow">Get there</p>
                            <h2 id="route-planner-heading">Plan your route</h2>
                            <p class="journey-panel-copy">Choose where you are starting and how you want to travel.</p>
                            <form data-route-form class="route-planner">
                                <label class="route-field" for="route-origin">
                                    <span>Starting location</span>
                                    <input id="route-origin" name="origin" type="text" maxlength="200" autocomplete="street-address" placeholder="Hotel, address, or landmark">
                                </label>
                                <button type="button" class="journey-location-button" data-use-location>◎ <span>Use my current location</span></button>
                                <label class="route-field" for="route-destination">
                                    <span>Destination</span>
                                    <select id="route-destination" name="destination">
                                        <option value="all">All attractions in visiting order</option>
                                        @foreach ($mappedPlaces as $place)
                                            <option value="{{ $place->id }}">{{ $place->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="route-field" for="route-mode">
                                    <span>Travel mode</span>
                                    <select id="route-mode" name="mode">
                                        <option value="DRIVING">Driving</option>
                                        <option value="WALKING" selected>Walking</option>
                                        <option value="BICYCLING">Cycling</option>
                                        <option value="TRANSIT">Public transit</option>
                                    </select>
                                </label>
                                <button type="submit" class="journey-primary-link route-submit">Show directions</button>
                            </form>
                            <div class="route-action-panel" data-route-actions hidden>
                                <a class="journey-primary-link" data-route-start target="_blank" rel="noopener noreferrer">Start route in Google Maps</a>
                                <button type="button" class="journey-secondary-button" data-route-share>Share full route</button>
                                <p class="route-link-note" data-route-link-note hidden></p>
                                <ol class="route-leg-list" data-route-legs hidden></ol>
                                <p class="route-action-status" data-route-action-status role="status" aria-live="polite"></p>
                            </div>
                        </section>

                        <section class="journey-panel map-itinerary" aria-labelledby="map-itinerary-heading">
                            <div class="journey-section-heading">
                                <div>
                                    <p class="eyebrow">In order</p>
                                    <h2 id="map-itinerary-heading">Your itinerary</h2>
                                </div>
                                <a class="journey-text-link" href="{{ route('selected-attractions.order.edit') }}">Edit</a>
                            </div>
                            <ol class="map-stop-list" data-map-itinerary>
                                @foreach ($places as $index => $place)
                                    <li class="map-stop" data-route-stop="{{ $place->id }}">
                                        <span class="map-stop-number" data-stop-number>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                        <img class="map-stop-image" src="{{ $place->image_path }}" alt="{{ $place->name }}" loading="lazy">
                                        <span class="map-stop-name">{{ $place->name }}</span>
                                        @unless ($mappedPlaces->contains('id', $place->id))
                                            <span class="map-stop-unavailable">location unavailable</span>
                                        @endunless
                                    </li>
                                @endforeach
                            </ol>
                        </section>
                    </aside>
                </div>
            @endif
        @endif
    </main>
@endsection
