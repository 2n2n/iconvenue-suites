<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Max failed login attempts per email + IP per minute (the admin login is public on Cloud Run).
     */
    public const LOGIN_ATTEMPTS_PER_MINUTE = 5;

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
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        $this->configureLoginRateLimit();
        $this->stampActivityWithRequest();
    }

    /**
     * `throttle:login` on POST /login. Keyed by email + IP so one attacker can't lock out every
     * staff member behind the same office IP, and answers with the login form's own error instead of a bare 429.
     * Behind the tailnet gateway every request arrives from the gateway's IP, so in production this is
     * effectively a per-email limit (docs/decisions/2026-11-06-tailnet-only-access.md). Only failed attempts count
     * (docs/decisions/2026-11-18-login-throttle-counts-failures-only.md).
     */
    private function configureLoginRateLimit(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(self::LOGIN_ATTEMPTS_PER_MINUTE)
                ->by($key)
                // Count failed attempts only: a successful sign-in must never lock the account out.
                ->after(fn (): bool => ! Auth::check())
                ->response(function (Request $request, array $headers) {
                    $seconds = (int) ($headers['Retry-After'] ?? 60);

                    return back()
                        ->withErrors(['email' => "Too many login attempts. Please try again in {$seconds} seconds."])
                        ->withInput($request->only('email'))
                        ->withHeaders($headers);
                });
        });
    }

    /**
     * Adds the IP address and device (user agent) to every Activity Log entry made during a web request.
     * Entries from the scheduler and other console commands carry neither.
     *
     * @see docs/decisions/2026-12-07-activity-log.md
     */
    private function stampActivityWithRequest(): void
    {
        Activity::creating(function (Activity $activity): void {
            if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
                return;
            }

            $request = request();
            $activity->properties = $activity->properties->merge([
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ]);
        });
    }
}
