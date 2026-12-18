@extends('layouts.app')

@section('title', 'Generate Personal Trip - DiningJourney')

@section('content')
    <main class="content-page">
        <div class="page-heading">
            <h1>Generate Personal Trip</h1>
            <p>Get a suggested visiting order for attractions that match your interests, budget, ratings, reviews, and driving distance.</p>
            <ol class="trip-steps" aria-label="How to generate a personal trip">
                <li><strong>1. Choose your interests.</strong> Tell us what you would like to visit.</li>
                <li><strong>2. Enter a starting location.</strong> Use an address, hotel, or landmark.</li>
                <li><strong>3. Review the suggestion.</strong> Add the places you want to your attraction list, then view directions.</li>
            </ol>
            <a class="outline-button" href="{{ route('preferences.edit') }}">Set or update travel interests</a>
            <a class="outline-button" href="{{ route('selected-attractions.index') }}">My Attraction List</a>
        </div>
        @if ($errors->any())
            <p class="form-errors" role="alert">{{ $errors->first() }}</p>
        @endif
        @if (empty($interests))
            <p class="empty-state">Save at least one travel interest before generating a personal trip.</p>
        @elseif ($retrievalFailed)
            <p class="form-errors" role="alert">Unable to load trip attractions. Please try again.</p>
        @else
            <form method="get" action="{{ route('personal-trip.index') }}" class="filter-form">
                <label>Maximum attraction budget tier
                    <select name="budget">
                        <option value="">Any tier</option>
                        @foreach (\App\Models\Place::budgetOptions() as $level => $label)
                            <option value="{{ $level }}" @selected((string) $budget === (string) $level)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="outline-button" type="submit">Apply budget</button>
            </form>
            <p>Budget tiers and RM amounts are illustrative, not verified attraction prices. When a tier is selected, attractions without a tier are excluded.</p>
            @if ($places->isEmpty())
                <p class="empty-state">No suitable attractions with locations match your interests and budget. Change your preferences or budget and try again.</p>
            @elseif (! config('services.google_maps.browser_key'))
                <p role="status">Trip generation is unavailable because Google Maps is not configured.</p>
            @else
                @php
                    $tripData = $places->map(fn ($place) => ['id' => $place->id, 'lat' => $place->latitude, 'lng' => $place->longitude, 'matches' => $place->interest_matches, 'rating' => (float) $place->rating, 'reviews' => (int) $place->review_count])->values();
                @endphp
                @if ($moreCandidates)
                    <p>To keep route requests manageable, the candidate pool is limited to the strongest interest and rating matches.</p>
                @endif
                <p>The suggested order balances interest matches, ratings, review counts, and driving distance equally at each step. It is a suggestion, not a guaranteed shortest route.</p>
                <div data-personal-trip data-key="{{ config('services.google_maps.browser_key') }}" data-places="{{ $tripData->toJson() }}" data-max="{{ $maxAttractions }}">
                    <form data-trip-generate>
                        <label>Starting location <input type="text" name="origin" maxlength="200" required placeholder="Enter an address"></label>
                        <button class="filled-button" type="submit">Generate personal trip</button>
                    </form>
                    <p data-trip-status role="status" aria-live="polite"></p>
                    <form method="post" action="{{ route('personal-trip.add') }}" data-trip-add hidden>
                        @csrf
                        <ol data-trip-results>
                            @foreach ($places as $place)
                                <li data-trip-place="{{ $place->id }}" hidden>
                                    <a href="{{ route('places.show', $place) }}">{{ $place->name }}</a>
                                    <span> · Rating {{ $place->rating ?? 'unavailable' }} · {{ number_format($place->review_count ?? 0) }} reviews</span>
                                </li>
                            @endforeach
                        </ol>
                        <div data-trip-fields></div>
                        <button class="filled-button" type="submit">Add trip to my attraction list</button>
                    </form>
                    <noscript><p>Enable JavaScript to generate a trip.</p></noscript>
                </div>
            @endif
        @endif
    </main>
@endsection
