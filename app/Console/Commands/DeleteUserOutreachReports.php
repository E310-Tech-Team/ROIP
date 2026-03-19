<?php

namespace App\Console\Commands;

use App\Models\OutreachSession;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class DeleteUserOutreachReports extends Command
{
    protected $signature = 'outreach:delete-user-reports
                            {email : Reporter email address}
                            {--dry-run : Show matching reports without deleting them}
                            {--force : Skip the confirmation prompt}
                            {--hard : Permanently delete matching reports instead of soft deleting}';

    protected $description = 'Delete outreach reports that belong to a user email address';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first(['id', 'name', 'email']);

        if (! $user) {
            $this->error("No user found for {$email}.");

            return self::FAILURE;
        }

        $allReportsQuery = OutreachSession::withTrashed()->where('user_id', $user->id);
        $totalCount = (clone $allReportsQuery)->count();
        $trashedCount = (clone $allReportsQuery)->onlyTrashed()->count();
        $activeCount = $totalCount - $trashedCount;
        $hardDelete = (bool) $this->option('hard');
        $matchingCount = $hardDelete ? $totalCount : $activeCount;

        $this->table(
            ['User ID', 'Name', 'Email', 'Active Reports', 'Soft Deleted Reports', 'Delete Mode'],
            [[
                $user->id,
                $user->name,
                $user->email,
                $activeCount,
                $trashedCount,
                $hardDelete ? 'hard' : 'soft',
            ]]
        );

        if ((bool) $this->option('dry-run')) {
            $this->info("Dry run complete. {$matchingCount} report(s) would be deleted.");

            return self::SUCCESS;
        }

        if ($matchingCount === 0) {
            $this->info('No matching reports to delete.');

            return self::SUCCESS;
        }

        $actionLabel = $hardDelete ? 'permanently delete' : 'soft-delete';

        if (! $this->option('force') && ! $this->confirm("This will {$actionLabel} {$matchingCount} report(s) for {$user->email}. Continue?")) {
            $this->warn('Command cancelled.');

            return self::SUCCESS;
        }

        $deleted = 0;
        $query = $hardDelete
            ? OutreachSession::withTrashed()->where('user_id', $user->id)
            : OutreachSession::query()->where('user_id', $user->id);

        $query
            ->orderBy('id')
            ->lazyById(100, 'id')
            ->each(function (OutreachSession $session) use ($hardDelete, &$deleted): void {
                if ($hardDelete) {
                    $session->forceDelete();
                } else {
                    $session->delete();
                }

                $deleted++;
            });

        $this->info(ucfirst($actionLabel) . "d {$deleted} report(s) for {$user->email}.");

        return self::SUCCESS;
    }
}
