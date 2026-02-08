<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WeeklyOutreachReminder extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Weekly Reminder: Record your outreach')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('This is your weekly reminder to record your outreach activities.')
            ->line('Keeping records current helps your team track impact and growth.')
            ->action('Record Outreach', url('/outreach/start'));
    }
}

