<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

        // ── User profile ───────────────────────────────────────────────────────
        Route::get('/user', fn (\Illuminate\Http\Request $request) =>
            new \App\Http\Resources\V1\UserResource($request->user())
        );

        // ── Initiatives ────────────────────────────────────────────────────────
        Route::apiResource('initiatives', \App\Http\Controllers\Api\V1\InitiativeController::class)
            ->only(['index', 'show'])
            ->names('api.initiatives');

        // ── Outreach sessions ──────────────────────────────────────────────────
        // index / show / store all use cursor pagination (see OutreachController)
        Route::apiResource('outreach', \App\Http\Controllers\Api\V1\OutreachController::class)
            ->only(['index', 'store', 'show'])
            ->names('api.outreach');

        // Offline sync — accepts a single queued submission with an idempotency key.
        // Max 60 syncs per hour per user (same as web route).
        Route::post('/outreach/sync', \App\Http\Controllers\Api\V1\SyncOutreachController::class)
            ->middleware('throttle:60,60')
            ->name('api.outreach.sync');

        // ── Stats / dashboard data ─────────────────────────────────────────────
        Route::get('/stats/dashboard', [\App\Http\Controllers\Api\V1\StatsController::class, 'dashboard']);

    });

});
