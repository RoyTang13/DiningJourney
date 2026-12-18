@extends('layouts.app')

@section('title', $place->name.' - DiningJourney')

@section('content')
    @php
        $galleryPhotos = $place->galleryPhotos();
        $heroPhoto = $galleryPhotos[0] ?? null;
        $heroImage = $heroPhoto['url'] ?? $place->image_path;
        $supportingPhotos = array_slice($galleryPhotos, 1);
    @endphp

    <main class="content-page">
        <article class="place-detail">
            <div class="detail-media">
                <div class="detail-image-frame">
                    <img class="detail-image" src="{{ $heroImage }}" alt="{{ $heroPhoto['alt'] ?? $place->name }}" fetchpriority="high">
                    <span class="detail-category">{{ $place->category }}</span>
                </div>
                @if ($heroPhoto)
                    <p class="photo-credit">Photo by <a href="{{ $heroPhoto['source_url'] }}" target="_blank" rel="noopener noreferrer">{{ $heroPhoto['credit'] }}</a>@if ($heroPhoto['license']) @if ($heroPhoto['license_url']) <a href="{{ $heroPhoto['license_url'] }}" target="_blank" rel="license noopener noreferrer">{{ $heroPhoto['license'] }}</a> @else <span>{{ $heroPhoto['license'] }}</span> @endif @endif</p>
                @endif
            </div>
            <div class="detail-copy">
                <p class="eyebrow">{{ ucfirst($place->type) }} &middot; {{ $place->area }}</p>
                <h1>{{ $place->name }}</h1>
                <p class="detail-rating"><span aria-hidden="true">&#9733;</span> <strong>{{ number_format((float) $place->rating, 1) }}</strong><span aria-hidden="true">/5</span> <span class="detail-review-count">{{ number_format($place->review_count) }} TripAdvisor reviews</span><span class="sr-only"> Rated {{ number_format((float) $place->rating, 1) }} out of 5 from {{ number_format($place->review_count) }} TripAdvisor reviews.</span></p>
                <p class="detail-description">{{ $place->description }}</p>
                @if ($place->type === 'attraction' && count($place->tags ?? []) > 0)
                    <section class="attraction-interests" aria-labelledby="great-for-heading">
                        <p class="section-kicker">Good for</p>
                        <h2 id="great-for-heading">Make a day of it</h2>
                        <div class="interest-tags" aria-label="Visitor interests">
                            @foreach ($place->tags as $tag)
                                <span>{{ str($tag)->headline() }}</span>
                            @endforeach
                        </div>
                    </section>
                @endif
                @if ($place->type === 'restaurant')
                    <section class="signature-dishes">
                        <h2>Signature dishes</h2>
                        @forelse ($place->signatureDishes as $dish)
                            <p>{{ $dish->name }}@if ($dish->price !== null) &mdash; RM {{ number_format((float) $dish->price, 2) }}@endif</p>
                        @empty
                            <p>No signature dishes available.</p>
                        @endforelse
                    </section>
                @endif
                <dl class="place-facts">
                    <div><dt>{{ $place->type === 'attraction' ? 'Where to find it' : 'Area' }}</dt><dd>{{ $place->area }}</dd></div>
                    <div><dt>Address</dt><dd>{{ $place->address }}</dd></div>
                    @if ($place->type === 'restaurant' && $place->demoPrice() !== null)
                        <div><dt>Demo price</dt><dd>RM {{ number_format($place->demoPrice(), 2) }}</dd></div>
                    @endif
                </dl>
                @if ($place->type === 'attraction')
                    <p class="attraction-visit-note"><strong>Before you go:</strong> ticket options, access and visitor guidance can change. Check the official source before travelling.</p>
                @endif
                @if ($place->official_website || $place->wikipedia_url || $place->tripadvisor_url)
                    <section class="place-references" aria-label="More information about {{ $place->name }}">
                        <h2>Plan with confidence</h2>
                        <p>The rating and review count shown above are a TripAdvisor snapshot. Visiting information and traveller reviews can change, so check these sources before you travel.</p>
                        <div class="place-reference-links">
                            @if ($place->official_website)
                                <a class="outline-button" href="{{ $place->official_website }}" target="_blank" rel="noopener noreferrer">{{ $place->official_website_label ?: 'Official website' }}</a>
                            @endif
                            @if ($place->wikipedia_url)
                                <a class="outline-button" href="{{ $place->wikipedia_url }}" target="_blank" rel="noopener noreferrer">Wikipedia</a>
                            @endif
                            @if ($place->tripadvisor_url)
                                <a class="outline-button" href="{{ $place->tripadvisor_url }}" target="_blank" rel="noopener noreferrer">TripAdvisor reviews</a>
                            @endif
                        </div>
                    </section>
                @endif
                <div class="detail-actions">
                    @if ($place->hasValidCoordinates())
                        <a class="filled-button" href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $place->latitude }},{{ $place->longitude }}" target="_blank" rel="noopener noreferrer">Get directions &rarr;</a>
                    @else
                        <p class="empty-state" role="status">Directions are unavailable because this place has no valid location.</p>
                    @endif
                    @auth
                        @if ($place->type === 'attraction')
                            <form action="{{ route('selected-attractions.store', $place) }}" method="post">
                                @csrf
                                <button class="outline-button" type="submit">Add to my attraction list</button>
                            </form>
                        @endif
                        <form action="{{ route('favorites.toggle', $place) }}" method="post">
                            @csrf
                            <button class="outline-button" type="submit">{{ $place->is_favorited ? 'Remove from favourites' : 'Save to favourites' }}</button>
                        </form>
                    @else
                        <a class="outline-button" href="{{ route('login') }}">Login to save this place</a>
                    @endauth
                </div>
            </div>
            @if ($place->type === 'attraction' && $supportingPhotos !== [])
                <section class="attraction-gallery" aria-labelledby="photo-gallery-heading">
                    <div class="attraction-gallery-heading">
                        <p class="section-kicker">Photo gallery</p>
                        <h2 id="photo-gallery-heading">See it from another angle</h2>
                    </div>
                    <div class="attraction-gallery-grid">
                        @foreach ($supportingPhotos as $photo)
                            <figure>
                                <img src="{{ $photo['url'] }}" alt="{{ $photo['alt'] }}" loading="lazy">
                                <figcaption>Photo by <a href="{{ $photo['source_url'] }}" target="_blank" rel="noopener noreferrer">{{ $photo['credit'] }}</a>@if ($photo['license']) @if ($photo['license_url']) <a href="{{ $photo['license_url'] }}" target="_blank" rel="license noopener noreferrer">{{ $photo['license'] }}</a> @else <span>{{ $photo['license'] }}</span> @endif @endif</figcaption>
                            </figure>
                        @endforeach
                    </div>
                </section>
            @endif
        </article>
    </main>
@endsection
