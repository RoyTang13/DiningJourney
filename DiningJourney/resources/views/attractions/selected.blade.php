@extends('layouts.app')

@section('title', 'My Attraction List - DiningJourney')

@section('content')
    <main class="content-page journey-page selected-attractions-page">
        <header class="journey-hero">
            <div class="journey-hero-copy">
                <p class="eyebrow">Your Kuala Lumpur itinerary</p>
                <h1>My Attraction List</h1>
                <p>Keep your must-see places together, arrange your stops, then open the map when you are ready to go.</p>
                @unless ($retrievalFailed)
                    <p class="journey-count"><strong>{{ $places->total() }}</strong> {{ $places->total() === 1 ? 'attraction' : 'attractions' }} saved</p>
                @endunless
            </div>
            <nav class="journey-actions" aria-label="Attraction list actions">
                <a class="journey-secondary-link" href="{{ route('places.attractions') }}">Browse attractions</a>
                <a class="journey-primary-link" href="{{ route('personal-trip.index') }}">Plan a trip</a>
                @if (! $retrievalFailed && $places->total() > 0)
                    <a class="journey-secondary-link" href="{{ route('selected-attractions.map') }}">Open map</a>
                @endif
                @if (! $retrievalFailed && $places->total() > 1)
                    <a class="journey-secondary-link" href="{{ route('selected-attractions.order.edit') }}">Reorder stops</a>
                @endif
            </nav>
        </header>

        @if ($retrievalFailed)
            <p class="journey-alert" role="alert">Unable to load your attraction list. Please try again.</p>
        @else
            <section class="journey-panel" aria-labelledby="selected-attractions-heading">
                <div class="journey-section-heading">
                    <div>
                        <p class="eyebrow">Your saved stops</p>
                        <h2 id="selected-attractions-heading">Ready when you are</h2>
                    </div>
                    @if ($places->total() > 1)
                        <a class="journey-text-link" href="{{ route('selected-attractions.order.edit') }}">Edit visiting order</a>
                    @endif
                </div>

                <div class="selected-attraction-grid">
                    @forelse ($places as $index => $place)
                        <div class="selected-attraction-entry">
                            <span class="selected-attraction-number" aria-label="Stop {{ $places->firstItem() + $index }}">
                                {{ str_pad((string) ($places->firstItem() + $index), 2, '0', STR_PAD_LEFT) }}
                            </span>
                            @include('components.place-card', ['place' => $place])
                            <form action="{{ route('selected-attractions.destroy', $place) }}" method="post" class="selected-attraction-remove">
                                @csrf
                                @method('DELETE')
                                <button class="journey-remove-button" type="submit">Remove from list</button>
                            </form>
                        </div>
                    @empty
                        <div class="journey-empty-state">
                            <span class="journey-empty-icon" aria-hidden="true">⌖</span>
                            <h2>Your itinerary is waiting</h2>
                            <p>Your attraction list is empty. Add attractions from the discovery page or let the trip planner suggest a route.</p>
                            <a class="journey-primary-link" href="{{ route('places.attractions') }}">Explore attractions</a>
                        </div>
                    @endforelse
                </div>

                @if ($places->hasPages())
                    <div class="pagination">{{ $places->links() }}</div>
                @endif

                @if ($places->total() > 0)
                    <section class="selected-route-cta" data-start-route-cta aria-labelledby="selected-route-heading">
                        <div>
                            <p class="eyebrow">Ready to explore?</p>
                            <h2 id="selected-route-heading">Your next stop is a tap away</h2>
                            <p>See your attractions on a map, optimize the order, then start or share your route.</p>
                        </div>
                        <a class="journey-primary-link" href="{{ route('selected-attractions.map') }}">Generate my route</a>
                    </section>
                @endif
            </section>
        @endif
    </main>
@endsection
