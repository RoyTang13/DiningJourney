@extends('layouts.app')

@section('title', 'Reset travel interests - DiningJourney')

@section('content')
    <main class="content-page">
        <div class="page-heading">
            <h1>Reset travel interests?</h1>
            <p>This clears your saved travel interests. Your dining preferences will stay the same.</p>
        </div>
        @if ($errors->any())
            <div class="form-errors" role="alert">{{ $errors->first() }}</div>
        @endif
        <form class="account-form" action="{{ route('preferences.travel.reset') }}" method="post">
            @csrf
            @method('delete')
            <button class="filled-button" type="submit">Confirm reset</button>
            <a class="outline-button" href="{{ route('preferences.edit') }}">Cancel</a>
        </form>
    </main>
@endsection
