<?php

namespace App\Models;

use Database\Factories\RestaurantOperatingHourFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantOperatingHour extends Model
{
    /** @use HasFactory<RestaurantOperatingHourFactory> */
    use HasFactory;

    protected $fillable = [
        'place_id',
        'day_of_week',
        'opens_at',
        'closes_at',
        'is_closed',
        'is_twenty_four_hours',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_closed' => 'boolean',
            'is_twenty_four_hours' => 'boolean',
        ];
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }
}
