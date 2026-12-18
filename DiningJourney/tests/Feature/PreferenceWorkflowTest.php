<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PreferenceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_or_save_preferences(): void
    {
        $this->get(route('preferences.edit'))->assertRedirect(route('login'));
        $this->put(route('preferences.update'), ['travel_interests' => ['culture']])->assertRedirect(route('login'));
    }

    public function test_saved_travel_and_dining_preferences_are_loaded(): void
    {
        $user = User::factory()->create(['travel_interests' => ['culture'], 'dining_interests' => ['malaysian'], 'dining_location' => 'Central', 'budget' => 2]);

        $this->actingAs($user)->get(route('preferences.edit'))->assertOk()
            ->assertSee('value="culture" checked', false)
            ->assertSee('value="malaysian" checked', false)
            ->assertSee('value="Central"', false);
    }

    public function test_new_user_sees_default_empty_travel_preferences(): void
    {
        $user = User::factory()->create(['travel_interests' => null]);

        $this->actingAs($user)->get(route('preferences.edit'))->assertOk()
            ->assertSee('value="culture"', false)
            ->assertDontSee('value="culture" checked', false);
    }

    public function test_user_can_clear_travel_interests_while_retaining_submitted_dining_preferences(): void
    {
        $user = User::factory()->create(['travel_interests' => ['culture'], 'dining_interests' => ['malaysian'], 'dining_location' => 'Central', 'budget' => 2]);

        $this->actingAs($user)->from(route('preferences.edit'))->put(route('preferences.update'), [
            'dining_interests' => ['malaysian'],
            'dining_location' => 'Central',
            'budget' => 2,
        ])->assertRedirect(route('preferences.edit'))->assertSessionHas('status', 'Your preferences have been saved.');

        $this->assertSame([], $user->fresh()->travel_interests);
        $this->assertSame(['malaysian'], $user->fresh()->dining_interests);
        $this->assertSame('Central', $user->fresh()->dining_location);
        $this->assertSame(2, $user->fresh()->budget);
    }

    public function test_invalid_preferences_show_validation_without_changing_saved_data(): void
    {
        $user = User::factory()->create(['travel_interests' => ['culture'], 'dining_interests' => ['malaysian'], 'dining_location' => 'Central', 'budget' => 2]);

        $this->actingAs($user)->followingRedirects()->from(route('preferences.edit'))->put(route('preferences.update'), [
            'travel_interests' => 'not-an-array',
            'dining_interests' => 'not-an-array',
            'dining_location' => ['invalid'],
            'budget' => ['invalid'],
        ])->assertOk()->assertSee('The travel interests field must be an array.');

        $this->assertSame(['culture'], $user->fresh()->travel_interests);
        $this->assertSame(['malaysian'], $user->fresh()->dining_interests);
        $this->assertSame('Central', $user->fresh()->dining_location);
        $this->assertSame(2, $user->fresh()->budget);
    }

    public function test_unknown_travel_interest_is_rejected_without_changing_saved_preferences(): void
    {
        $user = User::factory()->create(['travel_interests' => ['culture'], 'dining_interests' => ['malaysian'], 'dining_location' => 'Central', 'budget' => 2]);

        $this->actingAs($user)->followingRedirects()->from(route('preferences.edit'))->put(route('preferences.update'), [
            '_preferences_form' => '1',
            'travel_interests' => ['unknown'],
            'dining_interests' => ['malaysian'],
            'dining_location' => 'Changed',
            'budget' => 3,
        ])->assertOk()->assertSee('Choose a valid travel interest.');

        $this->assertSame(['culture'], $user->fresh()->travel_interests);
        $this->assertSame(['malaysian'], $user->fresh()->dining_interests);
        $this->assertSame('Central', $user->fresh()->dining_location);
        $this->assertSame(2, $user->fresh()->budget);
    }

    public function test_unknown_dining_interest_is_rejected_without_changing_saved_preferences(): void
    {
        $user = User::factory()->create(['travel_interests' => ['culture'], 'dining_interests' => ['malaysian'], 'dining_location' => 'Central', 'budget' => 2]);

        $this->actingAs($user)->followingRedirects()->from(route('preferences.edit'))->put(route('preferences.update'), [
            '_preferences_form' => '1',
            'travel_interests' => ['culture'],
            'dining_interests' => ['unknown'],
            'dining_location' => 'Changed',
            'budget' => 3,
        ])->assertOk()->assertSee('Choose a valid dining interest.');

        $this->assertSame(['culture'], $user->fresh()->travel_interests);
        $this->assertSame(['malaysian'], $user->fresh()->dining_interests);
        $this->assertSame('Central', $user->fresh()->dining_location);
        $this->assertSame(2, $user->fresh()->budget);
    }

    public function test_database_save_failure_shows_feedback_and_keeps_existing_preferences(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This failure injection uses an SQLite trigger.');
        }

        $user = User::factory()->create(['travel_interests' => ['culture'], 'dining_interests' => ['malaysian']]);
        DB::unprepared("CREATE TRIGGER fail_preference_save BEFORE UPDATE OF travel_interests ON users BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");

        $this->actingAs($user)->followingRedirects()->from(route('preferences.edit'))->put(route('preferences.update'), [
            'travel_interests' => ['nature'],
            'dining_interests' => ['vegetarian'],
        ])->assertOk()->assertSee('Unable to save your preferences. Please try again.')
            ->assertSee('value="nature" checked', false)
            ->assertSee('value="vegetarian" checked', false);

        $this->assertSame(['culture'], $user->fresh()->travel_interests);
        $this->assertSame(['malaysian'], $user->fresh()->dining_interests);
    }

    public function test_validation_failure_keeps_cleared_checkbox_groups_unchecked(): void
    {
        $user = User::factory()->create(['travel_interests' => ['culture'], 'dining_interests' => ['malaysian']]);

        $this->actingAs($user)->followingRedirects()->from(route('preferences.edit'))->put(route('preferences.update'), [
            '_preferences_form' => '1',
            'budget' => 'invalid',
        ])->assertOk()
            ->assertSee('The budget field must be an integer.')
            ->assertDontSee('value="culture" checked', false)
            ->assertDontSee('value="malaysian" checked', false);

        $this->assertSame(['culture'], $user->fresh()->travel_interests);
        $this->assertSame(['malaysian'], $user->fresh()->dining_interests);
    }

    public function test_save_failure_keeps_cleared_checkbox_groups_unchecked(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This failure injection uses an SQLite trigger.');
        }

        $user = User::factory()->create(['travel_interests' => ['culture'], 'dining_interests' => ['malaysian']]);
        DB::unprepared("CREATE TRIGGER fail_empty_preference_save BEFORE UPDATE OF travel_interests ON users BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");

        $this->actingAs($user)->from(route('preferences.edit'))->put(route('preferences.update'), [
            '_preferences_form' => '1',
        ])->assertRedirect(route('preferences.edit'))->assertSessionHasInput('_preferences_form', '1');

        $this->actingAs($user->fresh())->get(route('preferences.edit'))->assertOk()
            ->assertDontSee('value="culture" checked', false)
            ->assertDontSee('value="malaysian" checked', false);

        $this->assertSame(['culture'], $user->fresh()->travel_interests);
        $this->assertSame(['malaysian'], $user->fresh()->dining_interests);
    }

    public function test_guests_cannot_access_or_reset_travel_preferences(): void
    {
        $this->get(route('preferences.travel.reset.confirm'))->assertRedirect(route('login'));
        $this->delete(route('preferences.travel.reset'))->assertRedirect(route('login'));
    }

    public function test_confirmation_page_does_not_change_preferences_and_offers_cancel(): void
    {
        $user = User::factory()->create(['travel_interests' => ['culture']]);

        $this->actingAs($user)->get(route('preferences.edit'))
            ->assertOk()
            ->assertSee('href="'.route('preferences.travel.reset.confirm').'"', false)
            ->assertSee('Reset travel interests');

        $this->actingAs($user)->get(route('preferences.travel.reset.confirm'))
            ->assertOk()
            ->assertSee('Reset travel interests?')
            ->assertSee('href="'.route('preferences.edit').'"', false)
            ->assertSee('Cancel');

        $this->assertSame(['culture'], $user->fresh()->travel_interests);
    }

    public function test_confirmed_travel_reset_preserves_dining_and_other_users_preferences(): void
    {
        $user = User::factory()->create(['travel_interests' => ['culture'], 'dining_interests' => ['malaysian'], 'dining_location' => 'Central', 'budget' => 2]);
        $other = User::factory()->create(['travel_interests' => ['nature']]);

        $this->actingAs($user)->delete(route('preferences.travel.reset'))
            ->assertRedirect(route('preferences.edit'))
            ->assertSessionHas('status', 'Your travel interests have been reset.');

        $this->assertSame([], $user->fresh()->travel_interests);
        $this->assertSame(['malaysian'], $user->fresh()->dining_interests);
        $this->assertSame('Central', $user->fresh()->dining_location);
        $this->assertSame(2, $user->fresh()->budget);
        $this->assertSame(['nature'], $other->fresh()->travel_interests);
    }

    public function test_travel_reset_failure_shows_error_without_changing_saved_interests(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This failure injection uses an SQLite trigger.');
        }

        $user = User::factory()->create(['travel_interests' => ['culture']]);
        DB::unprepared("CREATE TRIGGER fail_travel_reset BEFORE UPDATE OF travel_interests ON users BEGIN SELECT RAISE(ABORT, 'simulated failure'); END");

        $this->actingAs($user)->followingRedirects()->from(route('preferences.travel.reset.confirm'))
            ->delete(route('preferences.travel.reset'))
            ->assertOk()
            ->assertSee('Unable to reset your travel interests. Please try again.');

        $this->assertSame(['culture'], $user->fresh()->travel_interests);
    }
}
