<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class FavoriteWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_list_or_toggle_favorites(): void
    {
        $place = Place::factory()->create();

        $this->get(route('favorites.index'))->assertRedirect(route('login'));
        $this->post(route('favorites.toggle', $place))->assertRedirect(route('login'));

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_favorite_list_is_scoped_to_the_current_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $ownPlace = Place::factory()->create(['name' => 'My Favourite Place']);
        $otherPlace = Place::factory()->create(['name' => 'Other Favourite Place']);
        $user->favoritePlaces()->attach($ownPlace);
        $otherUser->favoritePlaces()->attach($otherPlace);

        $this->actingAs($user)->get(route('favorites.index'))->assertOk()
            ->assertSee('My Favourite Place')
            ->assertDontSee('Other Favourite Place');
    }

    public function test_authenticated_user_can_favorite_a_place_without_a_redirect(): void
    {
        $user = User::factory()->create();
        $place = Place::factory()->create(['name' => 'Garden Favourite']);

        $this->actingAs($user)->postJson(route('favorites.toggle', $place))
            ->assertOk()
            ->assertExactJson([
                'message' => 'Added to your favourites.',
                'is_favorited' => true,
            ]);

        $this->assertDatabaseHas('favorites', ['user_id' => $user->id, 'place_id' => $place->id]);
    }

    public function test_authenticated_user_can_remove_a_favorite_without_a_redirect(): void
    {
        $user = User::factory()->create();
        $place = Place::factory()->create(['name' => 'Garden Favourite']);
        $user->favoritePlaces()->attach($place);

        $this->actingAs($user)->postJson(route('favorites.toggle', $place))
            ->assertOk()
            ->assertExactJson([
                'message' => 'Removed from your favourites.',
                'is_favorited' => false,
            ]);

        $this->assertDatabaseMissing('favorites', ['user_id' => $user->id, 'place_id' => $place->id]);
    }

    public function test_regular_favorite_form_still_redirects_with_feedback(): void
    {
        $user = User::factory()->create();
        $place = Place::factory()->create();

        $this->actingAs($user)->from(route('places.attractions'))
            ->post(route('favorites.toggle', $place))
            ->assertRedirect(route('places.attractions'))
            ->assertSessionHas('status', 'Added to your favourites.');

        $this->assertDatabaseHas('favorites', ['user_id' => $user->id, 'place_id' => $place->id]);
    }

    public function test_favorite_button_exposes_its_current_state_and_inline_feedback(): void
    {
        $user = User::factory()->create();
        $place = Place::factory()->create(['type' => 'attraction', 'name' => 'Garden Favourite']);

        $this->actingAs($user)->get(route('places.attractions'))
            ->assertOk()
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('data-favorite-feedback', false);

        $user->favoritePlaces()->attach($place);

        $this->get(route('places.attractions'))
            ->assertOk()
            ->assertSee('aria-pressed="true"', false);
    }

    public function test_favorite_list_paginates_in_stable_name_and_id_order(): void
    {
        $user = User::factory()->create();
        $places = Place::factory()->count(10)->create(['name' => 'Gallery Favourite']);
        $user->favoritePlaces()->attach($places->modelKeys());

        $this->actingAs($user)->get(route('favorites.index'))->assertOk()
            ->assertViewHas('places', fn (LengthAwarePaginator $favorites): bool => $favorites->currentPage() === 1
                && $favorites->lastPage() === 2
                && $favorites->modelKeys() === $places->take(9)->modelKeys());
        $this->get(route('favorites.index', ['page' => 2]))->assertOk()
            ->assertViewHas('places', fn (LengthAwarePaginator $favorites): bool => $favorites->currentPage() === 2
                && $favorites->modelKeys() === [$places->last()->id]);
    }
}
