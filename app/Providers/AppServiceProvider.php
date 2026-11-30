<?php

namespace App\Providers;

use App\Events\OutreachSessionSubmitted;
use App\Listeners\SendOutreachSubmissionNotification;
use App\Models\Role;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // User-supplied text (names) goes into mail templates; neutralise Markdown/HTML in it.
        Markdown::withSecuredEncoding();

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        // Gates for non-model abilities. Always check actual role (not view-as)
        // so a Super Admin impersonating a lower role retains admin power for
        // data-destructive operations.
        Gate::define('manage-data', fn ($user) => $user->hasActualRole(Role::SUPER_ADMIN));
        Gate::define('view-analytics', fn ($user) => $user->hasRole(Role::SUPER_ADMIN)
            || $user->hasRole(Role::STATE_COORDINATOR)
            || $user->hasRole(Role::INITIATIVE_ADMIN)
            || $user->hasRole(Role::PARTNER_ADMIN));
        Gate::define('view-reports', fn ($user) => $user->hasRole(Role::SUPER_ADMIN)
            || $user->hasRole(Role::STATE_COORDINATOR)
            || $user->hasRole(Role::INITIATIVE_ADMIN)
            || $user->hasRole(Role::PARTNER_ADMIN)
            || $user->hasRole(Role::LIGHT_BEARER));

        // Events
        Event::listen(OutreachSessionSubmitted::class, SendOutreachSubmissionNotification::class);

        \App\Models\OutreachSession::observe(\App\Observers\OutreachSessionObserver::class);
        
        // Share initiatives with navigation view
        \Illuminate\Support\Facades\View::composer('layouts.navigation', function ($view) {
            $view->with('navInitiatives', \App\Models\Initiative::where('status', 'active')->get());
        });
    }
}
