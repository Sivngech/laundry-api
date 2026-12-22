<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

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
        // Used by registration and password reset (together with the 72-byte MaxBytes rule).
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        $this->configureRateLimiting();
    }

    /**
     * Rate limiters for the public authentication routes (see routes/api.php).
     * Counters are stored in the configured cache store (the `cache` table).
     */
    private function configureRateLimiting(): void
    {
        $tooMany = fn (Request $request, array $headers): JsonResponse => response()->json([
            'message' => 'Too many requests. Please try again later.',
            'retry_after' => (int) ($headers['Retry-After'] ?? 60),
        ], 429, $headers);

        RateLimiter::for('auth-login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.$this->emailAndIp($request))->response($tooMany),
            Limit::perMinute(30)->by('login-ip:'.$request->ip())->response($tooMany),
        ]);

        RateLimiter::for('auth-register', fn (Request $request) => [
            Limit::perMinute(5)->by('register-ip:'.$request->ip())->response($tooMany),
        ]);

        RateLimiter::for('password-forgot', fn (Request $request) => [
            Limit::perMinutes(10, 3)->by('forgot:'.$this->emailAndIp($request))->response($tooMany),
            Limit::perHour(20)->by('forgot-ip:'.$request->ip())->response($tooMany),
        ]);

        RateLimiter::for('password-code', fn (Request $request) => [
            Limit::perMinute(10)->by('reset-code-ip:'.$request->ip())->response($tooMany),
        ]);
    }

    /**
     * Hashed "email|ip" key. The email is normalized the same way as the Form Requests.
     */
    private function emailAndIp(Request $request): string
    {
        $email = $request->input('email');
        $email = is_string($email) ? Str::lower(trim($email)) : '';

        return hash('sha256', $email.'|'.$request->ip());
    }
}
