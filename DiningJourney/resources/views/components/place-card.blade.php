<article class="place-card">
    @php($isFavorited = (bool) ($place->is_favorited ?? false))
    <a class="card-image" href="{{ route('places.show', $place) }}">
        <img src="{{ $place->image_path }}" alt="{{ $place->name }}" loading="lazy">
        <span class="place-category">{{ $place->category }}</span>
    </a>
    @auth
        <form class="favorite-form" action="{{ route('favorites.toggle', $place) }}" method="post">
            @csrf
            <button class="heart-button {{ $isFavorited ? 'active' : '' }}" type="submit"
                aria-label="{{ $isFavorited ? 'Remove' : 'Add' }} {{ $place->name }} {{ $isFavorited ? 'from' : 'to' }} favourites"
                aria-pressed="{{ $isFavorited ? 'true' : 'false' }}">
                {{ $isFavorited ? '♥' : '♡' }}
            </button>
        </form>
        <p class="favorite-feedback" data-favorite-feedback role="status" aria-live="polite" hidden></p>
    @else
        <a class="heart-button favorite-link" href="{{ route('login') }}" aria-label="Login to save {{ $place->name }}">♡</a>
    @endauth
    <h3><a href="{{ route('places.show', $place) }}">{{ $place->name }}</a></h3>
    <div class="card-meta">
        <span class="rating"><span aria-hidden="true">★</span> {{ number_format((float) $place->rating, 1) }} ({{ number_format($place->review_count) }}+)</span>
        <span>{{ $place->area }}</span>
        @if ($place->type === 'restaurant' && $place->demoPrice() !== null)
            <span>Demo price: RM {{ number_format($place->demoPrice(), 2) }}</span>
        @endif
    </div>
    @auth
        @if ($place->type === 'attraction' && request()->routeIs('places.attractions', 'recommendations.index'))
            <form action="{{ route('selected-attractions.store', $place) }}" method="post">
                @csrf
                <button class="outline-button" type="submit" aria-label="Add {{ $place->name }} to attraction list">Add to attraction list</button>
            </form>
        @endif
    @endauth
    @if (auth()->check() && request()->routeIs('places.restaurants'))
        <label class="compare-option">
            <input type="checkbox" name="places[]" value="{{ $place->id }}" form="compare-places">
            <span>Compare</span>
        </label>
    @endif
</article>
