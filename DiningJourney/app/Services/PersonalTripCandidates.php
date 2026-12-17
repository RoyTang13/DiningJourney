<?php

namespace App\Services;

use App\Models\Place;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PersonalTripCandidates
{
    public function find(array $interests, ?int $budget): Collection
    {
        $interests = collect($interests)->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn (string $value) => Str::lower(trim($value)))->unique();

        if ($interests->isEmpty()) {
            return collect();
        }

        return Place::query()->where('type', 'attraction')->get()
            ->filter(function (Place $place) use ($interests, $budget): bool {
                $tags = collect($place->tags ?? [])->filter(fn ($tag) => is_string($tag))->map(fn ($tag) => Str::lower($tag));
                $place->setAttribute('interest_matches', $tags->intersect($interests)->unique()->count());

                return $place->interest_matches > 0
                    && $place->latitude !== null && abs($place->latitude) <= 90
                    && $place->longitude !== null && abs($place->longitude) <= 180
                    && ($budget === null || ($place->price_level !== null && $place->price_level <= $budget));
            })
            ->sort(function (Place $a, Place $b): int {
                return ($b->interest_matches <=> $a->interest_matches)
                    ?: ((float) $b->rating <=> (float) $a->rating)
                    ?: ((int) $b->review_count <=> (int) $a->review_count)
                    ?: ($a->id <=> $b->id);
            })->values();
    }
}
