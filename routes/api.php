<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\Role;
use App\Models\Initiative;
use App\Models\OutreachSession;


Route::prefix('v1')->group(function () {
    
    // Auth users only
    Route::middleware('auth:sanctum')->group(function () {
        
        // User Profile
        Route::get('/user', function (Request $request) {
            return new \App\Http\Resources\V1\UserResource($request->user());
        });

        // Initiatives
        Route::apiResource('initiatives', \App\Http\Controllers\Api\V1\InitiativeController::class)
            ->only(['index', 'show'])
            ->names('api.initiatives');

        // Outreach Sessions
        Route::apiResource('outreach', \App\Http\Controllers\Api\V1\OutreachController::class)
            ->only(['index', 'store', 'show'])
            ->names('api.outreach');

        // Stats / Dashboard Data
        Route::get('/stats/dashboard', [\App\Http\Controllers\Api\V1\StatsController::class, 'dashboard']);
        
    });

});
