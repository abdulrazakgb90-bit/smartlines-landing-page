<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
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
        $this->configureDefaults();
        $this->configureGates();
        $this->configureRateLimiting();
    }

    /** The contact form: a few requests per visitor, then a clear Arabic message. */
    protected function configureRateLimiting(): void
    {
        $tooMany = fn (Request $request) => back()->withErrors(['form' => __('contact.throttled')]);

        RateLimiter::for('contact', fn (Request $request) => [
            Limit::perMinute(2)->by($request->ip())->response($tooMany),
            Limit::perHour(8)->by($request->ip())->response($tooMany),
        ]);
    }

    /**
     * Admin-only areas that are not tied to one model (PRD sections 3 and 6).
     */
    protected function configureGates(): void
    {
        // The admin shell itself: any signed-in admin or editor. Sections add their own policy on top.
        Gate::define('access-admin', fn (User $user) => $user->canManageContent());

        foreach (['manage-settings', 'manage-identity', 'manage-seo'] as $ability) {
            Gate::define($ability, fn (User $user) => $user->isAdmin());
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
