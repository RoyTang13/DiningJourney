@extends('layouts.app')

@section('title', $title.' - DiningJourney')

@section('content')
    <main class="content-page">
        <div class="page-heading">
            <p class="eyebrow">{{ $personalized ? 'Based on your preferences' : 'Popular picks in Kuala Lumpur' }}</p>
            <h1>{{ $title }}</h1>
            <p>{{ $type === 'restaurant' ? 'Choose a future dining date and time. Restaurants without confirmed operating hours are not recommended.' : ($personalized ? 'Your interests are used to rank these places.' : 'Set your preferences to get suggestions selected for you.') }}</p>
            @auth
                <a class="outline-button" href="{{ route('preferences.edit') }}">Edit preferences</a>
                @if ($type === 'attraction')
                    <a class="outline-button" href="{{ route('personal-trip.index') }}">Generate personal trip</a>
                @endif
            @else
                <a class="outline-button" href="{{ route('register') }}">Create an account for personalised suggestions</a>
            @endauth
        </div>
        @if ($type === 'restaurant')
            @auth
                <form class="filter-form" action="{{ route('recommendations.restaurants.generate') }}" method="post">
                    @csrf
                    <label>Intended dining date and time
                        <input type="datetime-local" name="intended_dining_at" min="{{ now('Asia/Kuala_Lumpur')->format('Y-m-d\\TH:i') }}" value="{{ old('intended_dining_at', $intendedDiningAt?->format('Y-m-d\\TH:i')) }}" required>
                    </label>
                    <button class="filled-button" type="submit">Generate recommendations</button>
                </form>
                @error('intended_dining_at')
                    <div class="form-errors" role="alert">{{ $message }}</div>
                @enderror
            @else
                <p class="empty-state">Log in to choose a dining date and time for personalised restaurant recommendations.</p>
            @endauth
        @endif
        <div class="place-grid">
            @forelse ($places as $place)
                @include('components.place-card', ['place' => $place])
            @empty
                <p class="empty-state">{{ $type === 'restaurant' && ! $requiresIntendedDiningTime && $intendedDiningAt ? 'No restaurants with confirmed operating hours meet your intended dining time. Choose another date or time.' : 'No matches yet. Update your preferences to see more suggestions.' }}</p>
            @endforelse
        </div>
    </main>
@endsection
