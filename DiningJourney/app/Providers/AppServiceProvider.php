<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', fn (Request $request): Limit => $this->credentialLimit('login', $request));
        RateLimiter::for('password-reset', fn (Request $request): Limit => $this->credentialLimit('password-reset', $request));
    }

    private function credentialLimit(string $action, Request $request): Limit
    {
        $submittedEmail = $request->input('email');
        $email = is_string($submittedEmail)
            ? Str::transliterate(Str::lower(Str::substr($submittedEmail, 0, 254)))
            : 'invalid-email';

        return Limit::perMinute(5)
            ->by("{$action}:{$email}|{$request->ip()}")
            ->response(function (Request $request, array $headers) {
                return back()
                    ->withInput(['email' => is_string($request->input('email')) ? $request->input('email') : null])
                    ->withErrors(['email' => 'Too many attempts. Please wait a minute before trying again.'])
                    ->withHeaders($headers);
            });
    }
}
