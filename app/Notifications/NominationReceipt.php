<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NominationReceipt extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $reference,
        private readonly string $regionName,
        private readonly string $submitterName,
    ) {}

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
            ->subject('Reach4Christ Regional Team Nomination received')
            ->greeting('Hello '.$this->submitterName.',')
            ->line("We have received the Reach4Christ team nomination for {$this->regionName}.")
            ->line("Your reference code is {$this->reference}.")
            ->line('To change a submission, please contact the R4C admin and quote this reference.');
    }
}
