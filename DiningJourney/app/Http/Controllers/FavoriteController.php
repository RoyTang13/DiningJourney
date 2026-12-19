<?php

namespace App\Http\Controllers;

use App\Models\Place;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(Request $request): View
    {
        return view('favorites.index', [
            'places' => $request->user()->favoritePlaces()->select('places.*')->selectRaw('1 as is_favorited')->orderBy('places.name')->orderBy('places.id')->paginate(9),
        ]);
    }

    public function toggle(Request $request, Place $place): JsonResponse|RedirectResponse
    {
        $favorites = $request->user()->favoritePlaces();
        $isFavorited = $favorites->whereKey($place->id)->exists();

        if ($isFavorited) {
            $favorites->detach($place->id);
            $message = 'Removed from your favourites.';
        } else {
            $favorites->attach($place->id);
            $message = 'Added to your favourites.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'is_favorited' => ! $isFavorited,
            ]);
        }

        return back()->with('status', $message);
    }
}
