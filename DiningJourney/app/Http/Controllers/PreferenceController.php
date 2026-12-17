<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PreferenceController extends Controller
{
    public function edit(Request $request): View
    {
        return view('preferences.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'travel_interests' => ['nullable', 'array'],
            'travel_interests.*' => ['string', 'max:40'],
            'dining_interests' => ['nullable', 'array'],
            'dining_interests.*' => ['string', 'max:40'],
            'dining_location' => ['nullable', 'string', 'max:100'],
            'budget' => ['nullable', 'integer', 'between:1,4'],
        ]);

        try {
            $saved = $request->user()->update([
                'travel_interests' => $data['travel_interests'] ?? [],
                'dining_interests' => $data['dining_interests'] ?? [],
                'dining_location' => $data['dining_location'] ?? null,
                'budget' => $data['budget'] ?? null,
            ]);
        } catch (QueryException $exception) {
            report($exception);
            $saved = false;
        }

        if (! $saved) {
            return back()->withInput($request->only(['_preferences_form', 'travel_interests', 'dining_interests', 'dining_location', 'budget']))
                ->withErrors(['preferences' => 'Unable to save your preferences. Please try again.']);
        }

        return back()->with('status', 'Your preferences have been saved.');
    }

    public function confirmTravelReset(): View
    {
        return view('preferences.reset-travel');
    }

    public function resetTravel(Request $request): RedirectResponse
    {
        try {
            $saved = $request->user()->update(['travel_interests' => []]);
        } catch (QueryException $exception) {
            report($exception);
            $saved = false;
        }

        if (! $saved) {
            return redirect()->route('preferences.travel.reset.confirm')
                ->withErrors(['preferences' => 'Unable to reset your travel interests. Please try again.']);
        }

        return redirect()->route('preferences.edit')->with('status', 'Your travel interests have been reset.');
    }
}
