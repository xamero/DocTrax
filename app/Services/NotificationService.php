<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Notification;
use App\Models\Office;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    /**
     * Create an internal notification for a user.
     */
    public function createNotification(
        User $user,
        Document $document,
        string $type,
        string $title,
        string $message,
        array $metadata = []
    ): Notification {
        return Notification::create([
            'user_id' => $user->id,
            'document_id' => $document->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Notify users in an office about a document action.
     */
    public function notifyOfficeUsers(
        Office $office,
        Document $document,
        string $type,
        string $title,
        string $message,
        array $metadata = []
    ): void {
        $users = User::where('office_id', $office->id)
            ->where('is_active', true)
            ->get();

        foreach ($users as $user) {
            $this->createNotification($user, $document, $type, $title, $message, $metadata);
        }
    }

    /**
     * Notify a specific user about a document action.
     */
    public function notifyUser(
        User $user,
        Document $document,
        string $type,
        string $title,
        string $message,
        array $metadata = []
    ): Notification {
        return $this->createNotification($user, $document, $type, $title, $message, $metadata);
    }

    /**
     * Send email notification to registered office users.
     */
    public function sendEmailToRegisteredOffice(
        Document $document,
        string $type,
        string $title,
        string $message,
        array $metadata = []
    ): void {
        // Get the origin office (registered office)
        $originOffice = $document->originOffice;
        if (!$originOffice) {
            return;
        }

        // Get all active users in the origin office
        $users = User::where('office_id', $originOffice->id)
            ->where('is_active', true)
            ->whereNotNull('email')
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        // Send email to each user
        foreach ($users as $user) {
            if ($user->email) {
                try {
                    Mail::to($user->email)->send(
                        new \App\Mail\DocumentNotificationMail(
                            $document,
                            $type,
                            $title,
                            $message,
                            $metadata
                        )
                    );
                } catch (\Exception $e) {
                    // Log error but don't fail the operation
                    \Log::error('Failed to send email notification', [
                        'user_id' => $user->id,
                        'document_id' => $document->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * Notify users when document is received.
     */
    public function notifyDocumentReceived(Document $document, Office $receivingOffice, User $user): void
    {
        $title = 'Document Received';
        $message = "Document #{$document->tracking_number} ({$document->title}) has been received by {$receivingOffice->name}.";
        $type = 'document_received';

        // Notify users in the receiving office
        $this->notifyOfficeUsers($receivingOffice, $document, $type, $title, $message, [
            'office_id' => $receivingOffice->id,
            'office_name' => $receivingOffice->name,
            'user_id' => $user->id,
            'user_name' => $user->name,
        ]);

        // Notify the transmitting office (office that forwarded it)
        $lastMovement = $document->movements()
            ->where('to_office_id', $receivingOffice->id)
            ->whereNotNull('received_at')
            ->latest('received_at')
            ->first();

        if ($lastMovement && $lastMovement->from_office_id) {
            $transmittingOffice = Office::find($lastMovement->from_office_id);
            if ($transmittingOffice) {
                $transmitMessage = "Document #{$document->tracking_number} ({$document->title}) has been received by {$receivingOffice->name}.";
                $this->notifyOfficeUsers($transmittingOffice, $document, 'document_received_by_recipient', 'Document Received by Recipient', $transmitMessage, [
                    'from_office_id' => $transmittingOffice->id,
                    'from_office_name' => $transmittingOffice->name,
                    'to_office_id' => $receivingOffice->id,
                    'to_office_name' => $receivingOffice->name,
                ]);

                // Send email to registered office
                $this->sendEmailToRegisteredOffice($document, 'document_received_by_recipient', 'Document Received by Recipient', $transmitMessage, [
                    'from_office_id' => $transmittingOffice->id,
                    'from_office_name' => $transmittingOffice->name,
                    'to_office_id' => $receivingOffice->id,
                    'to_office_name' => $receivingOffice->name,
                ]);
            }
        }
    }

    /**
     * Notify users when document is forwarded.
     */
    public function notifyDocumentForwarded(Document $document, Office $fromOffice, Office $toOffice, User $user): void
    {
        $title = 'Document Forwarded';
        $message = "Document #{$document->tracking_number} ({$document->title}) has been forwarded from {$fromOffice->name} to {$toOffice->name}.";
        $type = 'document_forwarded';

        // Notify users in the receiving office
        $this->notifyOfficeUsers($toOffice, $document, $type, $title, $message, [
            'from_office_id' => $fromOffice->id,
            'from_office_name' => $fromOffice->name,
            'to_office_id' => $toOffice->id,
            'to_office_name' => $toOffice->name,
            'user_id' => $user->id,
            'user_name' => $user->name,
        ]);

        // Send email to registered office
        $this->sendEmailToRegisteredOffice($document, $type, $title, $message, [
            'from_office_id' => $fromOffice->id,
            'from_office_name' => $fromOffice->name,
            'to_office_id' => $toOffice->id,
            'to_office_name' => $toOffice->name,
        ]);
    }

    /**
     * Notify users when document is returned.
     */
    public function notifyDocumentReturned(Document $document, Office $fromOffice, Office $toOffice, User $user, string $reason): void
    {
        $title = 'Document Returned';
        $message = "Document #{$document->tracking_number} ({$document->title}) has been returned from {$fromOffice->name} to {$toOffice->name}. Reason: {$reason}";
        $type = 'document_returned';

        // Notify users in the receiving office (the one receiving the return)
        $this->notifyOfficeUsers($toOffice, $document, $type, $title, $message, [
            'from_office_id' => $fromOffice->id,
            'from_office_name' => $fromOffice->name,
            'to_office_id' => $toOffice->id,
            'to_office_name' => $toOffice->name,
            'reason' => $reason,
            'user_id' => $user->id,
            'user_name' => $user->name,
        ]);

        // Send email to registered office
        $this->sendEmailToRegisteredOffice($document, $type, $title, $message, [
            'from_office_id' => $fromOffice->id,
            'from_office_name' => $fromOffice->name,
            'to_office_id' => $toOffice->id,
            'to_office_name' => $toOffice->name,
            'reason' => $reason,
        ]);
    }

    /**
     * Notify users when document is routed.
     */
    public function notifyDocumentRouted(Document $document, Office $toOffice, User $user): void
    {
        $title = 'Document Routed';
        $message = "Document #{$document->tracking_number} ({$document->title}) has been routed to {$toOffice->name}.";
        $type = 'document_routed';

        // Notify users in the receiving office
        $this->notifyOfficeUsers($toOffice, $document, $type, $title, $message, [
            'to_office_id' => $toOffice->id,
            'to_office_name' => $toOffice->name,
            'user_id' => $user->id,
            'user_name' => $user->name,
        ]);

        // Send email to registered office
        $this->sendEmailToRegisteredOffice($document, $type, $title, $message, [
            'to_office_id' => $toOffice->id,
            'to_office_name' => $toOffice->name,
        ]);
    }

    /**
     * Notify users when document action is taken (reviewed, approved, etc.).
     */
    public function notifyDocumentActionTaken(Document $document, string $actionType, User $user): void
    {
        $title = 'Document Action Taken';
        $actionText = ucfirst(str_replace('_', ' ', $actionType));
        $message = "Document #{$document->tracking_number} ({$document->title}) has been {$actionText} by {$user->office->name}.";
        $type = 'document_action_taken';

        // Notify users in the current office
        $currentOffice = $document->currentOffice;
        if ($currentOffice) {
            $this->notifyOfficeUsers($currentOffice, $document, $type, $title, $message, [
                'action_type' => $actionType,
                'office_id' => $currentOffice->id,
                'office_name' => $currentOffice->name,
                'user_id' => $user->id,
                'user_name' => $user->name,
            ]);
        }

        // Send email to registered office
        $this->sendEmailToRegisteredOffice($document, $type, $title, $message, [
            'action_type' => $actionType,
            'office_id' => $currentOffice?->id,
            'office_name' => $currentOffice?->name,
        ]);
    }

    /**
     * Notify users when document is marked available for pickup.
     */
    public function notifyDocumentAvailableForPickup(Document $document, Office $office, User $user): void
    {
        $title = 'Document Available for Pickup';
        $message = "Document #{$document->tracking_number} ({$document->title}) is now available for pickup at {$office->name}.";
        $type = 'document_available_for_pickup';

        // Get next office in route
        $nextOffice = $document->getNextOffice();
        if ($nextOffice) {
            $this->notifyOfficeUsers($nextOffice, $document, $type, $title, $message, [
                'holding_office_id' => $office->id,
                'holding_office_name' => $office->name,
            ]);
        }

        // Send email to registered office
        $this->sendEmailToRegisteredOffice($document, $type, $title, $message, [
            'holding_office_id' => $office->id,
            'holding_office_name' => $office->name,
        ]);
    }

    /**
     * Notify users when document is picked up.
     */
    public function notifyDocumentPickedUp(Document $document, Office $fromOffice, Office $toOffice, User $user): void
    {
        $title = 'Document Picked Up';
        $message = "Document #{$document->tracking_number} ({$document->title}) has been picked up from {$fromOffice->name} by {$toOffice->name}.";
        $type = 'document_picked_up';

        // Notify users in the holding office (from office)
        $this->notifyOfficeUsers($fromOffice, $document, $type, $title, $message, [
            'from_office_id' => $fromOffice->id,
            'from_office_name' => $fromOffice->name,
            'to_office_id' => $toOffice->id,
            'to_office_name' => $toOffice->name,
        ]);

        // Send email to registered office
        $this->sendEmailToRegisteredOffice($document, $type, $title, $message, [
            'from_office_id' => $fromOffice->id,
            'from_office_name' => $fromOffice->name,
            'to_office_id' => $toOffice->id,
            'to_office_name' => $toOffice->name,
        ]);
    }

    /**
     * Notify users when document is completed.
     */
    public function notifyDocumentCompleted(Document $document, User $user): void
    {
        $title = 'Document Completed';
        $message = "Document #{$document->tracking_number} ({$document->title}) has completed its entire route.";
        $type = 'document_completed';

        // Notify the origin office
        $originOffice = $document->originOffice;
        if ($originOffice) {
            $this->notifyOfficeUsers($originOffice, $document, $type, $title, $message, [
                'user_id' => $user->id,
                'user_name' => $user->name,
            ]);
        }

        // Send email to registered office
        $this->sendEmailToRegisteredOffice($document, $type, $title, $message, []);
    }
}
