<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

#[Fillable([
    'name', 'email', 'password', 'travel_interests', 'dining_interests', 'dining_location', 'budget',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Retrieve the user required by the login controller's getUser(email) step.
     */
    public static function getUser(string $email): ?self
    {
        return static::query()->where('email', $email)->first();
    }

    /**
     * Create the account required by the registration controller's createUser step.
     *
     * @param  array{name: string, email: string, password: string}  $userDetails
     */
    public static function createUser(array $userDetails): self
    {
        $userDetails['password'] = Hash::make($userDetails['password']);

        return static::query()->create($userDetails);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'travel_interests' => 'array',
            'dining_interests' => 'array',
            'budget' => 'integer',
        ];
    }

    public function favoritePlaces(): BelongsToMany
    {
        return $this->belongsToMany(Place::class, 'favorites')->withTimestamps();
    }

    public function selectedAttractions(): BelongsToMany
    {
        return $this->belongsToMany(Place::class, 'selected_attractions')->withPivot('visit_order')->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }
}
