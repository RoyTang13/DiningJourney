<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use App\Services\PersonalTripCandidates;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PDOException;
use Tests\TestCase;

class PersonalTripTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_generate_or_save_a_trip(): void
    {
        $this->get(route('personal-trip.index'))->assertRedirect(route('login'));
        $this->post(route('personal-trip.add'), ['places' => [1]])->assertRedirect(route('login'));
    }

    public function test_preference_and_missing_maps_configuration_are_explained(): void
    {
        config(['services.google_maps.browser_key' => null]);
        $user = User::factory()->create(['travel_interests' => []]);
        $this->actingAs($user)->get(route('personal-trip.index'))->assertSee('Save at least one travel interest');
        $user->update(['travel_interests' => ['culture']]);
        Place::factory()->create(['type' => 'attraction', 'tags' => ['culture']]);
        $this->get(route('personal-trip.index'))->assertSee('Google Maps is not configured');
    }

    public function test_trip_page_explains_when_candidate_retrieval_fails(): void
    {
        $user = User::factory()->create(['travel_interests' => ['culture']]);
        $this->app->instance(PersonalTripCandidates::class, new class extends PersonalTripCandidates
        {
            public function find(array $interests, ?int $budget): Collection
            {
                throw new QueryException('sqlite', 'select * from "places"', [], new PDOException('Simulated candidate failure'));
            }
        });

        $this->actingAs($user)->get(route('personal-trip.index'))
            ->assertOk()
            ->assertSee('Unable to load trip attractions. Please try again.')
            ->assertDontSee('No suitable attractions with locations match your interests and budget.');
    }

    public function test_candidates_match_interests_locations_and_optional_budget(): void
    {
        config(['services.google_maps.browser_key' => 'test-browser-key', 'services.google_maps.map_id' => 'test-map-id']);
        $user = User::factory()->create(['travel_interests' => ['culture']]);
        Place::factory()->create(['type' => 'attraction', 'name' => 'Suitable Garden', 'tags' => ['culture'], 'price_level' => 2, 'latitude' => 0, 'longitude' => 0]);
        Place::factory()->create(['type' => 'attraction', 'name' => 'Expensive Place', 'tags' => ['culture'], 'price_level' => 4]);
        Place::factory()->create(['type' => 'attraction', 'name' => 'Unknown Location', 'tags' => ['culture'], 'latitude' => null]);
        Place::factory()->create(['type' => 'attraction', 'name' => 'Different Interest', 'tags' => ['outdoor']]);
        Place::factory()->create(['type' => 'restaurant', 'name' => 'Unrelated Restaurant Place', 'tags' => ['culture'], 'price_level' => 1]);

        $this->actingAs($user)->get(route('personal-trip.index', ['budget' => 2]))->assertOk()
            ->assertSee('Suitable Garden')->assertDontSee('Expensive Place')->assertDontSee('Unknown Location')
            ->assertDontSee('Different Interest')->assertDontSee('Unrelated Restaurant Place')
            ->assertSee('data-personal-trip', false)
            ->assertSee('data-trip-use-location', false)
            ->assertSee('data-trip-route-actions', false)
            ->assertSee('class="trip-stop-image"', false);
        $this->get(route('personal-trip.index'))->assertOk()
            ->assertSee('data-trip-map', false)
            ->assertSee('data-map-id="test-map-id"', false)
            ->assertSee('Your route will appear here');
        $this->get(route('personal-trip.index', ['budget' => 8]))->assertSessionHasErrors('budget');
    }

    public function test_trip_addition_preserves_existing_list_and_suggested_order_without_duplicates(): void
    {
        config(['personal_trip.max_attractions' => 3]);
        $user = User::factory()->create();
        $existing = Place::factory()->create(['type' => 'attraction', 'name' => 'Existing']);
        $first = Place::factory()->create(['type' => 'attraction', 'name' => 'First']);
        $second = Place::factory()->create(['type' => 'attraction', 'name' => 'Second']);
        $user->selectedAttractions()->attach($existing);

        $this->actingAs($user)->post(route('personal-trip.add'), ['places' => [$second->id, $existing->id, $first->id]])
            ->assertRedirect(route('selected-attractions.index'));
        $this->get(route('selected-attractions.index'))->assertSeeInOrder(['Existing', 'Second', 'First']);
        $this->assertDatabaseCount('selected_attractions', 3);
        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $second->id, 'visit_order' => 2]);
    }

    public function test_candidate_pool_and_maximum_are_configurable(): void
    {
        config(['services.google_maps.browser_key' => 'test-browser-key', 'personal_trip.max_attractions' => 2, 'personal_trip.candidate_limit' => 3]);
        $user = User::factory()->create(['travel_interests' => ['culture']]);
        foreach (['A', 'B', 'C', 'D'] as $index => $name) {
            Place::factory()->create(['type' => 'attraction', 'name' => 'Candidate '.$name, 'tags' => ['culture'], 'rating' => 5 - $index]);
        }

        $this->actingAs($user)->get(route('personal-trip.index'))->assertOk()
            ->assertSee('data-max="2"', false)->assertSee('Candidate A')->assertSee('Candidate C')
            ->assertDontSee('Candidate D')->assertSee('candidate pool is limited');
    }

    public function test_trip_addition_rejects_duplicates_restaurants_and_exceeding_configured_limit(): void
    {
        config(['personal_trip.max_attractions' => 2]);
        $user = User::factory()->create();
        $places = Place::factory()->count(3)->create(['type' => 'attraction']);
        $restaurant = Place::factory()->create(['type' => 'restaurant']);
        $this->actingAs($user);
        $this->post(route('personal-trip.add'), ['places' => [$places[0]->id, $places[0]->id]])->assertSessionHasErrors();
        $this->post(route('personal-trip.add'), ['places' => [$places[0]->id, $restaurant->id]])->assertSessionHasErrors();
        $this->post(route('personal-trip.add'), ['places' => $places->modelKeys()])->assertSessionHasErrors();
        $this->assertDatabaseCount('selected_attractions', 0);
    }

    public function test_trip_addition_failure_rolls_back_existing_and_new_items(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This failure injection uses an SQLite trigger.');
        }
        $user = User::factory()->create();
        $existing = Place::factory()->create(['type' => 'attraction']);
        $new = Place::factory()->create(['type' => 'attraction']);
        $user->selectedAttractions()->attach($existing);
        DB::unprepared("CREATE TRIGGER fail_trip_insert BEFORE INSERT ON selected_attractions BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");

        $this->actingAs($user)->from(route('personal-trip.index'))->post(route('personal-trip.add'), ['places' => [$new->id]])
            ->assertSessionHasErrors('places');
        $this->assertDatabaseHas('selected_attractions', ['user_id' => $user->id, 'place_id' => $existing->id, 'visit_order' => null]);
        $this->assertDatabaseMissing('selected_attractions', ['user_id' => $user->id, 'place_id' => $new->id]);
    }
}
