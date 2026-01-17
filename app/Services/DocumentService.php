<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\DocumentLog;
use App\Models\DocumentMovement;
use App\Models\Office;
use App\Models\Route;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\QrBarcodeService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentService
{
    public function __construct(
        private QrBarcodeService $qrBarcodeService,
        private NotificationService $notificationService
    ) {
    }

    /**
     * Register a new document in the system.
     */
    public function registerDocument(array $data, User $user): Document
    {
        return DB::transaction(function () use ($data, $user) {
            // Generate tracking number
            $trackingNumber = $this->generateTrackingNumber();

            // Get route
            $route = Route::findOrFail($data['route_id']);

            // Get first office in route
            $firstOffice = $route->firstOffice();
            if (!$firstOffice) {
                throw new \Exception('Route has no offices assigned.');
            }

            // Determine origin office (initiating office)
            $originOfficeId = $user->office_id ?? $data['origin_office_id'] ?? $firstOffice->id;

            // Create document
            // Note: current_office_id is set to origin office initially
            // When document is routed, it will be updated to first office in route
            $document = Document::create([
                'tracking_number' => $trackingNumber,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'procurement_type' => $data['procurement_type'],
                'amount' => $data['amount'] ?? 0,
                'route_id' => $route->id,
                'origin_office_id' => $originOfficeId,
                'current_office_id' => $originOfficeId, // Initially at origin office
                'status' => 'registered',
                'registered_by' => $user->id,
                'registered_at' => now(),
            ]);

            // Generate QR code and barcode
            $codes = $this->qrBarcodeService->generateBoth($document);
            $document->update([
                'qr_code_path' => $codes['qr_code_path'],
                'barcode_path' => $codes['barcode_path'],
            ]);

            // Create initial movement (document at origin office)
            $originOffice = Office::findOrFail($originOfficeId);
            $this->createInitialMovement($document, $originOffice, $user);

            // Handle attachments if provided
            if (isset($data['attachments']) && is_array($data['attachments'])) {
                foreach ($data['attachments'] as $attachmentName) {
                    if (!empty(trim($attachmentName))) {
                        $this->createAttachment($document, trim($attachmentName), $user);
                    }
                }
            }

            // Log document registration
            $this->logAction($document, $user, 'document_registered', 'Document registered in system', [
                'previous_status' => null,
                'new_status' => 'registered',
            ]);

            // Keep status as 'registered' - initiating office will route it when ready
            // Status will change to 'in_transit' when initiating office clicks "Route"

            return $document->fresh();
        });
    }

    /**
     * Unregister (soft delete) a document.
     * Only allowed if document hasn't been received by any other office.
     */
    public function unregisterDocument(Document $document, User $user): void
    {
        if ($document->registered_by !== $user->id) {
            throw new \Exception('Only the registering office can unregister the document.');
        }

        // Document must still be in registered status (not routed yet)
        if ($document->status !== 'registered') {
            throw new \Exception('Cannot unregister document that has already been routed.');
        }

        // Check if document has been received by any office (any movement with received_at set)
        $hasBeenReceived = $document->movements()
            ->whereNotNull('received_at')
            ->exists();

        if ($hasBeenReceived) {
            throw new \Exception('Cannot unregister document that has been received by another office.');
        }

        DB::transaction(function () use ($document, $user) {
            // Log before deletion
            $this->logAction($document, $user, 'document_unregistered', 'Document unregistered and removed from system', [
                'previous_status' => $document->status,
                'new_status' => null,
            ]);

            // Soft delete
            $document->delete();
        });
    }

    /**
     * Route a document from the initiating office to the first office in the route.
     */
    public function routeDocument(Document $document, User $user, ?string $remarks = null): void
    {
        if ($document->status !== 'registered') {
            throw new \Exception('Document must be in registered status to be routed.');
        }

        if ($document->registered_by !== $user->id) {
            throw new \Exception('Only the initiating office can route the document.');
        }

        DB::transaction(function () use ($document, $user, $remarks) {
            $firstOffice = $document->route->firstOffice();
            if (!$firstOffice) {
                throw new \Exception('Route has no offices assigned.');
            }

            // Update status to in_transit and assign to first office
            $previousStatus = $document->status;
            $document->update([
                'status' => 'in_transit',
                'current_office_id' => $firstOffice->id,
            ]);

            // Update or create movement from origin office to first office
            $initialMovement = $document->movements()
                ->where('movement_type', 'initial')
                ->first();

            if ($initialMovement) {
                // Update initial movement to show routing from origin to first office
                $initialMovement->update([
                    'from_office_id' => $document->origin_office_id,
                    'to_office_id' => $firstOffice->id,
                    'movement_type' => 'forward', // Change from 'initial' to 'forward'
                    'remarks' => $remarks,
                    'moved_at' => now(), // Update moved_at to routing time
                ]);
            } else {
                // Create movement from origin office to first office
                $this->createMovement(
                    $document,
                    $document->originOffice,
                    $firstOffice,
                    'forward',
                    $user,
                    $remarks
                );
            }

            // Log action
            $this->logAction($document, $user, 'document_routed', "Document routed to {$firstOffice->name}", [
                'previous_status' => $previousStatus,
                'new_status' => 'in_transit',
                'to_office_id' => $firstOffice->id,
                'remarks' => $remarks,
            ]);

            // Send notifications
            $this->notificationService->notifyDocumentRouted(
                $document->fresh(),
                $firstOffice,
                $user
            );
        });
    }

    /**
     * Receive a document at an office.
     */
    public function receiveDocument(Document $document, User $user): void
    {
        if ($document->status !== 'in_transit') {
            throw new \Exception('Document must be in transit to be received.');
        }

        if ($document->current_office_id !== $user->office_id) {
            throw new \Exception('Document is not assigned to your office.');
        }

        DB::transaction(function () use ($document, $user) {
            $previousStatus = $document->status;

            // Calculate elapsed time from previous office
            $elapsedTime = $this->calculateElapsedTime($document);

            // Update movement received_at
            $lastMovement = $document->movements()
                ->where('to_office_id', $document->current_office_id)
                ->whereNull('received_at')
                ->latest('moved_at')
                ->first();

            if ($lastMovement) {
                // Ensure elapsed time is non-negative and within valid range
                $elapsedTimeSeconds = max(0, min($elapsedTime ?? 0, 2147483647)); // Max INT value for MySQL
                
                $lastMovement->update([
                    'received_at' => now(),
                    'elapsed_time_seconds' => $elapsedTimeSeconds > 0 ? $elapsedTimeSeconds : null,
                ]);
            }

            // Update document status
            $document->update(['status' => 'received']);

            // Log action
            $this->logAction($document, $user, 'document_received', "Document received by {$user->office->name}", [
                'previous_status' => $previousStatus,
                'new_status' => 'received',
                'elapsed_time_seconds' => $elapsedTime,
            ]);

            // Send notifications
            $this->notificationService->notifyDocumentReceived(
                $document->fresh(),
                $user->office,
                $user
            );
        });
    }

    /**
     * Take action on a document (review, approve, etc.).
     */
    public function takeAction(Document $document, User $user, string $actionType, ?string $remarks = null): void
    {
        if ($document->current_office_id !== $user->office_id) {
            throw new \Exception('Document is not assigned to your office.');
        }

        $previousStatus = $document->status;
        $newStatus = $this->getStatusForAction($actionType);

        DB::transaction(function () use ($document, $user, $actionType, $remarks, $previousStatus, $newStatus) {
            $document->update(['status' => $newStatus]);

            $this->logAction($document, $user, 'document_reviewed', ucfirst($actionType) . ' by office', [
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'remarks' => $remarks,
            ]);

            // Send notifications
            $this->notificationService->notifyDocumentActionTaken(
                $document->fresh(),
                $actionType,
                $user
            );
        });
    }

    /**
     * Mark document as available for pickup by next office.
     */
    public function markAvailableForPickup(Document $document, User $user, ?string $remarks = null): void
    {
        if (!$document->canBeForwarded()) {
            throw new \Exception('Document cannot be marked for pickup in current status.');
        }

        if ($document->current_office_id !== $user->office_id) {
            throw new \Exception('Document is not assigned to your office.');
        }

        DB::transaction(function () use ($document, $user, $remarks) {
            $previousStatus = $document->status;
            $document->update(['status' => 'available_for_pickup']);

            $this->logAction($document, $user, 'document_available_for_pickup', 'Document marked as available for pickup by next office', [
                'previous_status' => $previousStatus,
                'new_status' => 'available_for_pickup',
                'remarks' => $remarks,
            ]);

            // Send notifications
            $this->notificationService->notifyDocumentAvailableForPickup(
                $document->fresh(),
                $user->office,
                $user
            );
        });
    }

    /**
     * Pick up document from holding office (next office picks up).
     */
    public function pickupDocument(Document $document, User $user, ?string $remarks = null): void
    {
        if ($document->status !== 'available_for_pickup') {
            throw new \Exception('Document is not available for pickup.');
        }

        // Document should be at the holding office (not at user's office yet)
        if ($document->current_office_id === $user->office_id) {
            throw new \Exception('Document is already at your office.');
        }

        // Get the holding office
        $holdingOffice = $document->currentOffice;
        if (!$holdingOffice) {
            throw new \Exception('Cannot determine holding office.');
        }

        // Verify user's office is the next office in route
        $holdingRouteOffice = $document->route->routeOffices()
            ->where('office_id', $holdingOffice->id)
            ->first();

        if (!$holdingRouteOffice) {
            throw new \Exception('Holding office is not in the route.');
        }

        $nextOffice = $document->route->getNextOffice($holdingRouteOffice->sequence);

        if (!$nextOffice || $nextOffice->id !== $user->office_id) {
            throw new \Exception('You are not the next office in the route to pick up this document.');
        }

        DB::transaction(function () use ($document, $user, $holdingOffice, $remarks) {
            // Document is now at the picking office
            $document->update([
                'status' => 'received',
                'current_office_id' => $user->office_id,
            ]);

            // Create pickup movement (from holding office to picking office)
            $movement = $this->createMovement($document, $holdingOffice, $user->office, 'pickup', $user, $remarks);

            // Mark movement as received immediately (picked up)
            $movement->update([
                'received_at' => now(),
                'elapsed_time_seconds' => 0, // Picked up immediately
            ]);

            $this->logAction($document, $user, 'document_picked_up', "Document picked up from {$holdingOffice->name} by {$user->office->name}", [
                'previous_status' => 'available_for_pickup',
                'new_status' => 'received',
                'from_office_id' => $holdingOffice->id,
                'to_office_id' => $user->office_id,
                'initiated_by' => 'picker',
                'initiated_by_office' => $user->office->name,
                'remarks' => $remarks,
            ]);

            // Send notifications
            $this->notificationService->notifyDocumentPickedUp(
                $document->fresh(),
                $holdingOffice,
                $user->office,
                $user
            );
        });
    }

    /**
     * Forward document to next office.
     */
    public function forwardDocument(Document $document, User $user, ?string $remarks = null): void
    {
        if (!$document->canBeForwarded()) {
            throw new \Exception('Document cannot be forwarded in current status.');
        }

        if ($document->current_office_id !== $user->office_id) {
            throw new \Exception('Document is not assigned to your office.');
        }

        DB::transaction(function () use ($document, $user, $remarks) {
            $nextOffice = $document->getNextOffice();

            if (!$nextOffice) {
                // Document completed
                $document->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                    'current_office_id' => null,
                ]);

                $this->logAction($document, $user, 'document_completed', 'Document completed entire route', [
                    'previous_status' => $document->status,
                    'new_status' => 'completed',
                ]);

                // Send notifications
                $this->notificationService->notifyDocumentCompleted(
                    $document->fresh(),
                    $user
                );
            } else {
                // Forward to next office
                $fromOffice = $document->current_office;
                $document->update([
                    'status' => 'in_transit',
                    'current_office_id' => $nextOffice->id,
                ]);

                // Create movement
                $this->createMovement($document, $fromOffice, $nextOffice, 'forward', $user, $remarks);

                $this->logAction($document, $user, 'document_forwarded', "Document forwarded to {$nextOffice->name}", [
                    'previous_status' => 'approved',
                    'new_status' => 'in_transit',
                    'to_office_id' => $nextOffice->id,
                ]);

                // Send notifications
                $this->notificationService->notifyDocumentForwarded(
                    $document->fresh(),
                    $fromOffice,
                    $nextOffice,
                    $user
                );
            }
        });
    }

    /**
     * Return document to previous office, sender, or end user.
     */
    public function returnDocument(Document $document, User $user, string $returnType, string $reason, ?string $remarks = null): void
    {
        if (!$document->canBeReturned()) {
            throw new \Exception('Document cannot be returned in current status.');
        }

        if ($document->current_office_id !== $user->office_id) {
            throw new \Exception('Document is not assigned to your office.');
        }

        DB::transaction(function () use ($document, $user, $returnType, $reason, $remarks) {
            $fromOffice = $document->current_office;
            $toOffice = null;
            $targetDescription = '';

            switch ($returnType) {
                case 'previous_office':
                    $toOffice = $document->getPreviousOffice();
                    if (!$toOffice) {
                        throw new \Exception('Cannot return from first office in route.');
                    }
                    $targetDescription = $toOffice->name;
                    break;

                case 'sender':
                    // Return to the office that forwarded this document to current office
                    $lastForwardMovement = $document->movements()
                        ->where('to_office_id', $document->current_office_id)
                        ->where('movement_type', 'forward')
                        ->latest('moved_at')
                        ->first();
                    
                    if (!$lastForwardMovement || !$lastForwardMovement->from_office_id) {
                        // Fall back to previous office if no sender found
                        $toOffice = $document->getPreviousOffice();
                    } else {
                        $toOffice = Office::find($lastForwardMovement->from_office_id);
                    }
                    
                    if (!$toOffice) {
                        throw new \Exception('Cannot determine sender office.');
                    }
                    $targetDescription = $toOffice->name . ' (sender)';
                    break;

                case 'end_user':
                    // Return to the initiating office (origin office)
                    $toOffice = $document->originOffice;
                    if (!$toOffice) {
                        throw new \Exception('Cannot determine end user office.');
                    }
                    $targetDescription = $toOffice->name . ' (end user)';
                    break;

                default:
                    throw new \Exception('Invalid return type.');
            }

            $document->update([
                'status' => 'in_transit',
                'current_office_id' => $toOffice->id,
            ]);

            // Create movement
            $this->createMovement($document, $fromOffice, $toOffice, 'return', $user, $remarks);

            $this->logAction($document, $user, 'document_returned', "Document returned to {$targetDescription}: {$reason}", [
                'previous_status' => $document->status,
                'new_status' => 'in_transit',
                'return_type' => $returnType,
                'to_office_id' => $toOffice->id,
                'return_reason' => $reason,
                'remarks' => $remarks,
            ]);

            // Send notifications
            $this->notificationService->notifyDocumentReturned(
                $document->fresh(),
                $fromOffice,
                $toOffice,
                $user,
                $reason
            );
        });
    }

    /**
     * Upload attachment to document.
     */
    public function uploadAttachment(Document $document, UploadedFile $file, string $fileType, User $user, ?string $description = null): DocumentAttachment
    {
        $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $filePath = $file->storeAs('documents/' . $document->id, $fileName, 'public');

        $attachment = DocumentAttachment::create([
            'document_id' => $document->id,
            'file_name' => $fileName,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'file_type' => $fileType,
            'uploaded_by' => $user->id,
            'description' => $description,
        ]);

        $this->logAction($document, $user, 'attachment_uploaded', "Attachment uploaded: {$file->getClientOriginalName()}", [
            'attachment_id' => $attachment->id,
        ]);

        return $attachment;
    }

    /**
     * Generate tracking number.
     */
    private function generateTrackingNumber(): string
    {
        $year = date('Y');
        $lastDocument = Document::whereYear('created_at', $year)
            ->orderBy('id', 'desc')
            ->first();

        $sequence = $lastDocument ? ((int) substr($lastDocument->tracking_number, -6)) + 1 : 1;

        return sprintf('BAC-%s-%06d', $year, $sequence);
    }

    /**
     * Create initial movement for document.
     */
    private function createInitialMovement(Document $document, Office $office, User $user): void
    {
        DocumentMovement::create([
            'document_id' => $document->id,
            'from_office_id' => null,
            'to_office_id' => $office->id,
            'movement_type' => 'initial',
            'moved_by' => $user->id,
            'moved_at' => now(),
            'received_at' => null,
        ]);
    }

    /**
     * Create movement record.
     */
    private function createMovement(Document $document, ?Office $fromOffice, Office $toOffice, string $type, User $user, ?string $remarks = null): DocumentMovement
    {
        $actionDescriptions = [
            'forward' => 'Forwarded to next office',
            'pickup' => 'Picked up by next office',
            'return' => 'Returned to previous office',
            'initial' => 'Initial assignment',
        ];

        return DocumentMovement::create([
            'document_id' => $document->id,
            'from_office_id' => $fromOffice?->id,
            'to_office_id' => $toOffice->id,
            'movement_type' => $type,
            'action_taken' => $actionDescriptions[$type] ?? 'Document moved',
            'remarks' => $remarks,
            'moved_by' => $user->id,
            'moved_at' => now(),
            'received_at' => null,
        ]);
    }

    /**
     * Calculate elapsed time from when document left previous office to current time.
     * This measures transit time between offices.
     */
    private function calculateElapsedTime(Document $document): ?int
    {
        // Find the movement that brought the document to current office
        $currentMovement = $document->movements()
            ->where('to_office_id', $document->current_office_id)
            ->whereNull('received_at')
            ->latest('moved_at')
            ->first();

        if (!$currentMovement) {
            // Fallback: use registered_at if no movement found
            $startTime = $document->registered_at ?? now();
        } else {
            // Use moved_at as the start time (when document left previous office)
            $startTime = $currentMovement->moved_at;
        }

        // Calculate elapsed time, ensuring it's non-negative
        // diffInSeconds() returns absolute difference by default, but we'll ensure it's positive
        $elapsedSeconds = abs(now()->diffInSeconds($startTime, false));
        
        // If too large (exceeds MySQL UNSIGNED INT max), return null
        // MySQL UNSIGNED INT max is 4294967295, but we'll use a safe limit
        if ($elapsedSeconds > 2147483647) { // Safe limit for UNSIGNED INT
            return null;
        }

        return $elapsedSeconds;
    }

    /**
     * Create an attachment record for a document.
     * This stores the attachment name and tracks who added it and when.
     */
    private function createAttachment(Document $document, string $attachmentName, User $user): DocumentAttachment
    {
        // Generate a sanitized file name from the attachment name
        $sanitizedFileName = Str::slug($attachmentName) . '_' . time();

        $attachment = DocumentAttachment::create([
            'document_id' => $document->id,
            'file_name' => $sanitizedFileName,
            'original_name' => $attachmentName,
            'file_path' => '', // Placeholder - actual file path if file is uploaded later
            'file_size' => 0, // Placeholder - actual file size if file is uploaded later
            'mime_type' => 'application/unknown', // Placeholder
            'file_type' => 'other',
            'uploaded_by' => $user->id,
            'description' => $attachmentName,
        ]);

        // Log attachment addition
        $this->logAction($document, $user, 'attachment_uploaded', "Attachment added: {$attachmentName}", [
            'attachment_id' => $attachment->id,
            'attachment_name' => $attachmentName,
        ]);

        return $attachment;
    }

    /**
     * Get status for action type.
     */
    private function getStatusForAction(string $actionType): string
    {
        return match ($actionType) {
            'approved' => 'approved',
            'reviewed' => 'under_review',
            'on_hold' => 'under_review',
            default => 'under_review',
        };
    }

    /**
     * Log action to audit trail.
     */
    private function logAction(Document $document, ?User $user, string $actionType, string $description, array $data = []): void
    {
        DocumentLog::create([
            'document_id' => $document->id,
            'user_id' => $user?->id,
            'office_id' => $user?->office_id ?? $document->current_office_id,
            'to_office_id' => $data['to_office_id'] ?? null,
            'action_type' => $actionType,
            'action_description' => $description,
            'previous_status' => $data['previous_status'] ?? $document->status,
            'new_status' => $data['new_status'] ?? $document->status,
            'remarks' => $data['remarks'] ?? null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'elapsed_time_seconds' => $data['elapsed_time_seconds'] ?? null,
            'metadata' => $data,
            'created_at' => now(), // Explicitly set using Laravel's timezone-aware now() helper
        ]);
    }
}
