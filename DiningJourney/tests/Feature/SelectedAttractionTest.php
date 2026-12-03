<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelectedAttractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_manage_selected_attractions(): void
    {
        $place = Place::factory()->create(['type' => 'attraction']);

        $this->get(route('selected-attractions.index'))->assertRedirect(route('login'));
        $this->post(route('selected-attractions.store', $place))->assertRedirect(route('login'));
        $this->delete(route('selected-attractions.destroy', $place))->assertRedirect(route('login'));
    }

    public function test_user_can_add_and_remove_an_attraction_without_duplicate_records(): void
    {
        $user = User::factory()->create();
        $place = Place::factory()->create(['type' => 'attraction', 'name' => 'City Garden']);

        $this->actingAs($user)->get(route('selected-attractions.index'))->assertOk()->assertSee('Your attraction list is empty');
        $this->post(route('selected-attractions.store', $place))->assertRedirect();
        $this->post(route('selected-attractions.store', $place))->assertSessionHas('status', 'This attraction is already in your list.');
        $this->assertDatabaseCount('selected_attractions', 1);
        $this->get(route('selected-attractions.index'))->assertOk()->assertSee('City Garden');
        $this->delete(route('selected-attractions.destroy', $place))->assertRedirect();
        $this->assertDatabaseMissing('selected_attractions', ['user_id' => $user->id, 'place_id' => $place->id]);
    }

    public function test_restaurants_are_rejected_and_favourites_are_separate(): void
    {
        $user = User::factory()->create();
        $attraction = Place::factory()->create(['type' => 'attraction', 'name' => 'Favourite Attraction']);
        $restaurant = Place::factory()->create(['type' => 'restaurant']);
        $user->favoritePlaces()->attach($attraction);

        $this->actingAs($user)->post(route('selected-attractions.store', $restaurant))->assertNotFound();
        $this->get(route('selected-attractions.index'))->assertDontSee('Favourite Attraction');
        $this->assertDatabaseCount('selected_attractions', 0);
    }

    public function test_user_cannot_remove_another_users_selected_attraction(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $place = Place::factory()->create(['type' => 'attraction']);
        $owner->selectedAttractions()->attach($place);

        $this->actingAs($other)->delete(route('selected-attractions.destroy', $place))->assertNotFound();
        $this->assertDatabaseHas('selected_attractions', ['user_id' => $owner->id, 'place_id' => $place->id]);
    }
}
