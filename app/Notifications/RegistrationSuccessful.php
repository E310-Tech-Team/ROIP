<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationSuccessful extends Notification implements ShouldQueue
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
            ->subject('Welcome to Light Bearers Hub')
            ->greeting('Welcome, '.$notifiable->name.'!')
            ->line('Your account has been created successfully.')
            ->line('You can now log in and begin recording outreach activities.')
            ->line('Thank you for being part of the mission.');
    }
}

