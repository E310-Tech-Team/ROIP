<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\WeeklyOutreachReminder;
use Illuminate\Console\Command;

class SendWeeklyOutreachReminder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'outreach:weekly-reminder';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send weekly outreach reminder emails to verified users';

    public function handle(): int
    {
        $total = 0;

        User::query()
            ->whereNotNull('email_verified_at')
            ->whereNotNull('email')
            ->orderBy('id')
            ->chunk(200, function ($users) use (&$total) {
                foreach ($users as $user) {
                    $user->notify(new WeeklyOutreachReminder());
                    $total++;
                }
            });

        $this->info("Weekly outreach reminders queued: {$total}");

        return self::SUCCESS;
    }
}

