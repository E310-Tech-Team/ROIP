<?php

namespace App\Notifications;

use App\Models\OutreachSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OutreachSubmissionReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly OutreachSession $session,
    ) {
    }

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
            ->subject('Outreach record submitted successfully')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your outreach record has been saved successfully.')
            ->line('Initiative: '.($this->session->initiative?->name ?? 'N/A'))
            ->line('Attendance: '.$this->session->attendance)
            ->line('Souls Saved: '.$this->session->souls_saved)
            ->line('Submitted At: '.$this->session->created_at->toDayDateTimeString());
    }
}

