<?php

namespace Tests\Feature;

use App\Models\Place;
use App\Models\RestaurantOperatingHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RestaurantOperatingHoursTest extends TestCase
{
    use RefreshDatabase;

    public function test_restaurant_is_open_during_a_regular_operating_period(): void
    {
        $restaurant = Place::factory()->create(['type' => 'restaurant']);
        RestaurantOperatingHour::factory()->for($restaurant)->create([
            'day_of_week' => 3,
            'opens_at' => '09:00:00',
            'closes_at' => '22:00:00',
        ]);

        $this->assertTrue($restaurant->isOpenAt(Carbon::parse('2026-12-10 12:00:00', 'Asia/Kuala_Lumpur')));
        $this->assertFalse($restaurant->isOpenAt(Carbon::parse('2026-12-10 22:00:00', 'Asia/Kuala_Lumpur')));
    }

    public function test_restaurant_handles_closed_unknown_multiple_and_twenty_four_hour_schedules(): void
    {
        $closedRestaurant = Place::factory()->create(['type' => 'restaurant']);
        RestaurantOperatingHour::factory()->for($closedRestaurant)->create([
            'day_of_week' => 3,
            'opens_at' => null,
            'closes_at' => null,
            'is_closed' => true,
        ]);

        $splitScheduleRestaurant = Place::factory()->create(['type' => 'restaurant']);
        RestaurantOperatingHour::factory()->for($splitScheduleRestaurant)->create([
            'day_of_week' => 3,
            'opens_at' => '09:00:00',
            'closes_at' => '12:00:00',
        ]);
        RestaurantOperatingHour::factory()->for($splitScheduleRestaurant)->create([
            'day_of_week' => 3,
            'opens_at' => '18:00:00',
            'closes_at' => '22:00:00',
        ]);

        $twentyFourHourRestaurant = Place::factory()->create(['type' => 'restaurant']);
        RestaurantOperatingHour::factory()->for($twentyFourHourRestaurant)->create([
            'day_of_week' => 3,
            'opens_at' => null,
            'closes_at' => null,
            'is_twenty_four_hours' => true,
        ]);

        $thursdayMorning = Carbon::parse('2026-12-10 10:00:00', 'Asia/Kuala_Lumpur');
        $thursdayAfternoon = Carbon::parse('2026-12-10 15:00:00', 'Asia/Kuala_Lumpur');

        $this->assertFalse($closedRestaurant->isOpenAt($thursdayMorning));
        $this->assertFalse(Place::factory()->create(['type' => 'restaurant'])->isOpenAt($thursdayMorning));
        $this->assertTrue($splitScheduleRestaurant->isOpenAt($thursdayMorning));
        $this->assertFalse($splitScheduleRestaurant->isOpenAt($thursdayAfternoon));
        $this->assertTrue($twentyFourHourRestaurant->isOpenAt($thursdayAfternoon));
    }

    public function test_restaurant_handles_overnight_operating_periods_on_both_days(): void
    {
        $restaurant = Place::factory()->create(['type' => 'restaurant']);
        RestaurantOperatingHour::factory()->for($restaurant)->create([
            'day_of_week' => 3,
            'opens_at' => '20:00:00',
            'closes_at' => '02:00:00',
        ]);

        $this->assertTrue($restaurant->isOpenAt(Carbon::parse('2026-12-10 21:00:00', 'Asia/Kuala_Lumpur')));
        $this->assertTrue($restaurant->isOpenAt(Carbon::parse('2026-12-11 01:00:00', 'Asia/Kuala_Lumpur')));
        $this->assertFalse($restaurant->isOpenAt(Carbon::parse('2026-12-11 02:00:00', 'Asia/Kuala_Lumpur')));
    }

    public function test_restaurant_recommendations_reject_past_dining_times(): void
    {
        $user = User::factory()->create();
        $this->travelTo(Carbon::parse('2026-12-03 12:00:00', 'Asia/Kuala_Lumpur'));

        $this->actingAs($user)
            ->from(route('recommendations.index', ['type' => 'restaurant']))
            ->post(route('recommendations.restaurants.generate'), [
                'intended_dining_at' => '2026-12-03T12:00',
            ])
            ->assertRedirect(route('recommendations.index', ['type' => 'restaurant']))
            ->assertSessionHasErrors(['intended_dining_at' => 'Choose a future dining date and time.']);

        $this->travelBack();
    }

    public function test_restaurant_recommendations_require_authentication_and_do_not_relax_a_budget(): void
    {
        $this->travelTo(Carbon::parse('2026-12-03 12:00:00', 'Asia/Kuala_Lumpur'));
        $this->post(route('recommendations.restaurants.generate'), [
            'intended_dining_at' => '2026-12-10T19:00',
        ])->assertRedirect(route('login'));

        $user = User::factory()->create(['budget' => 2]);
        $withinBudget = Place::factory()->create(['type' => 'restaurant', 'name' => 'Within Budget', 'price_level' => 2]);
        $overBudget = Place::factory()->create(['type' => 'restaurant', 'name' => 'Over Budget', 'price_level' => 3]);
        $unknownPrice = Place::factory()->create(['type' => 'restaurant', 'name' => 'Unknown Price', 'price_level' => null]);
        $unknownHours = Place::factory()->create(['type' => 'restaurant', 'name' => 'Unknown Hours', 'price_level' => 1]);

        foreach ([$withinBudget, $overBudget, $unknownPrice] as $restaurant) {
            RestaurantOperatingHour::factory()->for($restaurant)->create([
                'day_of_week' => 3,
                'opens_at' => '09:00:00',
                'closes_at' => '22:00:00',
            ]);
        }

        $this->actingAs($user)
            ->post(route('recommendations.restaurants.generate'), [
                'intended_dining_at' => '2026-12-10T19:00',
            ])
            ->assertRedirect(route('recommendations.index', ['type' => 'restaurant']))
            ->assertSessionHas('restaurant_recommendation.intended_dining_at', '2026-12-10 19:00:00');

        $this->get(route('recommendations.index', ['type' => 'restaurant']))
            ->assertOk()
            ->assertSee('Within Budget')
            ->assertDontSee('Over Budget')
            ->assertDontSee('Unknown Price')
            ->assertDontSee('Unknown Hours');
    }
}
