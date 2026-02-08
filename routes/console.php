<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduled database backups
Schedule::command('backup:database --type=daily')
    ->daily()
    ->at('02:00')
    ->onSuccess(function () {
        info('Daily database backup completed successfully');
    })
    ->onFailure(function () {
        info('Daily database backup failed');
    });

Schedule::command('backup:database --type=weekly')
    ->weekly()
    ->sundays()
    ->at('03:00')
    ->onSuccess(function () {
        info('Weekly database backup completed successfully');
    })
    ->onFailure(function () {
        info('Weekly database backup failed');
    });

Schedule::command('outreach:weekly-reminder')
    ->weekly()
    ->mondays()
    ->at('08:00')
    ->onSuccess(function () {
        info('Weekly outreach reminder command completed successfully');
    })
    ->onFailure(function () {
        info('Weekly outreach reminder command failed');
    });
