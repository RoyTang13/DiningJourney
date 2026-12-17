@extends('layouts.app')

@section('title', 'My preferences - DiningJourney')

@section('content')
    @php
        $travelOptions = ['culture', 'architecture', 'city views', 'family', 'outdoor', 'photography', 'nature', 'history'];
        $diningOptions = ['malaysian', 'local food', 'street food', 'halal', 'vegetarian', 'seafood', 'cafe', 'buffet'];
        $wasSubmitted = old('_preferences_form') === '1';
        $selectedTravel = old('travel_interests', $wasSubmitted ? [] : ($user->travel_interests ?? []));
        $selectedDining = old('dining_interests', $wasSubmitted ? [] : ($user->dining_interests ?? []));
        $selectedLocation = old('dining_location', $user->dining_location);
        $selectedBudget = old('budget', $user->budget);
        $selectedTravel = is_array($selectedTravel) ? $selectedTravel : [];
        $selectedDining = is_array($selectedDining) ? $selectedDining : [];
        $selectedLocation = is_string($selectedLocation) ? $selectedLocation : '';
        $selectedBudget = is_scalar($selectedBudget) ? (string) $selectedBudget : '';
    @endphp
    <main class="content-page">
        <div class="page-heading">
            <p class="eyebrow">Tailor your journey</p>
            <h1>Travel & dining preferences</h1>
            <p>Choose what you enjoy. Recommendations will use your interests, preferred area, and budget.</p>
        </div>
        <form class="preferences-form" action="{{ route('preferences.update') }}" method="post">
            @csrf
            @method('put')
            <input type="hidden" name="_preferences_form" value="1">
            @if ($errors->any())
                <div class="form-errors" role="alert">{{ $errors->first() }}</div>
            @endif
            <fieldset>
                <legend>Travel interests</legend>
                <div class="interest-grid">
                    @foreach ($travelOptions as $interest)
                        <label class="interest-option">
                            <input type="checkbox" name="travel_interests[]" value="{{ $interest }}" @checked(in_array($interest, $selectedTravel, true))>
                            <span>{{ Str::headline($interest) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset>
                <legend>Dining interests</legend>
                <div class="interest-grid">
                    @foreach ($diningOptions as $interest)
                        <label class="interest-option">
                            <input type="checkbox" name="dining_interests[]" value="{{ $interest }}" @checked(in_array($interest, $selectedDining, true))>
                            <span>{{ Str::headline($interest) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <label class="form-field">Preferred dining area
                <input type="text" name="dining_location" value="{{ $selectedLocation }}" placeholder="For example, Bukit Bintang">
            </label>
            <label class="form-field">Restaurant budget
                <select name="budget">
                    <option value="">Any budget</option>
                    @foreach (\App\Models\Place::budgetOptions() as $level => $label)
                        <option value="{{ $level }}" @selected($selectedBudget === (string) $level)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="filled-button" type="submit">Save preferences</button>
        </form>
        <p>Resetting travel interests changes your saved preferences. Save any other changes first.</p>
        <a class="outline-button" href="{{ route('preferences.travel.reset.confirm') }}">Reset travel interests</a>
    </main>
@endsection
