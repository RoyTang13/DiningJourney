<?php

namespace App\Models;

use Database\Factories\PlaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'type', 'name', 'slug', 'category', 'area', 'address', 'description',
    'image_path', 'photo_gallery', 'official_website', 'official_website_label', 'wikipedia_url', 'tripadvisor_url',
    'rating', 'review_count', 'price_level', 'tags', 'latitude', 'longitude',
])]
class Place extends Model
{
    /** @use HasFactory<PlaceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'photo_gallery' => 'array',
            'rating' => 'decimal:1',
            'price_level' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /**
     * Return the illustrative Malaysian Ringgit price used for a price level.
     *
     * @return array<int, string>
     */
    public static function budgetOptions(): array
    {
        return [
            1 => 'RM 15 · Budget',
            2 => 'RM 30 · Moderate',
            3 => 'RM 60 · Premium',
            4 => 'RM 120 · Luxury',
        ];
    }

    public function demoPrice(): ?int
    {
        return match ($this->price_level) {
            1 => 15,
            2 => 30,
            3 => 60,
            4 => 120,
            default => null,
        };
    }

    /**
     * Return valid, credited external photos configured for the place.
     *
     * @return list<array{url: string, alt: string, credit: string, source_url: string, license: string, license_url: string}>
     */
    public function galleryPhotos(): array
    {
        return collect($this->photo_gallery ?? [])
            ->filter(static function (mixed $photo): bool {
                if (! is_array($photo) || ! isset($photo['url'], $photo['source_url'])) {
                    return false;
                }

                return is_string($photo['url'])
                    && is_string($photo['source_url'])
                    && in_array(parse_url($photo['url'], PHP_URL_SCHEME), ['http', 'https'], true)
                    && in_array(parse_url($photo['source_url'], PHP_URL_SCHEME), ['http', 'https'], true);
            })
            ->map(static fn (array $photo): array => [
                'url' => $photo['url'],
                'alt' => is_string($photo['alt'] ?? null) ? $photo['alt'] : '',
                'credit' => is_string($photo['credit'] ?? null) ? $photo['credit'] : 'Wikimedia Commons contributor',
                'source_url' => $photo['source_url'],
                'license' => is_string($photo['license'] ?? null) ? $photo['license'] : '',
                'license_url' => is_string($photo['license_url'] ?? null)
                    && in_array(parse_url($photo['license_url'], PHP_URL_SCHEME), ['http', 'https'], true)
                    ? $photo['license_url']
                    : '',
            ])
            ->values()
            ->all();
    }

    public function hasValidCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null
            && abs($this->latitude) <= 90
            && abs($this->longitude) <= 180;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    public function scopeWithFavoriteStatus(Builder $query, ?User $user): Builder
    {
        if ($user === null) {
            return $query;
        }

        return $query->withExists([
            'favoritedBy as is_favorited' => fn (Builder $favorites): Builder => $favorites->whereKey($user),
        ]);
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
