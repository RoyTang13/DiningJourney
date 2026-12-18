<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttractionReferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_attraction_details_render_researched_reference_links(): void
    {
        $place = Place::factory()->create([
            'type' => 'attraction',
            'tags' => ['city views', 'photography'],
            'photo_gallery' => [
                [
                    'url' => 'https://images.example.test/attraction-main.jpg',
                    'alt' => 'A main example attraction photo',
                    'credit' => 'Example photographer',
                    'source_url' => 'https://example.test/main-photo',
                    'license' => 'CC BY 4.0',
                    'license_url' => 'https://creativecommons.org/licenses/by/4.0/deed.en',
                ],
                [
                    'url' => 'https://images.example.test/attraction-gallery.jpg',
                    'alt' => 'An additional example attraction photo',
                    'credit' => 'Gallery photographer',
                    'source_url' => 'https://example.test/gallery-photo',
                    'license' => 'CC BY 4.0',
                    'license_url' => 'https://creativecommons.org/licenses/by/4.0/deed.en',
                ],
            ],
            'official_website' => 'https://example.com/official',
            'official_website_label' => 'Official website',
            'wikipedia_url' => 'https://en.wikipedia.org/wiki/Example',
            'tripadvisor_url' => 'https://www.tripadvisor.com/Attraction_Review-example',
        ]);

        $this->get(route('places.show', $place))->assertOk()
            ->assertSee('Good for')
            ->assertSee('City Views')
            ->assertSee('Plan with confidence')
            ->assertSee('rating and review count shown above are a TripAdvisor snapshot')
            ->assertSee('Official website')
            ->assertSee('Wikipedia')
            ->assertSee('TripAdvisor reviews')
            ->assertSee('Photo gallery')
            ->assertSee('See it from another angle')
            ->assertSee('Example photographer')
            ->assertSee('Gallery photographer')
            ->assertSee('https://images.example.test/attraction-main.jpg', false)
            ->assertSee('https://images.example.test/attraction-gallery.jpg', false)
            ->assertSee('https://creativecommons.org/licenses/by/4.0/deed.en', false)
            ->assertSee($place->official_website, false)
            ->assertSee($place->wikipedia_url, false)
            ->assertSee($place->tripadvisor_url, false);
    }

    public function test_attraction_seeder_replaces_the_sample_attraction_values_with_researched_records(): void
    {
        $this->seed();

        $this->assertDatabaseHas('places', [
            'slug' => 'petronas-twin-towers',
            'name' => 'PETRONAS Twin Towers',
            'official_website' => 'https://www.petronastwintowers.com.my/',
            'rating' => 4.4,
            'review_count' => 30779,
        ]);
        $this->assertDatabaseHas('places', [
            'slug' => 'batu-caves',
            'official_website_label' => 'Official tourism guide',
            'wikipedia_url' => 'https://en.wikipedia.org/wiki/Batu_Caves',
        ]);
        $this->assertDatabaseHas('places', [
            'slug' => 'kuala-lumpur-tower',
            'tripadvisor_url' => 'https://www.tripadvisor.com.my/Attraction_Review-g298570-d454880-Reviews-KL_Tower-Kuala_Lumpur_Wilayah_Persekutuan.html',
        ]);

        $petronas = Place::query()->where('slug', 'petronas-twin-towers')->firstOrFail();

        $this->assertCount(3, $petronas->galleryPhotos());
        $this->assertSame('Honzasoukup', $petronas->galleryPhotos()[0]['credit']);
        $this->assertSame('CC BY 3.0', $petronas->galleryPhotos()[0]['license']);
    }

    public function test_admin_can_save_reference_links_for_a_place(): void
    {
        $place = Place::factory()->create(['type' => 'attraction']);
        $admin = User::factory()->create(['is_admin' => true]);
        $references = [
            'official_website' => 'https://example.com/official',
            'official_website_label' => 'Official website',
            'wikipedia_url' => 'https://en.wikipedia.org/wiki/Example',
            'tripadvisor_url' => 'https://www.tripadvisor.com/Attraction_Review-example',
        ];

        $this->actingAs($admin)->put(route('admin.places.update', ['type' => 'attraction', 'place' => $place->id]), [
            'name' => $place->name,
            'slug' => $place->slug,
            'category' => $place->category,
            'area' => $place->area,
            'address' => $place->address,
            'description' => $place->description,
            'image_path' => $place->image_path,
            ...$references,
            'rating' => $place->rating,
            'review_count' => $place->review_count,
            'price_level' => $place->price_level,
            'tags' => implode(', ', $place->tags),
            'latitude' => $place->latitude,
            'longitude' => $place->longitude,
        ])->assertRedirect(route('admin.places.index', 'attraction'));

        $this->assertDatabaseHas('places', ['id' => $place->id] + $references);
    }
}
