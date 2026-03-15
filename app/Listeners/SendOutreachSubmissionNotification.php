<?php

namespace App\Listeners;

use App\Events\OutreachSessionSubmitted;
use App\Notifications\OutreachSubmissionReceived;

class SendOutreachSubmissionNotification
{
    public function handle(OutreachSessionSubmitted $event): void
    {
        $event->submitter->notify(new OutreachSubmissionReceived($event->session));
    }
}
