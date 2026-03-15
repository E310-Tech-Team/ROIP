<?php

namespace App\Events;

use App\Models\OutreachSession;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OutreachSessionSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly OutreachSession $session,
        public readonly User $submitter,
    ) {}
}
