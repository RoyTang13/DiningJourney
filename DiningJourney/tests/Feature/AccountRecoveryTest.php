<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_request_a_password_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'request-reset@example.test']);

        $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
        ])->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __(Password::RESET_LINK_SENT));

        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_link_failure_keeps_email_and_explains_retry(): void
    {
        $user = User::factory()->create(['email' => 'link-failure@example.test']);
        Password::shouldReceive('sendResetLink')->once()
            ->with(['email' => $user->email])
            ->andReturn(Password::RESET_THROTTLED);

        $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
        ])->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['email' => 'We could not send the reset link. Please try again.'])
            ->assertSessionHasInput('email', $user->email);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_link_rejects_a_malformed_email_without_creating_a_token(): void
    {
        $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'not-an-email',
        ])->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_user_can_reset_their_password_with_a_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.test',
            'password' => 'old-password',
        ]);
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'New-password-123!',
            'password_confirmation' => 'New-password-123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('New-password-123!', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_password_reset_rejects_an_invalid_token_without_changing_the_password(): void
    {
        $user = User::factory()->create([
            'email' => 'invalid-token@example.test',
            'password' => 'old-password',
        ]);

        $this->from(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'New-password-123!',
                'password_confirmation' => 'New-password-123!',
            ])->assertRedirect(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->assertSessionHasErrors(['email' => 'This password reset link is invalid or has expired.']);

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_reset_rejects_invalid_input_without_consuming_the_token(): void
    {
        $user = User::factory()->create([
            'email' => 'invalid-reset-input@example.test',
            'password' => 'old-password',
        ]);
        $token = Password::broker()->createToken($user);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])->assertRedirect(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_password_reset_rejects_an_expired_token_without_changing_the_password(): void
    {
        config(['auth.passwords.users.expire' => 1]);
        $user = User::factory()->create([
            'email' => 'expired-token@example.test',
            'password' => 'old-password',
        ]);
        $token = Password::broker()->createToken($user);
        $this->travel(2)->minutes();

        try {
            $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
                ->post(route('password.update'), [
                    'token' => $token,
                    'email' => $user->email,
                    'password' => 'New-password-123!',
                    'password_confirmation' => 'New-password-123!',
                ])->assertRedirect(route('password.reset', ['token' => $token, 'email' => $user->email]))
                ->assertSessionHasErrors(['email' => 'This password reset link is invalid or has expired.']);

            $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        } finally {
            $this->travelBack();
        }
    }
}
