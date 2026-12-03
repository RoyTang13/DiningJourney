<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SignatureDishTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_dishes_and_visitors_see_them(): void
    {
        $restaurant = Place::factory()->create(['type' => 'restaurant']);
        $this->actingAs(User::factory()->create(['is_admin' => true]))->post(route('admin.dishes.store', $restaurant->id), ['name' => 'Example dish', 'price' => '12.50'])->assertRedirect();
        $dish = $restaurant->signatureDishes()->firstOrFail();
        $this->get(route('places.show', $restaurant))->assertOk()->assertSee('Example dish')->assertSee('RM 12.50');
        $this->put(route('admin.dishes.update', [$restaurant->id, $dish->id]), ['name' => 'Updated dish'])->assertRedirect();
        $this->assertDatabaseHas('restaurant_signature_dishes', ['id' => $dish->id, 'name' => 'Updated dish', 'price' => null]);
        $this->delete(route('admin.dishes.destroy', [$restaurant->id, $dish->id]))->assertRedirect();
        $this->get(route('places.show', $restaurant))->assertOk()->assertSee('No signature dishes available.');
    }

    public function test_dish_management_requires_admin_and_restaurant_scope(): void
    {
        $restaurant = Place::factory()->create(['type' => 'restaurant']);
        $other = Place::factory()->create(['type' => 'restaurant']);
        $attraction = Place::factory()->create(['type' => 'attraction']);
        $dish = $other->signatureDishes()->create(['name' => 'Other dish']);
        $url = route('admin.dishes.store', $restaurant->id);
        $this->post($url, ['name' => 'Dish'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post($url, ['name' => 'Dish'])->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('admin.dishes.store', $attraction->id), ['name' => 'Dish'])->assertNotFound();
        $this->delete(route('admin.dishes.destroy', [$restaurant->id, $dish->id]))->assertNotFound();
        $this->assertDatabaseHas('restaurant_signature_dishes', ['id' => $dish->id]);
    }

    public function test_invalid_dish_data_is_rejected(): void
    {
        $restaurant = Place::factory()->create(['type' => 'restaurant']);
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post(route('admin.dishes.store', $restaurant->id), ['name' => '', 'price' => '-2', 'source_url' => 'bad'])
            ->assertSessionHasErrors(['name', 'price', 'source_url']);
        $this->assertDatabaseCount('restaurant_signature_dishes', 0);
    }
}
