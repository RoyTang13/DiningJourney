<?php

namespace App\Models;

use Database\Factories\PlaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'type', 'name', 'slug', 'category', 'area', 'address', 'description',
    'image_path', 'rating', 'review_count', 'price_level', 'tags', 'latitude', 'longitude',
])]
class Place extends Model
{
    /** @use HasFactory<PlaceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'rating' => 'decimal:1',
            'price_level' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function operatingHours(): HasMany
    {
        return $this->hasMany(RestaurantOperatingHour::class);
    }

    public function signatureDishes(): HasMany
    {
        return $this->hasMany(RestaurantSignatureDish::class);
    }

    /**
     * Determine whether confirmed operating hours cover a Kuala Lumpur date and time.
     * Restaurants with no relevant schedule are intentionally treated as unavailable.
     * The day_of_week column runs from 0 (Monday) through 6 (Sunday).
     */
    public function isOpenAt(Carbon $intendedDiningAt): bool
    {
        $localTime = $intendedDiningAt->copy()->setTimezone('Asia/Kuala_Lumpur');
        $currentDay = $localTime->dayOfWeekIso - 1;
        $previousDay = $localTime->copy()->subDay()->dayOfWeekIso - 1;
        $time = $localTime->format('H:i:s');
        $hours = $this->relationLoaded('operatingHours') ? $this->operatingHours : $this->operatingHours()->get();

        $currentDayHours = $hours->where('day_of_week', $currentDay)->where('is_closed', false);

        if ($currentDayHours->contains('is_twenty_four_hours', true)) {
            return true;
        }

        $isOpenInCurrentPeriod = $currentDayHours
            ->filter(fn (RestaurantOperatingHour $hour): bool => $hour->opens_at !== null && $hour->closes_at !== null)
            ->contains(function (RestaurantOperatingHour $hour) use ($time): bool {
                if ($hour->opens_at < $hour->closes_at) {
                    return $time >= $hour->opens_at && $time < $hour->closes_at;
                }

                return $hour->opens_at > $hour->closes_at && $time >= $hour->opens_at;
            });

        if ($isOpenInCurrentPeriod) {
            return true;
        }

        return $hours
            ->where('day_of_week', $previousDay)
            ->where('is_closed', false)
            ->filter(fn (RestaurantOperatingHour $hour): bool => $hour->opens_at !== null && $hour->closes_at !== null)
            ->contains(function (RestaurantOperatingHour $hour) use ($time): bool {
                return $hour->opens_at > $hour->closes_at && $time < $hour->closes_at;
            });
    }
}
