<?php

namespace App\Services;

use App\Models\Place;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PlaceDiscoveryService
{
    /**
     * @param  array{q: mixed, category: mixed, location: mixed, budget: mixed}  $filters
     * @return Builder<Place>
     */
    public function search(string $type, array $filters, ?User $user = null): Builder
    {
        return Place::query()
            ->withFavoriteStatus($user)
            ->where('type', $type)
            ->when($filters['q'] !== null, function (Builder $query) use ($filters): void {
                $term = trim((string) $filters['q']);
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('category', 'like', "%{$term}%")
                        ->orWhere('area', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->when($filters['category'] !== null, fn (Builder $query) => $query->where('category', $filters['category']))
            ->when($filters['location'] !== null, fn (Builder $query) => $query->where('area', 'like', '%'.trim((string) $filters['location']).'%'))
            ->when($filters['budget'] !== null, function (Builder $query) use ($filters): void {
                $query->where(function (Builder $query) use ($filters): void {
                    $query->whereNull('price_level')->orWhere('price_level', '<=', (int) $filters['budget']);
                });
            })
            ->orderByDesc('rating')
            ->orderBy('id');
    }
}
