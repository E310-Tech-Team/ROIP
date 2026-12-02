<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\InitiativeController;
use App\Http\Controllers\OutreachSessionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdminStateDiagnosticController;
use App\Http\Controllers\NominationAdminController;
use App\Http\Controllers\NominationController;

Route::view('/', 'welcome')->name('home');

Route::get('/sitemap.xml', function () {
    return response()->view('sitemap', [
        'urls' => [
            [
                'loc' => route('home'),
                'lastmod' => now()->toDateString(),
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
        ],
    ])->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

Route::get('/robots.txt', function () {
    $lines = [
        'User-agent: *',
        'Allow: /',
        'Disallow: /dashboard',
        'Disallow: /initiatives',
        'Disallow: /outreach',
        'Disallow: /analytics',
        'Disallow: /users',
        'Disallow: /admin',
        'Disallow: /nominate',
        'Disallow: /reports',
        'Disallow: /data-management',
        'Disallow: /filter-presets',
        'Disallow: /profile',
        'Disallow: /notifications',
        'Disallow: /login',
        'Disallow: /register',
        'Disallow: /forgot-password',
        'Disallow: /reset-password',
        'Disallow: /verify-email',
        'Disallow: /confirm-password',
        'Disallow: /auth/',
        'Sitemap: '.route('sitemap'),
    ];

    return response(implode("\n", $lines)."\n", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->name('robots');

// Reach4Christ regional team nomination (public, no login).
Route::get('/nominate', [NominationController::class, 'create'])->name('nominate.create');
Route::get('/nominate/received', [NominationController::class, 'received'])->name('nominate.received');
// Max 30 attempts per 10 minutes per IP (failed validation counts too). Kept
// generous because mobile carriers put many users behind one IP (CGNAT).
Route::post('/nominate', [NominationController::class, 'store'])
    ->middleware('throttle:30,10')
    ->name('nominate.store');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::resource('initiatives', InitiativeController::class);

    Route::get('/outreach/start', [OutreachSessionController::class, 'selectInitiative'])->name('outreach.start');
    Route::get('/outreach/create/{initiative}', [OutreachSessionController::class, 'create'])->name('outreach.create');
    // Max 30 outreach submissions per hour per user
    Route::post('/outreach/store/{initiative}', [OutreachSessionController::class, 'store'])
        ->middleware('throttle:30,60')
        ->name('outreach.store');
    // Max 60 offline syncs per hour (batches of retries are expected)
    Route::post('/outreach/offline-sync', [OutreachSessionController::class, 'syncOffline'])
        ->middleware('throttle:60,60')
        ->name('outreach.sync-offline');
    Route::get('/outreach/history', [OutreachSessionController::class, 'index'])->name('outreach.index');
    Route::delete('/outreach/{outreach}', [OutreachSessionController::class, 'destroy'])->name('outreach.destroy');
    Route::get('/outreach/{outreach}', [OutreachSessionController::class, 'show'])->name('outreach.show');

    // Analytics
    Route::get('/analytics', [\App\Http\Controllers\AnalyticsController::class, 'index'])->name('analytics.index');

    Route::resource('users', UserController::class);
    Route::get('/admin/state-diagnostics', [AdminStateDiagnosticController::class, 'index'])->name('admin.state-diagnostics.index');
    Route::post('/admin/state-diagnostics/backfill', [AdminStateDiagnosticController::class, 'backfill'])->name('admin.state-diagnostics.backfill');
    Route::get('/admin/nominations', [NominationAdminController::class, 'index'])->name('admin.nominations.index');
    Route::get('/admin/nominations/links', [NominationAdminController::class, 'exportLinks'])->name('admin.nominations.links');
    Route::get('/admin/nominations/export', [NominationAdminController::class, 'export'])->name('admin.nominations.export');
    Route::delete('/admin/nominations/{nomination}', [NominationAdminController::class, 'destroy'])->name('admin.nominations.destroy');
    Route::post('/impersonation', [\App\Http\Controllers\ImpersonationController::class, 'start'])->name('impersonation.start');
    Route::delete('/impersonation', [\App\Http\Controllers\ImpersonationController::class, 'stop'])->name('impersonation.stop');

    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
    // Max 10 exports per hour — exports are expensive operations
    Route::get('/reports/export/pdf', [\App\Http\Controllers\ReportController::class, 'exportPdf'])
        ->middleware('throttle:10,60')
        ->name('reports.export.pdf');
    Route::get('/reports/export/csv', [\App\Http\Controllers\ReportController::class, 'exportCsv'])
        ->middleware('throttle:10,60')
        ->name('reports.export.csv');
    Route::get('/reports/export/download/{token}/{format}', [\App\Http\Controllers\ReportController::class, 'downloadExport'])
        ->name('reports.export.download');
    Route::get('/reports/initiative/{id}', [\App\Http\Controllers\ReportController::class, 'showInitiative'])->name('reports.initiative');

    // Data Management (Backups, Exports, Imports)
    Route::get('/data-management', [\App\Http\Controllers\DataManagementController::class, 'index'])->name('data-management.index');
    Route::post('/data-management/backup/manual', [\App\Http\Controllers\DataManagementController::class, 'manualBackup'])->name('data-management.backup.manual');
    Route::get('/data-management/backup/download/{filename}', [\App\Http\Controllers\DataManagementController::class, 'downloadBackup'])->name('data-management.backup.download');
    Route::get('/data-management/export/all', [\App\Http\Controllers\DataManagementController::class, 'exportAll'])->name('data-management.export.all');
    
    Route::get('/data-management/import', [\App\Http\Controllers\DataImportController::class, 'index'])->name('data-management.import');
    Route::post('/data-management/import/upload', [\App\Http\Controllers\DataImportController::class, 'upload'])->name('data-management.import.upload');
    Route::get('/data-management/import/preview', [\App\Http\Controllers\DataImportController::class, 'preview'])->name('data-management.import.preview');
    Route::post('/data-management/import/execute', [\App\Http\Controllers\DataImportController::class, 'execute'])->name('data-management.import.execute');

    // Filter Presets
    Route::post('/filter-presets', [\App\Http\Controllers\FilterPresetController::class, 'store'])->name('filter-presets.store');
    Route::delete('/filter-presets/{id}', [\App\Http\Controllers\FilterPresetController::class, 'destroy'])->name('filter-presets.destroy');
    Route::post('/filter-presets/{id}/default', [\App\Http\Controllers\FilterPresetController::class, 'setDefault'])->name('filter-presets.set-default');
    Route::get('/filter-presets/{id}/load', [\App\Http\Controllers\FilterPresetController::class, 'load'])->name('filter-presets.load');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // Notifications
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.markAllRead');

    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Social Auth
Route::get('auth/{provider}', [App\Http\Controllers\Auth\SocialAuthController::class, 'redirectToProvider'])->name('social.redirect');
Route::get('auth/{provider}/callback', [App\Http\Controllers\Auth\SocialAuthController::class, 'handleProviderCallback'])->name('social.callback');

// Social account linking confirmation (password gate before linking new provider)
Route::get('/auth/link/confirm', [App\Http\Controllers\Auth\SocialLinkConfirmController::class, 'show'])->name('social.confirm-link');
Route::post('/auth/link/confirm', [App\Http\Controllers\Auth\SocialLinkConfirmController::class, 'confirm'])->name('social.confirm-link.submit');

require __DIR__.'/auth.php';
