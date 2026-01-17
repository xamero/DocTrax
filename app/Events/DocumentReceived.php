<?php

namespace App\Events;

use App\Models\Document;
use App\Models\Office;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DocumentReceived
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Document $document,
        public Office $office,
        public User $user,
        public ?int $elapsedTimeSeconds = null
    ) {
    }
}
