<?php

namespace App\Events;

use App\Models\Document;
use App\Models\Office;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DocumentReturned
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Document $document,
        public Office $fromOffice,
        public Office $toOffice,
        public User $user,
        public string $reason
    ) {
    }
}
