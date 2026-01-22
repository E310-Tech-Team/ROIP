<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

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
        \App\Models\OutreachSession::observe(\App\Observers\OutreachSessionObserver::class);
        
        // Share initiatives with navigation view
        \Illuminate\Support\Facades\View::composer('layouts.navigation', function ($view) {
            $view->with('navInitiatives', \App\Models\Initiative::where('status', 'active')->get());
        });
    }
}
