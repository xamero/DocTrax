<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentLog;
use App\Models\DocumentMovement;
use App\Models\Office;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    /**
     * Get document audit trail.
     */
    public function document(Request $request, Document $document): JsonResponse
    {
        $user = $request->user();

        // Check access
        if (!$user->canViewDocument($document) && !$user->isSuperAdmin()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'You do not have access to this document',
                ],
            ], 403);
        }

        $query = $document->logs()->with(['user', 'office', 'toOffice']);

        // Filter by action type
        if ($request->has('action_type')) {
            $query->where('action_type', $request->action_type);
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('created_at', '<=', $request->date_to);
        }

        $logs = $query->orderBy('created_at', 'desc')->get();

        // Calculate summary
        $totalDuration = $logs->whereNotNull('elapsed_time_seconds')->sum('elapsed_time_seconds');
        $officesVisited = $document->movements()->distinct('to_office_id')->count('to_office_id');

        return response()->json([
            'success' => true,
            'data' => [
                'document' => [
                    'id' => $document->id,
                    'tracking_number' => $document->tracking_number,
                ],
                'logs' => $logs,
                'summary' => [
                    'total_logs' => $logs->count(),
                    'total_duration_hours' => round($totalDuration / 3600, 2),
                    'offices_visited' => $officesVisited,
                ],
            ],
        ]);
    }

    /**
     * Get office performance report (admin only).
     */
    public function performance(Request $request): JsonResponse
    {
        $dateFrom = $request->get('date_from', now()->subDays(30)->startOfDay());
        $dateTo = $request->get('date_to', now()->endOfDay());

        $officeId = $request->get('office_id');

        $query = Office::query();

        if ($officeId) {
            $query->where('id', $officeId);
        }

        $offices = $query->get()->map(function ($office) use ($dateFrom, $dateTo) {
            $movements = DocumentMovement::where('to_office_id', $office->id)
                ->whereNotNull('received_at')
                ->whereBetween('moved_at', [$dateFrom, $dateTo])
                ->whereNotNull('elapsed_time_seconds')
                ->get();

            $totalDocuments = $movements->count();
            $totalHours = $movements->sum('elapsed_time_seconds') / 3600;

            $completedMovements = $movements->filter(function ($m) {
                return $m->movement_type === 'forward';
            });

            $returnedMovements = $movements->filter(function ($m) {
                return $m->movement_type === 'return';
            });

            $returnRate = $totalDocuments > 0 ? $returnedMovements->count() / $totalDocuments : 0;

            return [
                'office' => [
                    'id' => $office->id,
                    'name' => $office->name,
                    'acronym' => $office->acronym,
                ],
                'metrics' => [
                    'documents_processed' => $totalDocuments,
                    'avg_processing_hours' => $totalDocuments > 0 ? round($totalHours / $totalDocuments, 2) : 0,
                    'min_processing_hours' => $movements->min('elapsed_time_seconds') ? round($movements->min('elapsed_time_seconds') / 3600, 2) : 0,
                    'max_processing_hours' => $movements->max('elapsed_time_seconds') ? round($movements->max('elapsed_time_seconds') / 3600, 2) : 0,
                    'on_time_rate' => 1 - $returnRate, // Simplified - actual on-time would need due dates
                    'return_rate' => round($returnRate, 2),
                ],
            ];
        });

        $totalDocuments = DocumentMovement::whereBetween('moved_at', [$dateFrom, $dateTo])->count();
        $avgProcessingHours = $offices->avg('metrics.avg_processing_hours');

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $dateFrom->toIso8601String(),
                    'to' => $dateTo->toIso8601String(),
                ],
                'offices' => $offices,
                'summary' => [
                    'total_documents' => $totalDocuments,
                    'avg_processing_hours' => round($avgProcessingHours, 2),
                ],
            ],
        ]);
    }

    /**
     * Get bottleneck analysis (admin only).
     */
    public function bottlenecks(Request $request): JsonResponse
    {
        $dateFrom = $request->get('date_from', now()->subDays(30)->startOfDay());
        $dateTo = $request->get('date_to', now()->endOfDay());

        $bottlenecks = Office::with(['movementsTo' => function ($query) use ($dateFrom, $dateTo) {
            $query->whereNotNull('elapsed_time_seconds')
                  ->whereBetween('moved_at', [$dateFrom, $dateTo]);
        }])->get()->map(function ($office) {
            $movements = $office->movementsTo;
            $avgHours = $movements->avg('elapsed_time_seconds') / 3600;

            return [
                'office' => [
                    'id' => $office->id,
                    'name' => $office->name,
                ],
                'avg_processing_hours' => round($avgHours, 2),
                'document_count' => $movements->count(),
            ];
        })->sortByDesc('avg_processing_hours')->take(10)->values();

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $dateFrom->toIso8601String(),
                    'to' => $dateTo->toIso8601String(),
                ],
                'bottlenecks' => $bottlenecks,
            ],
        ]);
    }
}
