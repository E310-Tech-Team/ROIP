<?php

namespace App\Notifications;

use App\Models\OutreachSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BigOutreachAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public $session;

    /**
     * Create a new notification instance.
     */
    public function __construct(OutreachSession $session)
    {
        $this->session = $session;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database']; // Keeping it simple with DB notifications first
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'alert',
            'title' => 'Big Outreach Alert!',
            'message' => "A large outreach session was just reported by {$this->session->user->name} with {$this->session->attendance} attendees.",
            'outreach_id' => $this->session->id,
            'attendance' => $this->session->attendance,
        ];
    }
}
