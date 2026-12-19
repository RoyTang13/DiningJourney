<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SelectedAttractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_manage_selected_attractions(): void
    {
        $place = Place::factory()->create(['type' => 'attraction']);

        $this->get(route('selected-attractions.index'))->assertRedirect(route('login'));
        $this->get(route('selected-attractions.map'))->assertRedirect(route('login'));
        $this->post(route('selected-attractions.store', $place))->assertRedirect(route('login'));
        $this->delete(route('selected-attractions.destroy', $place))->assertRedirect(route('login'));
    }

    public function test_map_shows_only_own_attractions_in_saved_order_and_handles_missing_coordinates(): void
    {
        config(['services.google_maps.browser_key' => 'browser-key']);
        $user = User::factory()->create();
        $other = User::factory()->create();
        $first = Place::factory()->create(['type' => 'attraction', 'name' => 'First place', 'latitude' => 0, 'longitude' => 0]);
        $second = Place::factory()->create(['type' => 'attraction', 'name' => 'Second place', 'latitude' => null, 'longitude' => null]);
        $private = Place::factory()->create(['type' => 'attraction', 'name' => 'Someone else private place']);
        $user->selectedAttractions()->attach($first->id, ['visit_order' => 1]);
        $user->selectedAttractions()->attach($second->id, ['visit_order' => 2]);
        $other->selectedAttractions()->attach($private);

        $this->actingAs($user)->get(route('selected-attractions.map'))->assertOk()
            ->assertSeeInOrder(['First place', 'Second place'])
            ->assertSee('location unavailable')
            ->assertSee('data-complete="0"', false)
            ->assertSee('data-attraction-map', false)
            ->assertSee('data-route-actions', false)
            ->assertSee('class="map-stop-image"', false)
            ->assertDontSee('Someone else private place');
    }

    public function test_map_explains_missing_configuration_and_empty_list(): void
    {
        config(['services.google_maps.browser_key' => null]);
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('selected-attractions.map'))->assertOk()->assertSee('Your attraction list is empty');
        $user->selectedAttractions()->attach(Place::factory()->create(['type' => 'attraction']));
        $this->get(route('selected-attractions.map'))->assertOk()->assertSee('Google Maps is not configured')->assertDontSee('data-attraction-map', false);
    }

    public function test_map_reports_list_retrieval_failure(): void
    {
        $user = User::factory()->create();
        Schema::drop('selected_attractions');
        $this->actingAs($user)->get(route('selected-attractions.map'))->assertOk()
            ->assertSee('Unable to load your attraction list')->assertDontSee('Your attraction list is empty');
    }

    public function test_user_can_add_and_remove_an_attraction_without_duplicate_records(): void
    {
        $user = User::factory()->create();
        $place = Place::factory()->create(['type' => 'attraction', 'name' => 'City Garden']);

        $this->actingAs($user)->get(route('selected-attractions.index'))->assertOk()->assertSee('Your attraction list is empty');
        $this->post(route('selected-attractions.store', $place))->assertRedirect();
        $this->post(route('selected-attractions.store', $place))->assertSessionHas('status', 'This attraction is already in your list.');
        $this->assertDatabaseCount('selected_attractions', 1);
        $this->get(route('selected-attractions.index'))->assertOk()
            ->assertSee('City Garden')
            ->assertSee('journey-count', false)
            ->assertSee('Remove from list')
            ->assertSee('Generate my route')
            ->assertSee('data-start-route-cta', false);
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

    public function test_authenticated_user_can_add_an_attraction_from_search_results(): void
    {
        $user = User::factory()->create();
        $attraction = Place::factory()->create(['type' => 'attraction', 'name' => 'City Garden']);

        $this->actingAs($user)->get(route('places.attractions', ['q' => 'City Garden']))
            ->assertOk()
            ->assertSee('Add to attraction list')
            ->assertSee('action="'.route('selected-attractions.store', $attraction).'"', false);

        $this->from(route('places.attractions', ['q' => 'City Garden']))
            ->post(route('selected-attractions.store', $attraction))
            ->assertRedirect(route('places.attractions', ['q' => 'City Garden']))
            ->assertSessionHas('status', 'Attraction added to your list.');

        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $attraction->id]);
    }

    public function test_add_to_attraction_list_is_not_shown_to_guests_or_on_restaurant_results(): void
    {
        Place::factory()->create(['type' => 'attraction']);
        Place::factory()->create(['type' => 'restaurant']);

        $this->get(route('places.attractions'))->assertOk()->assertDontSee('Add to attraction list');
        $this->actingAs(User::factory()->create())
            ->get(route('places.restaurants'))->assertOk()->assertDontSee('Add to attraction list');
    }

    public function test_attraction_recommendations_allow_users_to_add_places_to_their_list(): void
    {
        $user = User::factory()->create();
        $place = Place::factory()->create(['type' => 'attraction', 'name' => 'Recommended Garden']);

        $this->actingAs($user)->get(route('recommendations.index', ['type' => 'attraction']))
            ->assertOk()->assertSee('Recommended Garden')->assertSee('action="'.route('selected-attractions.store', $place).'"', false);

        $this->from(route('recommendations.index', ['type' => 'attraction']))
            ->post(route('selected-attractions.store', $place))
            ->assertRedirect(route('recommendations.index', ['type' => 'attraction']))
            ->assertSessionHas('status', 'Attraction added to your list.');
        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $place->id]);
    }

    public function test_selected_attraction_list_does_not_show_another_users_attractions(): void
    {
        $owner = User::factory()->create();
        $attraction = Place::factory()->create(['type' => 'attraction', 'name' => 'Private Garden']);
        $owner->selectedAttractions()->attach($attraction);

        $this->actingAs(User::factory()->create())->get(route('selected-attractions.index'))
            ->assertOk()
            ->assertSee('Your attraction list is empty')
            ->assertDontSee('Private Garden');
    }

    public function test_visiting_order_can_be_saved_and_new_attractions_follow_it(): void
    {
        $user = User::factory()->create();
        $alpha = Place::factory()->create(['type' => 'attraction', 'name' => 'Alpha']);
        $beta = Place::factory()->create(['type' => 'attraction', 'name' => 'Beta']);
        $new = Place::factory()->create(['type' => 'attraction', 'name' => 'Aardvark']);
        $user->selectedAttractions()->attach([$alpha->id, $beta->id]);

        $this->actingAs($user)->get(route('selected-attractions.order.edit'))->assertOk()->assertSeeInOrder(['Alpha', 'Beta']);
        $this->put(route('selected-attractions.order.update'), ['order' => [$alpha->id => 2, $beta->id => 1]])
            ->assertRedirect(route('selected-attractions.index'))
            ->assertSessionHas('status', 'Visiting order updated.');
        $this->post(route('selected-attractions.store', $new))->assertRedirect();
        $this->get(route('selected-attractions.index'))->assertOk()->assertSeeInOrder(['Beta', 'Alpha', 'Aardvark']);

        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $alpha->id, 'visit_order' => 2]);
        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $beta->id, 'visit_order' => 1]);
    }

    public function test_visiting_order_rejects_duplicates_and_out_of_range_positions(): void
    {
        $user = User::factory()->create();
        $places = Place::factory()->count(2)->create(['type' => 'attraction']);
        $user->selectedAttractions()->attach($places->modelKeys());
        $this->actingAs($user);

        $this->put(route('selected-attractions.order.update'), ['order' => [$places[0]->id => 1, $places[1]->id => 1]])->assertSessionHasErrors();
        $this->put(route('selected-attractions.order.update'), ['order' => [$places[0]->id => 1, $places[1]->id => 3]])->assertSessionHasErrors();

        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $places[0]->id, 'visit_order' => null]);
        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $places[1]->id, 'visit_order' => null]);
    }

    public function test_visiting_order_rejects_missing_or_other_users_attractions(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $places = Place::factory()->count(3)->create(['type' => 'attraction']);
        $user->selectedAttractions()->attach([$places[0]->id, $places[1]->id]);
        $other->selectedAttractions()->attach($places[2]->id, ['visit_order' => 1]);
        $this->actingAs($user);

        $this->put(route('selected-attractions.order.update'), ['order' => [$places[0]->id => 1]])->assertSessionHasErrors();
        $this->put(route('selected-attractions.order.update'), ['order' => [$places[0]->id => 1, $places[2]->id => 2]])->assertSessionHasErrors();

        $this->assertDatabaseHas('selected_attractions', ['user_id' => $other->id, 'place_id' => $places[2]->id, 'visit_order' => 1]);
        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $places[0]->id, 'visit_order' => null]);
    }

    public function test_guests_cannot_view_or_change_visiting_order(): void
    {
        $this->get(route('selected-attractions.order.edit'))->assertRedirect(route('login'));
        $this->put(route('selected-attractions.order.update'), ['order' => [1 => 1]])->assertRedirect(route('login'));
    }

    public function test_reordering_shared_attractions_does_not_change_another_users_order(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $places = Place::factory()->count(2)->create(['type' => 'attraction']);
        $user->selectedAttractions()->attach($places->modelKeys());
        $other->selectedAttractions()->attach($places[0]->id, ['visit_order' => 1]);

        $this->actingAs($user)->put(route('selected-attractions.order.update'), ['order' => [$places[0]->id => 2, $places[1]->id => 1]])
            ->assertRedirect(route('selected-attractions.index'));

        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $places[0]->id, 'visit_order' => 2]);
        $this->assertDatabaseHas('selected_attractions', ['user_id' => $other->id, 'place_id' => $places[0]->id, 'visit_order' => 1]);
    }

    public function test_order_page_includes_attractions_from_all_list_pages(): void
    {
        $user = User::factory()->create();
        $places = Place::factory()->count(10)->create(['type' => 'attraction']);
        $user->selectedAttractions()->attach($places->modelKeys());

        $response = $this->actingAs($user)->get(route('selected-attractions.order.edit'))->assertOk();

        foreach ($places as $place) {
            $response->assertSee('name="order['.$place->id.']"', false);
        }
    }

    public function test_visiting_order_save_failure_rolls_back_changes_and_shows_an_error(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This failure injection uses an SQLite trigger.');
        }

        $user = User::factory()->create();
        $places = Place::factory()->count(2)->create(['type' => 'attraction']);
        $user->selectedAttractions()->attach($places->modelKeys());
        DB::unprepared("CREATE TRIGGER fail_visit_order BEFORE UPDATE OF visit_order ON selected_attractions WHEN NEW.visit_order = 2 BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");

        $this->actingAs($user)->from(route('selected-attractions.order.edit'))
            ->put(route('selected-attractions.order.update'), ['order' => [$places[0]->id => 1, $places[1]->id => 2]])
            ->assertRedirect(route('selected-attractions.order.edit'))
            ->assertSessionHasErrors(['order' => 'Unable to save your visiting order. Please try again.']);

        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $places[0]->id, 'visit_order' => null]);
        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $places[1]->id, 'visit_order' => null]);
    }

    public function test_list_retrieval_failure_is_shown_without_an_empty_list_message(): void
    {
        $user = User::factory()->create();
        Schema::drop('selected_attractions');

        $this->actingAs($user)->get(route('selected-attractions.index'))
            ->assertOk()
            ->assertSee('Unable to load your attraction list')
            ->assertDontSee('Your attraction list is empty');
    }

    public function test_order_retrieval_failure_is_shown_without_an_empty_list_message(): void
    {
        $user = User::factory()->create();
        Schema::drop('selected_attractions');

        $this->actingAs($user)->get(route('selected-attractions.order.edit'))
            ->assertOk()
            ->assertSee('Unable to load your attraction list')
            ->assertDontSee('Your attraction list is empty');
    }

    public function test_add_save_failure_shows_feedback(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This failure injection uses an SQLite trigger.');
        }

        $user = User::factory()->create();
        $place = Place::factory()->create(['type' => 'attraction']);
        DB::unprepared("CREATE TRIGGER fail_selected_attraction_add BEFORE INSERT ON selected_attractions BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");

        $this->actingAs($user)->from(route('places.attractions'))
            ->post(route('selected-attractions.store', $place))
            ->assertRedirect(route('places.attractions'))
            ->assertSessionHas('status', 'Unable to add this attraction. Please try again.');

        $this->assertDatabaseMissing('selected_attractions', ['user_id' => $user->id, 'place_id' => $place->id]);
    }

    public function test_remove_save_failure_shows_feedback(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This failure injection uses an SQLite trigger.');
        }

        $user = User::factory()->create();
        $place = Place::factory()->create(['type' => 'attraction']);
        $user->selectedAttractions()->attach($place);
        DB::unprepared("CREATE TRIGGER fail_selected_attraction_remove BEFORE DELETE ON selected_attractions BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");

        $this->actingAs($user)->from(route('selected-attractions.index'))
            ->delete(route('selected-attractions.destroy', $place))
            ->assertRedirect(route('selected-attractions.index'))
            ->assertSessionHas('status', 'Unable to remove this attraction. Please try again.');

        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $place->id]);
    }
}
