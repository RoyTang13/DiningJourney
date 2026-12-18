<?php

namespace App\Http\Controllers;

use App\Models\Place;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SelectedAttractionController extends Controller
{
    public function index(Request $request): View
    {
        try {
            return view('attractions.selected', [
                'places' => $this->orderedAttractions($request->user())->paginate(9),
                'retrievalFailed' => false,
            ]);
        } catch (QueryException $exception) {
            report($exception);

            return view('attractions.selected', [
                'places' => new LengthAwarePaginator([], 0, 9, $request->integer('page', 1)),
                'retrievalFailed' => true,
            ]);
        }
    }

    public function editOrder(Request $request): View
    {
        try {
            return view('attractions.order', [
                'places' => $this->orderedAttractions($request->user())->get(),
                'retrievalFailed' => false,
            ]);
        } catch (QueryException $exception) {
            report($exception);

            return view('attractions.order', [
                'places' => collect(),
                'retrievalFailed' => true,
            ]);
        }
    }

    public function map(Request $request): View
    {
        try {
            return view('attractions.map', [
                'places' => $this->orderedAttractions($request->user())->get(),
                'retrievalFailed' => false,
            ]);
        } catch (QueryException $exception) {
            report($exception);

            return view('attractions.map', [
                'places' => collect(),
                'retrievalFailed' => true,
            ]);
        }
    }

    public function updateOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        try {
            DB::transaction(function () use ($request, $data): void {
                $user = User::query()->whereKey($request->user()->getKey())->lockForUpdate()->firstOrFail();
                $selectedIds = $user->selectedAttractions()->where('type', 'attraction')->pluck('places.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
                $submittedIds = collect(array_keys($data['order']))->map(fn ($id): int => (int) $id)->sort()->values()->all();
                $positions = collect($data['order'])->map(fn ($position): int => (int) $position)->sort()->values()->all();

                if ($selectedIds !== $submittedIds || $positions !== range(1, count($selectedIds))) {
                    throw ValidationException::withMessages(['order' => 'Enter each position once, from 1 to the number of selected attractions. Refresh if your list has changed.']);
                }

                foreach ($data['order'] as $placeId => $position) {
                    $user->selectedAttractions()->updateExistingPivot((int) $placeId, ['visit_order' => (int) $position]);
                }
            });
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput()->withErrors(['order' => 'Unable to save your visiting order. Please try again.']);
        }

        return redirect()->route('selected-attractions.index')->with('status', 'Visiting order updated.');
    }

    public function store(Request $request, Place $place): RedirectResponse
    {
        abort_unless($place->type === 'attraction', 404);

        try {
            DB::transaction(function () use ($request, $place): void {
                $user = User::query()->whereKey($request->user()->getKey())->lockForUpdate()->firstOrFail();
                $user->selectedAttractions()->attach($place->id);
            });
        } catch (UniqueConstraintViolationException $exception) {
            return back()->with('status', 'This attraction is already in your list.');
        } catch (QueryException $exception) {
            report($exception);

            return back()->with('status', 'Unable to add this attraction. Please try again.');
        }

        return back()->with('status', 'Attraction added to your list.');
    }

    public function destroy(Request $request, Place $place): RedirectResponse
    {
        abort_unless($place->type === 'attraction', 404);

        try {
            $removed = DB::transaction(function () use ($request, $place): int {
                $user = User::query()->whereKey($request->user()->getKey())->lockForUpdate()->firstOrFail();

                return $user->selectedAttractions()->detach($place->id);
            });
        } catch (QueryException $exception) {
            report($exception);

            return back()->with('status', 'Unable to remove this attraction. Please try again.');
        }

        abort_unless($removed, 404);

        return back()->with('status', 'Attraction removed from your list.');
    }

    private function orderedAttractions(User $user): BelongsToMany
    {
        return $user->selectedAttractions()
            ->withFavoriteStatus($user)
            ->where('type', 'attraction')
            ->orderByRaw('CASE WHEN selected_attractions.visit_order IS NULL THEN 1 ELSE 0 END')
            ->orderByPivot('visit_order')
            ->orderBy('places.name')
            ->orderBy('places.id');
    }
}
