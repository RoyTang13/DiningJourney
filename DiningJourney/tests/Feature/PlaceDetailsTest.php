<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaceDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_attraction_details_show_directions_for_zero_coordinates(): void
    {
        $place = Place::factory()->create(['type' => 'attraction', 'latitude' => 0, 'longitude' => 0]);

        $this->get(route('places.show', $place))->assertOk()
            ->assertSee('destination=0,0', false)
            ->assertSee('Get directions');
    }

    public function test_attraction_details_explain_when_coordinates_are_unavailable(): void
    {
        foreach ([
            ['latitude' => null, 'longitude' => 101.7],
            ['latitude' => 91, 'longitude' => 101.7],
        ] as $coordinates) {
            $place = Place::factory()->create(['type' => 'attraction'] + $coordinates);

            $this->get(route('places.show', $place))->assertOk()
                ->assertSee('Directions are unavailable because this place has no valid location.')
                ->assertDontSee('Get directions');
        }
    }

    public function test_unknown_place_returns_not_found(): void
    {
        $this->get('/place/unknown-place')->assertNotFound();
    }

    public function test_attraction_details_ignore_invalid_gallery_entries_and_keep_the_primary_image(): void
    {
        $place = Place::factory()->create([
            'type' => 'attraction',
            'image_path' => '/images/primary-attraction.jpg',
            'photo_gallery' => [[
                'url' => 'javascript:alert(1)',
                'source_url' => 'https://example.test/photo-source',
            ]],
        ]);

        $this->get(route('places.show', $place))->assertOk()
            ->assertSee('src="/images/primary-attraction.jpg"', false)
            ->assertDontSee('Photo gallery');
    }

    public function test_saved_place_details_offer_to_remove_it_from_favourites(): void
    {
        $user = User::factory()->create();
        $place = Place::factory()->create(['type' => 'attraction']);
        $user->favoritePlaces()->attach($place);

        $this->actingAs($user)->get(route('places.show', $place))->assertOk()
            ->assertSee('Remove from favourites')
            ->assertDontSee('>Save to favourites<', false);
    }
}
