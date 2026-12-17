@extends('layouts.app')

@section('title', 'Change visiting order - DiningJourney')

@section('content')
    <main class="content-page">
        <div class="page-heading">
            <h1>Change visiting order</h1>
            <p>Number each attraction from 1 to {{ $places->count() }}, using each number once.</p>
        </div>
        @if ($retrievalFailed)
            <p class="form-errors" role="alert">Unable to load your attraction list. Please try again.</p>
        @elseif ($places->isNotEmpty())
            <form class="account-form" action="{{ route('selected-attractions.order.update') }}" method="post">
                @csrf
                @method('put')
                @if ($errors->any())
                    <div class="form-errors" role="alert">{{ $errors->first() }}</div>
                @endif
                @foreach ($places as $place)
                    <label>{{ $place->name }}
                        <input type="number" name="order[{{ $place->id }}]" value="{{ old('order.'.$place->id, $loop->iteration) }}" min="1" max="{{ $places->count() }}" required>
                    </label>
                @endforeach
                <button class="filled-button" type="submit">Save visiting order</button>
            </form>
        @else
            <p class="empty-state">Your attraction list is empty. Explore attractions to add places.</p>
        @endif
        <a class="outline-button" href="{{ route('selected-attractions.index') }}">Back to attraction list</a>
    </main>
@endsection
