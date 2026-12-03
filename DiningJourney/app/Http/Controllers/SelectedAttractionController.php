<?php

namespace App\Http\Controllers;

use App\Models\Place;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SelectedAttractionController extends Controller
{
    public function index(Request $request): View
    {
        return view('attractions.selected', [
            'places' => $request->user()->selectedAttractions()->where('type', 'attraction')->orderBy('name')->paginate(9),
        ]);
    }

    public function store(Request $request, Place $place): RedirectResponse
    {
        abort_unless($place->type === 'attraction', 404);

        try {
            $request->user()->selectedAttractions()->attach($place->id);
        } catch (UniqueConstraintViolationException $exception) {
            return back()->with('status', 'This attraction is already in your list.');
        }

        return back()->with('status', 'Attraction added to your list.');
    }

    public function destroy(Request $request, Place $place): RedirectResponse
    {
        abort_unless($place->type === 'attraction', 404);
        $removed = $request->user()->selectedAttractions()->detach($place->id);
        abort_unless($removed, 404);

        return back()->with('status', 'Attraction removed from your list.');
    }
}
