@extends('layouts.app')

@section('title', $place->name.' - DiningJourney')

@section('content')
    <main class="content-page">
        <article class="place-detail">
            <img class="detail-image" src="{{ $place->image_path }}" alt="{{ $place->name }}">
            <div class="detail-copy">
                <p class="eyebrow">{{ ucfirst($place->type) }} · {{ $place->category }}</p>
                <h1>{{ $place->name }}</h1>
                <p class="detail-rating"><span>★</span> {{ number_format((float) $place->rating, 1) }} · {{ number_format($place->review_count) }} reviews</p>
                <p>{{ $place->description }}</p>
                @if ($place->type === 'restaurant')
                    <h2>Signature dishes</h2>
                    @forelse ($place->signatureDishes as $dish)
                        <p>{{ $dish->name }}@if ($dish->price !== null) — RM {{ number_format((float) $dish->price, 2) }}@endif</p>
                    @empty
                        <p>No signature dishes available.</p>
                    @endforelse
                @endif
                <dl class="place-facts">
                    <div><dt>Area</dt><dd>{{ $place->area }}</dd></div>
                    <div><dt>Address</dt><dd>{{ $place->address }}</dd></div>
                    @if ($place->demoPrice() !== null)
                        <div><dt>Demo price</dt><dd>RM {{ number_format($place->demoPrice(), 2) }}</dd></div>
                    @endif
                </dl>
                @if ($place->hasValidCoordinates())
                    <a class="filled-button" href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $place->latitude }},{{ $place->longitude }}" target="_blank" rel="noopener noreferrer">Get directions →</a>
                @else
                    <p class="empty-state" role="status">Directions are unavailable because this place has no valid location.</p>
                @endif
                @auth
                    @if ($place->type === 'attraction')
                        <form action="{{ route('selected-attractions.store', $place) }}" method="post">
                            @csrf
                            <button class="outline-button" type="submit">Add to attraction list</button>
                        </form>
                    @endif
                    <form class="detail-favorite" action="{{ route('favorites.toggle', $place) }}" method="post">
                        @csrf
                        <button class="outline-button" type="submit">{{ $place->is_favorited ? 'Remove from favourites' : 'Save to favourites' }}</button>
                    </form>
                @else
                    <a class="outline-button" href="{{ route('login') }}">Login to save this place</a>
                @endauth
            </div>
        </article>
    </main>
@endsection
