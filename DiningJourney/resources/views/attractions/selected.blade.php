@extends('layouts.app')

@section('title', 'My Attraction List - DiningJourney')

@section('content')
    <main class="content-page">
        <div class="page-heading">
            <h1>My Attraction List</h1>
            <p>Attractions selected for your trip.</p>
        </div>
        <div class="place-grid">
            @forelse ($places as $place)
                <div>
                    @include('components.place-card', ['place' => $place])
                    <form action="{{ route('selected-attractions.destroy', $place) }}" method="post">
                        @csrf
                        @method('DELETE')
                        <button class="outline-button" type="submit">Remove from list</button>
                    </form>
                </div>
            @empty
                <p class="empty-state">Your attraction list is empty. Explore attractions to add places.</p>
            @endforelse
        </div>
        <div class="pagination">{{ $places->links() }}</div>
    </main>
@endsection
