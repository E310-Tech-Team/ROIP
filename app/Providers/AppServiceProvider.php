<?php

namespace App\Providers;

use App\Events\OutreachSessionSubmitted;
use App\Listeners\SendOutreachSubmissionNotification;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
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
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        // Events
        Event::listen(OutreachSessionSubmitted::class, SendOutreachSubmissionNotification::class);

        \App\Models\OutreachSession::observe(\App\Observers\OutreachSessionObserver::class);
        
        // Share initiatives with navigation view
        \Illuminate\Support\Facades\View::composer('layouts.navigation', function ($view) {
            $view->with('navInitiatives', \App\Models\Initiative::where('status', 'active')->get());
        });
    }
}
