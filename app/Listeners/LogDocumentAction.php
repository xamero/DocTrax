<?php

namespace App\Listeners;

use App\Events\DocumentCompleted;
use App\Events\DocumentForwarded;
use App\Events\DocumentReceived;
use App\Events\DocumentRegistered;
use App\Events\DocumentReturned;
use App\Models\DocumentLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class LogDocumentAction implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Handle document registered event.
     */
    public function handleDocumentRegistered(DocumentRegistered $event): void
    {
        DocumentLog::create([
            'document_id' => $event->document->id,
            'user_id' => $event->user->id,
            'office_id' => $event->user->office_id ?? $event->document->origin_office_id,
            'action_type' => 'document_registered',
            'action_description' => 'Document registered in system',
            'previous_status' => null,
            'new_status' => 'registered',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Handle document received event.
     */
    public function handleDocumentReceived(DocumentReceived $event): void
    {
        DocumentLog::create([
            'document_id' => $event->document->id,
            'user_id' => $event->user->id,
            'office_id' => $event->office->id,
            'to_office_id' => $event->office->id,
            'action_type' => 'document_received',
            'action_description' => "Document received by {$event->office->name}",
            'previous_status' => 'in_transit',
            'new_status' => 'received',
            'elapsed_time_seconds' => $event->elapsedTimeSeconds,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Handle document forwarded event.
     */
    public function handleDocumentForwarded(DocumentForwarded $event): void
    {
        DocumentLog::create([
            'document_id' => $event->document->id,
            'user_id' => $event->user->id,
            'office_id' => $event->fromOffice->id,
            'to_office_id' => $event->toOffice->id,
            'action_type' => 'document_forwarded',
            'action_description' => "Document forwarded from {$event->fromOffice->name} to {$event->toOffice->name}",
            'previous_status' => 'approved',
            'new_status' => 'in_transit',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Handle document returned event.
     */
    public function handleDocumentReturned(DocumentReturned $event): void
    {
        DocumentLog::create([
            'document_id' => $event->document->id,
            'user_id' => $event->user->id,
            'office_id' => $event->fromOffice->id,
            'to_office_id' => $event->toOffice->id,
            'action_type' => 'document_returned',
            'action_description' => "Document returned from {$event->fromOffice->name} to {$event->toOffice->name}: {$event->reason}",
            'previous_status' => $event->document->status,
            'new_status' => 'returned',
            'remarks' => $event->reason,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Handle document completed event.
     */
    public function handleDocumentCompleted(DocumentCompleted $event): void
    {
        DocumentLog::create([
            'document_id' => $event->document->id,
            'user_id' => $event->user->id,
            'office_id' => $event->document->current_office_id,
            'action_type' => 'document_completed',
            'action_description' => 'Document completed entire route',
            'previous_status' => $event->document->status,
            'new_status' => 'completed',
            'elapsed_time_seconds' => $event->totalDurationSeconds,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
