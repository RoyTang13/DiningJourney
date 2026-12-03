<?php

namespace App\Models;

use Database\Factories\RestaurantSignatureDishFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantSignatureDish extends Model
{
    /** @use HasFactory<RestaurantSignatureDishFactory> */
    use HasFactory;

    protected $fillable = ['name', 'price', 'source_url'];

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }
}
