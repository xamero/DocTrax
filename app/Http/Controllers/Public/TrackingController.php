<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class TrackingController extends Controller
{
    /**
     * Public tracking page - view document status without authentication.
     */
    public function show(Request $request, string $trackingNumber): JsonResponse
    {
        // Rate limiting: 10 requests per minute per IP
        $key = 'track:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'RATE_LIMIT_EXCEEDED',
                    'message' => 'Too many requests. Please try again later.',
                ],
            ], 429);
        }

        RateLimiter::hit($key, 60); // 60 seconds = 1 minute

        // Find document
        $document = Document::where('tracking_number', $trackingNumber)->first();

        if (!$document) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Document not found',
                ],
            ], 404);
        }

        // Load relationships
        $document->load([
            'currentOffice',
            'route.routeOffices' => function ($query) {
                $query->orderBy('sequence');
            },
            'route.routeOffices.office',
        ]);

        // Get public timeline (office sequence only, no sensitive data)
        $timeline = [];
        $movements = $document->movements()
            ->whereNotNull('received_at')
            ->with(['fromOffice', 'toOffice'])
            ->orderBy('received_at')
            ->get();

        foreach ($movements as $movement) {
            $timeline[] = [
                'office' => $movement->toOffice->name,
                'status' => $movement->moved_at < now() ? 'completed' : 'current',
                'date' => $movement->received_at->toIso8601String(),
                'duration_hours' => $movement->elapsed_time_seconds ? round($movement->elapsed_time_seconds / 3600, 2) : null,
            ];
        }

        // Log public tracking view
        DocumentLog::create([
            'document_id' => $document->id,
            'user_id' => null,
            'office_id' => null,
            'action_type' => 'tracking_viewed',
            'action_description' => 'Document tracked via public page',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'tracking_number' => $document->tracking_number,
                'title' => $document->title,
                'status' => $document->status,
                'current_office' => $document->currentOffice ? [
                    'id' => $document->currentOffice->id,
                    'name' => $document->currentOffice->name,
                    'acronym' => $document->currentOffice->acronym,
                ] : null,
                'timeline' => $timeline,
                'registered_at' => $document->registered_at->toIso8601String(),
                'last_updated' => $document->updated_at->toIso8601String(),
            ],
        ]);
    }
}
