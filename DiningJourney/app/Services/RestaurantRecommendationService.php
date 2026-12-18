<?php

namespace App\Services;

use App\Models\Place;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class RestaurantRecommendationService
{
    /**
     * Return restaurants that meet the user's budget and confirmed operating-hours constraint.
     *
     * @return Collection<int, Place>
     */
    public function generate(User $user, Carbon $intendedDiningAt): Collection
    {
        $interests = collect($user->dining_interests ?? [])
            ->map(fn (string $interest): string => Str::lower($interest));
        $location = $user->dining_location;
        $budget = $user->budget;

        return Place::query()
            ->withFavoriteStatus($user)
            ->where('type', 'restaurant')
            ->with('operatingHours')
            ->get()
            ->filter(fn (Place $place): bool => $place->isOpenAt($intendedDiningAt))
            ->filter(fn (Place $place): bool => $budget === null || ($place->price_level !== null && $place->price_level <= $budget))
            ->sortByDesc(function (Place $place) use ($interests, $location): int {
                $tags = collect($place->tags)->map(fn (string $tag): string => Str::lower($tag));
                $interestScore = $tags->intersect($interests)->count() * 10;
                $locationScore = $location && Str::contains(Str::lower($place->area), Str::lower($location)) ? 5 : 0;

                return $interestScore + $locationScore + (int) round((float) $place->rating);
            })
            ->take(6)
            ->values();
    }
}
