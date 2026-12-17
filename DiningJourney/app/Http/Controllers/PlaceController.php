<?php

namespace App\Http\Controllers;

use App\Models\Place;
use App\Services\PlaceDiscoveryService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlaceController extends Controller
{
    public function home(): View
    {
        return view('welcome', [
            'attractions' => Place::where('type', 'attraction')->orderByDesc('rating')->take(3)->get(),
            'restaurants' => Place::where('type', 'restaurant')->orderByDesc('rating')->take(3)->get(),
        ]);
    }

    public function index(Request $request, PlaceDiscoveryService $discovery, string $type): View|RedirectResponse
    {
        abort_unless(in_array($type, ['attraction', 'restaurant'], true), 404);

        if ($type === 'attraction') {
            $validator = Validator::make($request->query(), [
                'q' => ['nullable', 'string', 'max:120'],
                'category' => ['nullable', 'string', 'max:100'],
                'location' => ['nullable', 'string', 'max:150'],
                'budget' => ['nullable', 'integer', 'between:1,4'],
            ], [
                'q.string' => 'Please enter a valid search term of up to 120 characters.',
                'q.max' => 'Please enter a valid search term of up to 120 characters.',
            ]);

            if ($validator->fails()) {
                $validFilters = collect($request->query())
                    ->only(['q', 'category', 'location', 'budget'])
                    ->except(array_keys($validator->errors()->messages()))
                    ->all();

                return redirect()->route('places.attractions', $validFilters)->withErrors($validator);
            }
        }

        $filters = [];
        foreach (['q', 'category', 'location', 'budget'] as $filter) {
            $filters[$filter] = $request->filled($filter) ? $request->query($filter) : null;
        }

        try {
            $places = $discovery->search($type, $filters)
                ->paginate(9)
                ->withQueryString();
            $categories = Place::where('type', $type)->select('category')->distinct()->orderBy('category')->pluck('category');
            $retrievalFailed = false;
        } catch (QueryException $exception) {
            if ($type !== 'attraction') {
                throw $exception;
            }

            report($exception);
            $places = null;
            $categories = collect();
            $retrievalFailed = true;
        }

        return view('places.index', [
            'places' => $places,
            'type' => $type,
            'title' => $type === 'attraction' ? 'Explore Attractions' : 'Discover Restaurants',
            'categories' => $categories,
            'retrievalFailed' => $retrievalFailed,
        ]);
    }

    public function search(Request $request): RedirectResponse
    {
        $filters = $request->validate([
            'type' => ['required', 'in:attraction,restaurant'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $route = $filters['type'] === 'attraction' ? 'places.attractions' : 'places.restaurants';

        return redirect()->route($route, ['q' => $filters['q'] ?? null]);
    }

    public function show(Place $place): View
    {
        if ($place->type === 'restaurant') {
            $place->load('signatureDishes');
        }

        return view('places.show', ['place' => $place]);
    }

    public function compare(Request $request): View
    {
        $data = $request->validate([
            'places' => ['required', 'array', 'min:2', 'max:3'],
            'places.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('places', 'id')->where('type', 'restaurant'),
            ],
        ]);

        $places = Place::where('type', 'restaurant')->whereIn('id', $data['places'])->get();

        return view('places.compare', ['places' => $places]);
    }
}
