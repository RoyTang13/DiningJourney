<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use App\Services\PlaceDiscoveryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PDOException;
use Tests\TestCase;

class SystemQualityTest extends TestCase
{
    use RefreshDatabase;

    public function test_restaurant_filters_reject_invalid_input_with_clear_feedback(): void
    {
        $this->followingRedirects()->get(route('places.restaurants', [
            'q' => ['not-a-string'],
            'budget' => 9,
        ]))->assertOk()
            ->assertSee('Please enter a valid search term of up to 120 characters.');
    }

    public function test_authenticated_navigation_makes_the_personal_trip_tool_easy_to_find(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('home'))->assertOk()
            ->assertSee(route('personal-trip.index'), false)
            ->assertSee('Plan a trip');
    }

    public function test_personal_trip_explains_its_three_steps_before_generation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('personal-trip.index'))->assertOk()
            ->assertSee('aria-label="How to plan your trip"', false)
            ->assertSeeInOrder([
                'Choose your interests',
                'Personalize your suggestions.',
                'Set a starting point',
                'Enter a place or use your current location.',
                'Review your route',
                'Explore the map and save your stops.',
            ])
            ->assertSee('Update travel interests');
    }

    public function test_restaurant_listing_shows_a_clear_retry_message_when_data_cannot_be_loaded(): void
    {
        $this->app->instance(PlaceDiscoveryService::class, new class extends PlaceDiscoveryService
        {
            public function search(string $type, array $filters, ?User $user = null): Builder
            {
                throw new QueryException('sqlite', 'select * from places', [], new PDOException('Database unavailable'));
            }
        });

        $this->get(route('places.restaurants'))->assertOk()
            ->assertSee('Unable to load restaurants. Please try again.');
    }

    public function test_profile_photo_rejects_an_image_with_an_unsafe_filename_extension(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('profile.photo'), [
            'photo' => UploadedFile::fake()->image('avatar.php', 512, 512),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('photo');

        $this->assertNull($user->fresh()->profile_photo_path);
        $this->assertSame([], Storage::disk('public')->allFiles("profile-photos/{$user->id}"));
    }

    public function test_listings_include_the_current_users_favourite_status_without_loading_favourites_in_the_view(): void
    {
        $user = User::factory()->create();
        $favourite = Place::factory()->create(['type' => 'attraction']);
        $notFavourite = Place::factory()->create(['type' => 'attraction']);
        $user->favoritePlaces()->attach($favourite);

        $this->actingAs($user)->get(route('places.attractions'))->assertOk()
            ->assertViewHas('places', function (LengthAwarePaginator $places) use ($favourite, $notFavourite): bool {
                return (bool) $places->firstWhere('id', $favourite->id)?->is_favorited
                    && ! $places->firstWhere('id', $notFavourite->id)?->is_favorited;
            });
    }

    public function test_login_attempts_show_a_helpful_rate_limit_message_after_five_tries(): void
    {
        $user = User::factory()->create(['email' => 'throttled-login@example.test']);

        foreach (range(1, 5) as $attempt) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'incorrect-password',
            ])->assertRedirect(route('login'));
        }

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Too many attempts. Please wait a minute before trying again.']);
    }

    public function test_password_reset_requests_show_a_helpful_rate_limit_message_after_five_tries(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'throttled-reset@example.test']);

        foreach (range(1, 5) as $attempt) {
            $this->from(route('password.request'))->post(route('password.email'), [
                'email' => $user->email,
            ])->assertRedirect(route('password.request'));
        }

        $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
        ])->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['email' => 'Too many attempts. Please wait a minute before trying again.']);
    }

    public function test_credential_throttles_handle_an_invalid_email_shape_without_breaking_the_form(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => ['not-an-email'],
                'password' => 'incorrect-password',
            ])->assertRedirect(route('login'));
        }

        $this->followingRedirects()->from(route('login'))->post(route('login.store'), [
            'email' => ['not-an-email'],
            'password' => 'incorrect-password',
        ])->assertOk()
            ->assertSee('Too many attempts. Please wait a minute before trying again.');
    }
}
