@extends('admin.layouts.app')

@php
    $editing = $place->exists;
    $action = $editing
        ? route('admin.places.update', [$type, $place->id])
        : route('admin.places.store', $type);
@endphp

@section('title', ($editing ? 'Edit ' : 'Add ').rtrim($title, 's').' · DiningJourney')

@section('content')
    <header class="admin-page-heading">
        <div>
            <p class="eyebrow">{{ $title }} listings</p>
            <h1>{{ $editing ? 'Edit '.$place->name : 'Add '.rtrim($title, 's') }}</h1>
            <p>Complete the listing details shown to visitors.</p>
        </div>
        <a class="outline-button" href="{{ route('admin.places.index', $type) }}">← Back to {{ strtolower($title) }}</a>
    </header>
    <form class="admin-form" action="{{ $action }}" method="post">
        @csrf
        @if ($editing)
            @method('put')
        @endif
        <div class="admin-form-grid">
            <label>Name <input name="name" value="{{ old('name', $place->name) }}" maxlength="255" required></label>
            <label>URL slug <input name="slug" value="{{ old('slug', $place->slug) }}" maxlength="255" pattern="[A-Za-z0-9_-]+" required></label>
            <label>Category <input name="category" value="{{ old('category', $place->category) }}" maxlength="100" required></label>
            <label>Area <input name="area" value="{{ old('area', $place->area) }}" maxlength="150" required></label>
            <label class="form-span-2">Address <input name="address" value="{{ old('address', $place->address) }}" maxlength="500" required></label>
            <label class="form-span-2">Description <textarea name="description" rows="4" maxlength="5000" required>{{ old('description', $place->description) }}</textarea></label>
            <label class="form-span-2">Image URL or public path <input name="image_path" value="{{ old('image_path', $place->image_path) }}" maxlength="2048" placeholder="/images/place.jpg or https://..." required><small>Use an https:// URL or a file under public/images.</small></label>
            <label class="form-span-2">Official or visitor website <input name="official_website" type="url" value="{{ old('official_website', $place->official_website) }}" maxlength="2048" placeholder="https://example.com"></label>
            <label>Website link label <input name="official_website_label" value="{{ old('official_website_label', $place->official_website_label) }}" maxlength="80" placeholder="Official website"></label>
            <label>Wikipedia URL <input name="wikipedia_url" type="url" value="{{ old('wikipedia_url', $place->wikipedia_url) }}" maxlength="2048" placeholder="https://en.wikipedia.org/..."></label>
            <label class="form-span-2">TripAdvisor URL <input name="tripadvisor_url" type="url" value="{{ old('tripadvisor_url', $place->tripadvisor_url) }}" maxlength="2048" placeholder="https://www.tripadvisor.com/..."></label>
            <label>Rating (0–5) <input name="rating" type="number" min="0" max="5" step="0.1" value="{{ old('rating', $place->rating) }}" required></label>
            <label>Review count <input name="review_count" type="number" min="0" step="1" value="{{ old('review_count', $place->review_count ?? 0) }}" required></label>
            <label>Demo price range
                <select name="price_level">
                    <option value="">Not listed</option>
                    @foreach (\App\Models\Place::budgetOptions() as $level => $label)
                        <option value="{{ $level }}" @selected((string) old('price_level', $place->price_level) === (string) $level)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Tags <input name="tags" value="{{ old('tags', implode(', ', $place->tags ?? [])) }}" placeholder="culture, family, local food"></label>
            <label>Latitude <input name="latitude" type="number" min="-90" max="90" step="any" value="{{ old('latitude', $place->latitude) }}"></label>
            <label>Longitude <input name="longitude" type="number" min="-180" max="180" step="any" value="{{ old('longitude', $place->longitude) }}"></label>
        </div>
        <div class="admin-form-actions">
            <button class="filled-button" type="submit">{{ $editing ? 'Save changes' : 'Create listing' }}</button>
            <a class="outline-button" href="{{ route('admin.places.index', $type) }}">Cancel</a>
        </div>
    </form>
    @if ($editing && $type === 'restaurant')
        <section>
            <h2>Signature dishes</h2>
            <p>Enter information verified against a reliable source. Leave the price blank if unknown.</p>
            @foreach ($place->signatureDishes as $dish)
                <form class="admin-form" method="post" action="{{ route('admin.dishes.update', [$place->id, $dish->id]) }}">
                    @csrf
                    @method('put')
                    <label>Dish name <input name="name" value="{{ $dish->name }}" maxlength="255" required></label>
                    <label>Price (RM) <input name="price" type="number" min="0" max="99999999.99" step="0.01" value="{{ $dish->price }}"></label>
                    <label>Source URL <input name="source_url" type="url" maxlength="2048" value="{{ $dish->source_url }}"></label>
                    <button class="filled-button" type="submit">Update dish</button>
                </form>
                <form method="post" action="{{ route('admin.dishes.destroy', [$place->id, $dish->id]) }}">
                    @csrf
                    @method('delete')
                    <button class="outline-button" type="submit">Remove {{ $dish->name }}</button>
                </form>
            @endforeach
            <form class="admin-form" method="post" action="{{ route('admin.dishes.store', $place->id) }}">
                @csrf
                <h3>Add signature dish</h3>
                <label>Dish name <input name="name" maxlength="255" required></label>
                <label>Price (RM) <input name="price" type="number" min="0" max="99999999.99" step="0.01"></label>
                <label>Source URL <input name="source_url" type="url" maxlength="2048"></label>
                <button class="filled-button" type="submit">Add dish</button>
            </form>
        </section>
    @endif
@endsection
