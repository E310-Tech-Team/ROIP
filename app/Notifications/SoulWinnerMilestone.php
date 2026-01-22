<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SoulWinnerMilestone extends Notification implements ShouldQueue
{
    use Queueable;

    public $milestone;

    /**
     * Create a new notification instance.
     */
    public function __construct(int $milestone)
    {
        $this->milestone = $milestone;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'milestone',
            'title' => 'Congratulations, Soul Winner!',
            'message' => "You have reached a new milestone of {$this->milestone} souls saved! Keep shining the light!",
            'milestone_value' => $this->milestone,
        ];
    }
}
