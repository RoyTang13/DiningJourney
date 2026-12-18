<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_update_profile_or_password(): void
    {
        $this->patch(route('profile.update'), [
            'name' => 'Guest Name',
            'email' => 'guest@example.test',
        ])->assertRedirect(route('login'));
        $this->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'New-password-123!',
            'password_confirmation' => 'New-password-123!',
        ])->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_update_their_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'email' => 'original@example.test',
        ]);

        $this->actingAs($user)->from(route('profile.edit'))->patch(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => 'updated@example.test',
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Profile updated.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.test',
        ]);
    }

    public function test_profile_update_rejects_empty_details_without_changing_saved_values(): void
    {
        $user = User::factory()->create([
            'name' => 'Saved Name',
            'email' => 'saved@example.test',
        ]);

        $this->actingAs($user)->from(route('profile.edit'))->patch(route('profile.update'), [
            'name' => '',
            'email' => '',
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors([
                'name' => 'The name field is required.',
                'email' => 'The email field is required.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Saved Name',
            'email' => 'saved@example.test',
        ]);
    }

    public function test_profile_update_rejects_an_email_owned_by_another_user(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.test']);
        User::factory()->create(['email' => 'taken@example.test']);

        $this->actingAs($user)->from(route('profile.edit'))->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => 'taken@example.test',
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['email' => 'The email has already been taken.']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'owner@example.test',
        ]);
    }

    public function test_password_change_rejects_an_incorrect_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)->followingRedirects()->from(route('profile.edit'))->put(route('profile.password'), [
            'current_password' => 'incorrect-password',
            'password' => 'New-password-123!',
            'password_confirmation' => 'New-password-123!',
        ])->assertOk()->assertSee('The password is incorrect.');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }
}
