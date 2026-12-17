<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantComparisonAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_restaurant_comparison_and_see_login_prompt(): void
    {
        $places = Place::factory()->count(2)->create(['type' => 'restaurant']);

        $this->get(route('places.compare', ['places' => $places->modelKeys()]))->assertRedirect(route('login'));
        $this->get(route('places.restaurants'))->assertOk()
            ->assertSee('Log in to compare restaurants')
            ->assertDontSee('Compare selected');
    }

    public function test_authenticated_users_can_select_and_compare_restaurants(): void
    {
        $places = Place::factory()->count(2)->create(['type' => 'restaurant']);

        $this->actingAs(User::factory()->create())->get(route('places.restaurants'))
            ->assertOk()->assertSee('Compare selected');
        $this->get(route('places.compare', ['places' => $places->modelKeys()]))
            ->assertOk()->assertSee($places[0]->name)->assertSee($places[1]->name);
    }
}
