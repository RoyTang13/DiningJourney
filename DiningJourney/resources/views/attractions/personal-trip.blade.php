@extends('layouts.app')

@section('title', 'Generate Personal Trip - DiningJourney')

@section('content')
    <main class="content-page journey-page personal-trip-page">
        <header class="journey-hero">
            <div class="journey-hero-copy">
                <p class="eyebrow">Your day, your way</p>
                <h1>Plan a trip</h1>
                <p>Turn your travel interests into a suggested attraction route around Kuala Lumpur.</p>
            </div>
            <nav class="journey-actions" aria-label="Trip planning actions">
                <a class="journey-secondary-link" href="{{ route('preferences.edit') }}">Update travel interests</a>
                <a class="journey-secondary-link" href="{{ route('selected-attractions.index') }}">My attraction list</a>
            </nav>
        </header>

        <ol class="trip-steps" aria-label="How to plan your trip">
            <li><span class="trip-step-number">1</span><span><strong>Choose your interests</strong><small>Personalize your suggestions.</small></span></li>
            <li><span class="trip-step-number">2</span><span><strong>Set a starting point</strong><small>Enter a place or use your current location.</small></span></li>
            <li><span class="trip-step-number">3</span><span><strong>Review your route</strong><small>Explore the map and save your stops.</small></span></li>
        </ol>

        @if ($errors->any())
            <p class="journey-alert" role="alert">{{ $errors->first() }}</p>
        @endif
        @if (empty($interests))
            <div class="journey-empty-state">
                <span class="journey-empty-icon" aria-hidden="true">✦</span>
                <h2>Choose what you love first</h2>
                <p>Save at least one travel interest to get a personal attraction route.</p>
                <a class="journey-primary-link" href="{{ route('preferences.edit') }}">Choose travel interests</a>
            </div>
        @elseif ($retrievalFailed)
            <p class="journey-alert" role="alert">Unable to load trip attractions. Please try again.</p>
        @else
            <div class="trip-budget-row">
                <form method="get" action="{{ route('personal-trip.index') }}" class="budget-picker">
                    <label class="route-field" for="trip-budget">
                        <span>Maximum attraction budget tier</span>
                        <select id="trip-budget" name="budget">
                            <option value="">Any tier</option>
                            @foreach (\App\Models\Place::budgetOptions() as $level => $label)
                                <option value="{{ $level }}" @selected((string) $budget === (string) $level)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="journey-secondary-button" type="submit">Apply budget</button>
                </form>
                <p class="budget-note">Budget tiers are illustrative, not verified admission prices. Attractions without a tier are excluded when you choose a maximum.</p>
            </div>

            @if ($places->isEmpty())
                <div class="journey-empty-state">
                    <span class="journey-empty-icon" aria-hidden="true">⌖</span>
                    <h2>No matching attractions yet</h2>
                    <p>Try changing your travel interests or budget, then generate another trip.</p>
                    <a class="journey-primary-link" href="{{ route('preferences.edit') }}">Update travel interests</a>
                </div>
            @elseif (! config('services.google_maps.browser_key'))
                <p class="journey-notice" role="status">Trip generation is unavailable because Google Maps is not configured.</p>
            @else
                @php
                    $tripData = $places->map(fn ($place) => ['id' => $place->id, 'name' => $place->name, 'lat' => $place->latitude, 'lng' => $place->longitude, 'matches' => $place->interest_matches, 'rating' => (float) $place->rating, 'reviews' => (int) $place->review_count])->values();
                @endphp
                @if ($moreCandidates)
                    <p class="journey-notice">To keep route requests manageable, the candidate pool is limited to the strongest interest and rating matches.</p>
                @endif

                <div class="trip-workspace" data-personal-trip
                    data-key="{{ config('services.google_maps.browser_key') }}"
                    data-map-id="{{ config('services.google_maps.map_id') }}"
                    data-places="{{ $tripData->toJson() }}"
                    data-max="{{ $maxAttractions }}">
                    <section class="journey-panel trip-controls" aria-labelledby="trip-controls-heading">
                        <p class="eyebrow">Build your route</p>
                        <h2 id="trip-controls-heading">Where will you start?</h2>
                        <p class="journey-panel-copy">We’ll look for reachable places that fit your interests and selected budget.</p>
                        <form data-trip-generate class="trip-origin-form">
                            <label class="route-field" for="trip-origin">
                                <span>Starting location</span>
                                <input id="trip-origin" type="text" name="origin" maxlength="200" required autocomplete="street-address" placeholder="Hotel, address, or landmark">
                            </label>
                            <button class="journey-location-button" type="button" data-trip-use-location>◎ <span>Use my current location</span></button>
                            <button class="journey-primary-link trip-generate-button" type="submit">Generate my trip</button>
                        </form>
                        <p class="trip-ranking-note">Your location is requested only when you choose it. Suggestions balance saved interests, ratings, reviews, and route distance; Google Maps optimizes the order for travel time, distance, and turns.</p>
                    </section>

                    <section class="journey-panel trip-results-panel" aria-labelledby="trip-results-heading">
                        <div class="journey-section-heading">
                            <div>
                                <p class="eyebrow">Your suggestions</p>
                                <h2 id="trip-results-heading" data-trip-heading>Your route will appear here</h2>
                            </div>
                            <span class="map-stop-count">Up to {{ $maxAttractions }} stops</span>
                        </div>
                        <p class="trip-status" data-trip-status role="status" aria-live="polite">Enter a starting point to build your route.</p>
                        <div class="trip-map-preview" data-trip-map hidden>
                            <div class="trip-map-canvas" data-trip-map-canvas aria-label="Map of suggested attractions"></div>
                        </div>
                        <div class="route-action-panel" data-trip-route-actions hidden>
                            <a class="journey-primary-link" data-trip-route-start target="_blank" rel="noopener noreferrer">Start route in Google Maps</a>
                            <button type="button" class="journey-secondary-button" data-trip-route-share>Share full route</button>
                            <p class="route-link-note" data-trip-route-link-note hidden></p>
                            <ol class="route-leg-list" data-trip-route-legs hidden></ol>
                            <p class="route-action-status" data-trip-route-status role="status" aria-live="polite"></p>
                        </div>
                        <form method="post" action="{{ route('personal-trip.add') }}" data-trip-add class="trip-results-form" hidden>
                            @csrf
                            <ol data-trip-results class="trip-stop-results">
                                @foreach ($places as $place)
                                    <li data-trip-place="{{ $place->id }}" class="trip-stop-result" hidden>
                                        <span class="trip-stop-number" data-trip-order></span>
                                        <img class="trip-stop-image" src="{{ $place->image_path }}" alt="{{ $place->name }}" loading="lazy">
                                        <div class="trip-stop-copy">
                                            <a href="{{ route('places.show', $place) }}">{{ $place->name }}</a>
                                            <span>Rating {{ $place->rating ?? 'unavailable' }} · {{ number_format($place->review_count ?? 0) }} reviews</span>
                                            <small data-trip-distance></small>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                            <div data-trip-fields></div>
                            <button class="journey-primary-link trip-save-button" type="submit">Add stops to my attraction list</button>
                            <p class="trip-edit-note">After adding, you can reorder or remove stops from My Attraction List.</p>
                        </form>
                    </section>
                </div>
            @endif
        @endif
    </main>
@endsection
