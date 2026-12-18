<?php

namespace Tests\Feature;

use App\Models\Place;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PlaceDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_restaurant_filters_combine_keyword_category_location_and_budget(): void
    {
        $match = Place::factory()->create(['type' => 'restaurant', 'name' => 'Nasi Place', 'category' => 'Malaysian', 'area' => 'Central KL', 'price_level' => 2]);
        Place::factory()->create(['type' => 'restaurant', 'name' => 'Nasi Premium', 'category' => 'Malaysian', 'area' => 'Central KL', 'price_level' => 4]);
        Place::factory()->create(['type' => 'restaurant', 'name' => 'Nasi Outside', 'category' => 'Malaysian', 'area' => 'Other', 'price_level' => 1]);
        Place::factory()->create(['type' => 'attraction', 'name' => 'Nasi Attraction', 'category' => 'Malaysian', 'area' => 'Central KL', 'price_level' => 1]);

        $this->get('/restaurants?q=Nasi&category=Malaysian&location=Central&budget=2')
            ->assertOk()
            ->assertViewHas('places', fn (LengthAwarePaginator $places): bool => $places->modelKeys() === [$match->id]);
    }

    public function test_zero_keyword_is_treated_as_a_search_term(): void
    {
        $match = Place::factory()->create(['type' => 'attraction', 'name' => 'Tower 0', 'category' => 'Landmark', 'area' => 'Central', 'description' => 'A tower']);
        Place::factory()->create(['type' => 'attraction', 'name' => 'Garden', 'category' => 'Park', 'area' => 'Central', 'description' => 'A garden']);

        $this->get('/attractions?q=0')
            ->assertOk()
            ->assertViewHas('places', fn (LengthAwarePaginator $places): bool => $places->modelKeys() === [$match->id]);
    }

    public function test_default_attraction_list_paginates_in_stable_rating_and_id_order(): void
    {
        $attractions = Place::factory()->count(10)->create(['type' => 'attraction', 'rating' => 4.5]);
        Place::factory()->create(['type' => 'restaurant', 'rating' => 5]);

        $this->get(route('places.attractions'))->assertOk()
            ->assertViewHas('places', fn (LengthAwarePaginator $places): bool => $places->currentPage() === 1
                && $places->lastPage() === 2
                && $places->modelKeys() === $attractions->take(9)->modelKeys());
        $this->get(route('places.attractions', ['page' => 2]))->assertOk()
            ->assertViewHas('places', fn (LengthAwarePaginator $places): bool => $places->currentPage() === 2
                && $places->modelKeys() === [$attractions->last()->id]);
    }

    public function test_attraction_filter_pagination_retains_the_search_keyword(): void
    {
        $attractions = Place::factory()->count(10)->create(['type' => 'attraction', 'name' => 'Gallery Attraction', 'rating' => 4.5]);

        $this->get(route('places.attractions', ['q' => 'Gallery', 'page' => 2]))->assertOk()
            ->assertSee('q=Gallery', false)
            ->assertViewHas('places', fn (LengthAwarePaginator $places): bool => $places->currentPage() === 2
                && $places->modelKeys() === [$attractions->last()->id]);
    }

    public function test_attraction_filters_combine_keyword_category_location_and_budget(): void
    {
        $match = Place::factory()->create(['type' => 'attraction', 'name' => 'Heritage Gallery', 'category' => 'Culture', 'area' => 'Central KL', 'price_level' => 2]);
        Place::factory()->create(['type' => 'attraction', 'name' => 'Heritage Premium', 'category' => 'Culture', 'area' => 'Central KL', 'price_level' => 4]);
        Place::factory()->create(['type' => 'attraction', 'name' => 'Heritage Outside', 'category' => 'Culture', 'area' => 'Other', 'price_level' => 1]);
        Place::factory()->create(['type' => 'restaurant', 'name' => 'Heritage Restaurant', 'category' => 'Culture', 'area' => 'Central KL', 'price_level' => 1]);

        $this->get(route('places.attractions', ['q' => 'Heritage', 'category' => 'Culture', 'location' => 'Central', 'budget' => 2]))
            ->assertOk()
            ->assertViewHas('places', fn (LengthAwarePaginator $places): bool => $places->modelKeys() === [$match->id]);
    }

    public function test_attraction_search_explains_when_no_places_match(): void
    {
        Place::factory()->create(['type' => 'attraction', 'name' => 'Batu Caves']);

        $this->get(route('places.attractions', ['q' => 'No Match']))->assertOk()
            ->assertSee('0 places found')
            ->assertSee('No places matched those filters. Try changing your search.');
    }

    public function test_invalid_attraction_search_returns_feedback_instead_of_a_server_error(): void
    {
        $this->followingRedirects()->get('/attractions?q%5B%5D=test&location=Central')
            ->assertOk()
            ->assertSee('Please enter a valid search term of up to 120 characters.')
            ->assertSee('value="Central"', false);
    }

    public function test_invalid_attraction_filters_are_rejected(): void
    {
        foreach ([
            '/attractions?category%5B%5D=park' => 'category',
            '/attractions?location%5B%5D=Central' => 'location',
            '/attractions?budget=wrong' => 'budget',
            '/attractions?budget=5' => 'budget',
            '/attractions?q='.str_repeat('a', 121) => 'q',
        ] as $url => $field) {
            $this->get($url)->assertRedirect(route('places.attractions'))->assertSessionHasErrors($field);
        }
    }

    public function test_clear_attraction_filters_keeps_the_search_keyword(): void
    {
        Place::factory()->create(['type' => 'attraction', 'name' => 'Batu Cave', 'category' => 'Nature']);
        Place::factory()->create(['type' => 'attraction', 'name' => 'Batu Tower', 'category' => 'Landmark']);

        $this->get('/attractions?q=Batu&category=Nature&location=Central&budget=2')
            ->assertOk()
            ->assertSee('Clear filters')
            ->assertSee('href="'.route('places.attractions', ['q' => 'Batu']).'"', false);

        $this->get(route('places.attractions', ['q' => 'Batu']))
            ->assertOk()
            ->assertSee('Batu Cave')
            ->assertSee('Batu Tower');
    }

    public function test_clear_attraction_filters_without_keyword_returns_to_default_list(): void
    {
        $this->get('/attractions?category=Nature')->assertOk()
            ->assertSee('Clear filters')
            ->assertSee('href="'.route('places.attractions').'"', false);
    }

    public function test_clear_attraction_filters_preserves_zero_as_a_keyword(): void
    {
        $this->get('/attractions?q=0&category=Nature')->assertOk()
            ->assertSee('href="'.route('places.attractions', ['q' => '0']).'"', false);
    }

    public function test_attraction_retrieval_failure_shows_an_error_instead_of_empty_results(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This failure injection uses the isolated SQLite test database.');
        }

        Schema::drop('places');

        $this->get('/attractions?q=Batu')->assertOk()
            ->assertSee('Unable to load attractions. Please try again.')
            ->assertDontSee('No places matched those filters')
            ->assertDontSee('0 places found');
    }
}
