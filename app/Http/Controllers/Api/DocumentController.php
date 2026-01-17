<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

class DocumentController extends Controller
{
    public function __construct(
        private DocumentService $documentService
    ) {
    }

    /**
     * List documents for the authenticated user's office.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Document::query()
            ->with(['currentOffice', 'route', 'originOffice']);

        // Office users can only see documents at their office
        if ($user->isOfficeUser()) {
            $query->where('current_office_id', $user->office_id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('tracking_number', 'like', "%{$search}%");
            });
        }

        // Paginate
        $perPage = $request->get('per_page', 15);
        $documents = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'documents' => $documents->items(),
                'pagination' => [
                    'current_page' => $documents->currentPage(),
                    'last_page' => $documents->lastPage(),
                    'per_page' => $documents->perPage(),
                    'total' => $documents->total(),
                ],
            ],
        ]);
    }

    /**
     * Register a new document.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:500',
            'description' => 'nullable|string',
            'procurement_type' => 'required|in:shopping,small_value,competitive_bidding,negotiated,repeat_order,emergency',
            'amount' => 'required|numeric|min:0',
            'route_id' => 'required|exists:routes,id',
            'origin_office_id' => 'nullable|exists:offices,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ],
            ], 422);
        }

        try {
            $document = $this->documentService->registerDocument($validator->validated(), $request->user());

            $document->load(['currentOffice', 'route', 'originOffice']);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $document->id,
                    'tracking_number' => $document->tracking_number,
                    'title' => $document->title,
                    'status' => $document->status,
                    'qr_code_url' => $document->qr_code_path ? url('storage/' . $document->qr_code_path) : null,
                    'barcode_url' => $document->barcode_path ? url('storage/' . $document->barcode_path) : null,
                    'registered_at' => $document->registered_at,
                    'document' => $document, // Include full document for Inertia redirect
                ],
                'message' => 'Document registered successfully',
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }

    /**
     * Get document details.
     */
    public function show(Request $request, Document $document): JsonResponse
    {
        $user = $request->user();

        // Check access
        if (!$user->canViewDocument($document)) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'You do not have access to this document',
                ],
            ], 403);
        }

        $document->load([
            'route.routeOffices.office',
            'currentOffice',
            'originOffice',
            'attachments',
            'movements.fromOffice',
            'movements.toOffice',
            'movements.mover',
            'registrar',
        ]);

        return response()->json([
            'success' => true,
            'data' => $document,
        ]);
    }

    /**
     * Receive a document.
     */
    public function receive(Request $request, Document $document): JsonResponse
    {
        try {
            $this->documentService->receiveDocument($document, $request->user());

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $document->id,
                    'status' => $document->fresh()->status,
                    'received_at' => now(),
                    'current_office' => $document->currentOffice,
                ],
                'message' => 'Document received successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_STATUS',
                    'message' => $e->getMessage(),
                ],
            ], 400);
        }
    }

    /**
     * Take action on a document.
     */
    public function action(Request $request, Document $document): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action_type' => 'required|in:reviewed,approved,returned,on_hold',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ],
            ], 422);
        }

        try {
            $actionType = $validator->validated()['action_type'];
            $remarks = $validator->validated()['remarks'] ?? null;

            if ($actionType === 'approved') {
                $this->documentService->takeAction($document, $request->user(), $actionType, $remarks);
            } else {
                $this->documentService->takeAction($document, $request->user(), $actionType, $remarks);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $document->id,
                    'status' => $document->fresh()->status,
                    'last_action' => [
                        'action_type' => $actionType,
                        'remarks' => $remarks,
                        'action_date' => now(),
                    ],
                ],
                'message' => 'Action recorded successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_STATUS',
                    'message' => $e->getMessage(),
                ],
            ], 400);
        }
    }

    /**
     * Forward document to next office.
     */
    public function forward(Request $request, Document $document): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ],
            ], 422);
        }

        try {
            $this->documentService->forwardDocument($document, $request->user(), $validator->validated()['remarks'] ?? null);

            $document->refresh();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $document->id,
                    'status' => $document->status,
                    'current_office' => $document->currentOffice,
                    'forwarded_at' => now(),
                ],
                'message' => $document->isCompleted() ? 'Document completed successfully' : 'Document forwarded successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_STATUS',
                    'message' => $e->getMessage(),
                ],
            ], 400);
        }
    }

    /**
     * Return document to previous office.
     */
    public function return(Request $request, Document $document): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'return_reason' => 'required|string',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ],
            ], 422);
        }

        try {
            $this->documentService->returnDocument(
                $document,
                $request->user(),
                $validator->validated()['return_reason'],
                $validator->validated()['remarks'] ?? null
            );

            $document->refresh();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $document->id,
                    'status' => $document->status,
                    'current_office' => $document->currentOffice,
                    'return_reason' => $validator->validated()['return_reason'],
                    'returned_at' => now(),
                ],
                'message' => 'Document returned successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_STATUS',
                    'message' => $e->getMessage(),
                ],
            ], 400);
        }
    }

    /**
     * Upload attachment to document.
     */
    public function uploadAttachment(Request $request, Document $document): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:51200|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg',
            'file_type' => 'required|in:request_letter,justification,bac_resolution,bid_documents,other',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ],
            ], 422);
        }

        try {
            /** @var UploadedFile $file */
            $file = $request->file('file');
            $attachment = $this->documentService->uploadAttachment(
                $document,
                $file,
                $validator->validated()['file_type'],
                $request->user(),
                $validator->validated()['description'] ?? null
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $attachment->id,
                    'file_name' => $attachment->file_name,
                    'original_name' => $attachment->original_name,
                    'file_size' => $attachment->file_size,
                    'file_type' => $attachment->file_type,
                    'download_url' => url('/api/documents/' . $document->id . '/attachments/' . $attachment->id . '/download'),
                ],
                'message' => 'Attachment uploaded successfully',
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => $e->getMessage(),
                ],
            ], 500);
        }
    }
}
