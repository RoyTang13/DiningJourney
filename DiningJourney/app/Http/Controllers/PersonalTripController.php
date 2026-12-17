<?php

namespace App\Http\Controllers;

use App\Models\Place;
use App\Models\User;
use App\Services\PersonalTripCandidates;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PersonalTripController extends Controller
{
    public function index(Request $request, PersonalTripCandidates $candidates): View
    {
        $data = $request->validate(['budget' => ['nullable', 'integer', 'between:1,4']]);
        $interests = $request->user()->travel_interests ?? [];
        $limit = $this->candidateLimit();

        try {
            $matches = $candidates->find($interests, isset($data['budget']) ? (int) $data['budget'] : null);
            $retrievalFailed = false;
        } catch (QueryException $exception) {
            report($exception);
            $matches = collect();
            $retrievalFailed = true;
        }

        return view('attractions.personal-trip', [
            'interests' => $interests,
            'places' => $matches->take($limit),
            'moreCandidates' => $matches->count() > $limit,
            'budget' => $data['budget'] ?? null,
            'maxAttractions' => $this->maxAttractions(),
            'retrievalFailed' => $retrievalFailed,
        ]);
    }

    public function addToList(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'places' => ['required', 'array', 'min:1', 'max:'.$this->maxAttractions()],
            'places.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);

        try {
            DB::transaction(function () use ($request, $data): void {
                $ids = array_map('intval', $data['places']);
                if (Place::query()->where('type', 'attraction')->whereKey($ids)->count() !== count($ids)) {
                    throw ValidationException::withMessages(['places' => 'Choose valid attractions for your list.']);
                }

                $user = User::query()->whereKey($request->user()->getKey())->lockForUpdate()->firstOrFail();
                $existing = $user->selectedAttractions()->where('type', 'attraction')
                    ->orderByRaw('CASE WHEN selected_attractions.visit_order IS NULL THEN 1 ELSE 0 END')
                    ->orderByPivot('visit_order')->orderBy('places.name')->orderBy('places.id')->get();
                $position = 0;
                foreach ($existing as $place) {
                    $user->selectedAttractions()->updateExistingPivot($place->id, ['visit_order' => ++$position]);
                }
                $existingIds = $existing->modelKeys();
                foreach ($ids as $id) {
                    if (! in_array($id, $existingIds, true)) {
                        $user->selectedAttractions()->attach($id, ['visit_order' => ++$position]);
                    }
                }
            });
        } catch (QueryException $exception) {
            report($exception);

            return back()->withErrors(['places' => 'Unable to add attractions to your list. Please try again.']);
        }

        return redirect()->route('selected-attractions.index')->with('status', 'Trip attractions added to your list. You can change their order or remove them.');
    }

    private function candidateLimit(): int
    {
        return max(1, min(24, (int) config('personal_trip.candidate_limit', 20)));
    }

    private function maxAttractions(): int
    {
        return max(1, min($this->candidateLimit(), (int) config('personal_trip.max_attractions', 6)));
    }
}
