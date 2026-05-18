<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;

/**
 * Runs `php artisan backup:database --type=<type>` off the request thread so a
 * manual backup from the admin UI does not tie up a PHP-FPM worker for the
 * duration of a multi-minute mysqldump.
 */
class RunDatabaseBackup implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 600;

    public function __construct(public readonly string $type = 'manual')
    {
    }

    public function handle(): void
    {
        Artisan::call('backup:database', ['--type' => $this->type]);
    }
}
