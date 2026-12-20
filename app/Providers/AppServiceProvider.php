<?php

namespace App\Providers;

use App\Models\Admin;
use App\Services\BrevoApiTransport;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Adds the Brevo API mailer without touching config/mail.php.
        config(['mail.mailers.brevo_api' => ['transport' => 'brevo_api']]);

        // Student accounts on seller sites: their own guard, scoped per site by the
        // controllers (SiteCustomer rows are unique per site). No config/auth.php edit.
        config(['auth.guards.site' => ['driver' => 'session', 'provider' => 'site_customers']]);
        config(['auth.providers.site_customers' => ['driver' => 'eloquent', 'model' => \App\Models\SiteCustomer::class]]);
    }

    public function boot(): void
    {
        URL::forceScheme(config('pagezo.scheme'));

        Mail::extend('brevo_api', fn () => new BrevoApiTransport(config('services.brevo.key')));

        Password::defaults(fn () => Password::min(10)->mixedCase()->numbers());

        // One gate per admin permission. Super Admin passes everything.
        Gate::before(function ($user) {
            if ($user instanceof Admin && $user->isSuper()) {
                return true;
            }

            return null;
        });

        foreach (config('permissions') as $group) {
            foreach (array_keys($group) as $key) {
                Gate::define($key, fn ($user) => $user instanceof Admin && $user->hasPermission($key));
            }
        }

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by((string) $request->session()->get('admin_pending_id', $request->ip())));

        // Newsletter sends: set to what your Brevo plan allows. Check its daily cap too.
        RateLimiter::for('newsletter', fn () => Limit::perMinute(60));

        Paginator::useBootstrapFive();
    }
}