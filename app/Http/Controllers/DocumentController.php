<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Route;
use App\Services\DocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Validator;

class DocumentController extends Controller
{
    public function __construct(
        private DocumentService $documentService
    ) {
    }

    /**
     * Display kanban-style summary report.
     */
    public function summary(Request $request): Response
    {
        $user = $request->user();
        $viewMode = $request->get('view', 'status'); // 'status' or 'office'

        $query = Document::query()
            ->with(['currentOffice', 'route', 'originOffice']);

        // Office users can only see documents they have access to
        if ($user->isOfficeUser() && $user->office_id) {
            $query->where(function ($q) use ($user) {
                $q->where('current_office_id', $user->office_id)
                  ->orWhere('registered_by', $user->id)
                  ->orWhereHas('movements', function ($mq) use ($user) {
                      $mq->where('to_office_id', $user->office_id);
                  });
            });
        }

        $documents = $query->orderBy('updated_at', 'desc')->get();

        if ($viewMode === 'office') {
            // Group by office
            $columns = \App\Models\Office::where('is_active', true)
                ->orderBy('display_order')
                ->orderBy('name')
                ->get()
                ->map(function ($office) use ($documents) {
                    return [
                        'id' => $office->id,
                        'title' => $office->name,
                        'acronym' => $office->acronym,
                        'type' => 'office',
                        'documents' => $documents->filter(function ($doc) use ($office) {
                            return $doc->current_office_id === $office->id;
                        })->values()->map(function ($doc) {
                            return [
                                'id' => $doc->id,
                                'tracking_number' => $doc->tracking_number,
                                'title' => $doc->title,
                                'status' => $doc->status,
                                'amount' => $doc->amount,
                                'procurement_type' => $doc->procurement_type,
                                'registered_at' => $doc->registered_at?->toDateTimeString(),
                                'route' => $doc->route ? [
                                    'name' => $doc->route->name,
                                ] : null,
                            ];
                        })->toArray(),
                    ];
                })->toArray();
        } else {
            // Group by status
            $statuses = [
                'registered' => 'Registered',
                'in_transit' => 'In Transit',
                'received' => 'Received',
                'under_review' => 'Under Review',
                'approved' => 'Approved',
                'available_for_pickup' => 'Available for Pickup',
                'returned' => 'Returned',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
            ];

            $columns = collect($statuses)->map(function ($label, $status) use ($documents) {
                return [
                    'id' => $status,
                    'title' => $label,
                    'type' => 'status',
                    'documents' => $documents->filter(function ($doc) use ($status) {
                        return $doc->status === $status;
                    })->values()->map(function ($doc) {
                        return [
                            'id' => $doc->id,
                            'tracking_number' => $doc->tracking_number,
                            'title' => $doc->title,
                            'status' => $doc->status,
                            'amount' => $doc->amount,
                            'procurement_type' => $doc->procurement_type,
                            'registered_at' => $doc->registered_at?->toDateTimeString(),
                            'current_office' => $doc->currentOffice ? [
                                'name' => $doc->currentOffice->name,
                                'acronym' => $doc->currentOffice->acronym,
                            ] : null,
                            'route' => $doc->route ? [
                                'name' => $doc->route->name,
                            ] : null,
                        ];
                    })->toArray(),
                ];
            })->values()->toArray();
        }

        return Inertia::render('documents/summary', [
            'columns' => $columns,
            'viewMode' => $viewMode,
            'totalDocuments' => $documents->count(),
        ]);
    }

    /**
     * Display a listing of documents.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $query = Document::query()
            ->with(['currentOffice', 'route', 'originOffice']);

        // Office users visibility rules:
        // 1. Documents at their office (current_office_id matches)
        // 2. Documents they registered (registered_by matches) - for "registered" status
        if ($user->isOfficeUser()) {
            $query->where(function ($q) use ($user) {
                $q->where('current_office_id', $user->office_id)
                  ->orWhere(function ($subQ) use ($user) {
                      // Allow viewing registered documents they created
                      $subQ->where('registered_by', $user->id)
                           ->where('status', 'registered');
                  });
            });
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

        // Get routes for modal
        $routes = Route::where('is_active', true)
            ->with(['routeOffices.office'])
            ->orderBy('name')
            ->get()
            ->map(function ($route) {
                return [
                    'id' => $route->id,
                    'code' => $route->code,
                    'name' => $route->name,
                    'description' => $route->description,
                    'procurement_type' => $route->procurement_type,
                    'min_amount' => $route->min_amount,
                    'max_amount' => $route->max_amount,
                    'offices' => $route->routeOffices->map(function ($routeOffice) {
                        return [
                            'id' => $routeOffice->id,
                            'sequence' => $routeOffice->sequence,
                            'office' => [
                                'id' => $routeOffice->office->id,
                                'name' => $routeOffice->office->name,
                                'acronym' => $routeOffice->office->acronym,
                            ],
                        ];
                    })->toArray(),
                ];
            });

        return Inertia::render('documents/index', [
            'documents' => $documents->items(),
            'pagination' => [
                'current_page' => $documents->currentPage(),
                'last_page' => $documents->lastPage(),
                'per_page' => $documents->perPage(),
                'total' => $documents->total(),
            ],
            'search' => $request->get('search', ''),
            'routes' => $routes,
        ]);
    }

    /**
     * Show the form for creating a new document.
     */
    public function create(Request $request): Response
    {
        $routes = Route::where('is_active', true)
            ->with(['routeOffices.office'])
            ->orderBy('name')
            ->get();

        return Inertia::render('documents/create', [
            'routes' => $routes,
        ]);
    }

    /**
     * Display the specified document.
     */
    public function show(Request $request, Document $document): Response
    {
        $user = $request->user();

        // Check access
        if (!$user->canViewDocument($document)) {
            abort(403, 'You do not have access to this document');
        }

        $document->load([
            'route.routeOffices.office',
            'currentOffice',
            'originOffice',
            'attachments',
            'movements.fromOffice',
            'movements.toOffice',
            'movements.mover',
            'logs.user',
            'logs.office',
            'registrar',
        ]);

        // Calculate elapsed time for movements
        $document->movements->each(function ($movement) {
            if ($movement->elapsed_time_seconds) {
                $movement->elapsed_time_hours = round($movement->elapsed_time_seconds / 3600, 2);
            }
        });

        // Check permissions
        $canReceive = $document->status === 'in_transit' 
            && $document->current_office_id 
            && $user->office_id 
            && $document->current_office_id === $user->office_id;

        // Check if user can pick up document
        $canPickup = false;
        if ($document->status === 'available_for_pickup' && $document->current_office_id && $user->office_id) {
            $holdingOffice = $document->currentOffice;
            if ($holdingOffice) {
                $holdingRouteOffice = $document->route->routeOffices()
                    ->where('office_id', $holdingOffice->id)
                    ->first();
                
                if ($holdingRouteOffice) {
                    $nextOffice = $document->route->getNextOffice($holdingRouteOffice->sequence);
                    $canPickup = $nextOffice && $nextOffice->id === $user->office_id;
                }
            }
        }

        // Check if user can unregister document
        $canUnregister = false;
        if ($document->status === 'registered' && $document->registered_by === $user->id) {
            // Check if document has been received by any office other than origin
            $hasBeenReceived = $document->movements()
                ->where('movement_type', '!=', 'initial')
                ->where('received_at', '!=', null)
                ->exists();
            $canUnregister = !$hasBeenReceived;
        }

        // Check if user can forward document (must be at user's office and in approved status)
        $canForward = $document->status === 'approved'
            && $document->current_office_id
            && $user->office_id
            && $document->current_office_id === $user->office_id;

        // Check if user can mark document as available for pickup (must be at user's office and in approved status)
        $canMarkAvailableForPickup = $document->status === 'approved'
            && $document->current_office_id
            && $user->office_id
            && $document->current_office_id === $user->office_id;

        // Check if user can take action (must be at user's office and in received/under_review status)
        $canAction = ($document->status === 'received' || $document->status === 'under_review')
            && $document->current_office_id
            && $user->office_id
            && $document->current_office_id === $user->office_id;

        // Check if user can return document (must be at user's office and in received/under_review status)
        $canReturn = ($document->status === 'received' || $document->status === 'under_review')
            && $document->current_office_id
            && $user->office_id
            && $document->current_office_id === $user->office_id;

        // Build route progress for visualization - start with origin office
        $routeProgress = [];
        if ($document->route && $document->route->routeOffices) {
            $routeOffices = $document->route->routeOffices->sortBy('sequence');
            $visitedOfficeIds = $document->movements()
                ->whereNotNull('received_at')
                ->pluck('to_office_id')
                ->unique()
                ->toArray();

            $completedOfficeIds = collect($document->logs)
                ->where('action_type', 'document_approved')
                ->pluck('office_id')
                ->unique()
                ->toArray();

            // Add origin office at the beginning (marked as completed since document was registered there)
            if ($document->originOffice) {
                $routeProgress[] = [
                    'sequence' => 0,
                    'office_id' => $document->originOffice->id,
                    'office_name' => $document->originOffice->name,
                    'office_acronym' => $document->originOffice->acronym,
                    'is_visited' => true,
                    'is_completed' => true,
                    'is_current' => false,
                    'is_in_transit_to' => false,
                    'is_origin' => true,
                ];
            }

            $currentOfficeIndex = -1;
            foreach ($routeOffices as $index => $routeOffice) {
                if ($document->current_office_id === $routeOffice->office_id) {
                    $currentOfficeIndex = $index;
                }
            }

            foreach ($routeOffices as $index => $routeOffice) {
                $officeId = $routeOffice->office_id;
                $isVisited = in_array($officeId, $visitedOfficeIds);
                $isCompleted = in_array($officeId, $completedOfficeIds);
                $isCurrent = $document->current_office_id === $officeId;
                
                // Document is in transit to this office if:
                // - Status is in_transit AND
                // - Previous office in route is the current office AND
                // - This office hasn't received it yet
                $isInTransitTo = false;
                if ($document->status === 'in_transit' && $currentOfficeIndex !== -1) {
                    // Check if previous office (including origin) is current
                    $previousIsCurrent = false;
                    if ($index === 0 && $document->originOffice && $document->current_office_id === $document->originOffice->id) {
                        $previousIsCurrent = true;
                    } elseif ($index > 0 && $currentOfficeIndex === $index - 1) {
                        $previousIsCurrent = true;
                    }
                    
                    if ($previousIsCurrent && !$isVisited) {
                        $isInTransitTo = true;
                    }
                }

                $routeProgress[] = [
                    'sequence' => $routeOffice->sequence,
                    'office_id' => $officeId,
                    'office_name' => $routeOffice->office->name,
                    'office_acronym' => $routeOffice->office->acronym,
                    'is_visited' => $isVisited,
                    'is_completed' => $isCompleted,
                    'is_current' => $isCurrent,
                    'is_in_transit_to' => $isInTransitTo,
                    'is_origin' => false,
                ];
            }
        }

        return Inertia::render('documents/show', [
            'document' => $document,
            'canRouteDocument' => $document->status === 'registered' && $document->registered_by === $user->id,
            'canReceiveDocument' => $canReceive,
            'canPickupDocument' => $canPickup,
            'canUnregisterDocument' => $canUnregister,
            'canForwardDocument' => $canForward,
            'canMarkAvailableForPickup' => $canMarkAvailableForPickup,
            'canActionDocument' => $canAction,
            'canReturnDocument' => $canReturn,
            'routeProgress' => $routeProgress,
        ]);
    }

    /**
     * Store a newly created document.
     */
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:500',
            'description' => 'nullable|string',
            'procurement_type' => 'required|in:shopping,small_value,competitive_bidding,negotiated,repeat_order,emergency',
            'amount' => 'required|numeric|min:0',
            'route_id' => 'required|exists:routes,id',
            'origin_office_id' => 'nullable|exists:offices,id',
            'attachments' => 'nullable|array',
            'attachments.*' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $document = $this->documentService->registerDocument($validator->validated(), $request->user());

            return redirect()->route('documents.show', $document->id)
                ->with('success', 'Document registered successfully');
        } catch (\Exception $e) {
            return back()
                ->withErrors(['submit' => $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Receive a document at the current office.
     */
    public function receive(Request $request, Document $document): RedirectResponse
    {
        try {
            $this->documentService->receiveDocument($document, $request->user());

            return back()->with('success', 'Document received successfully');
        } catch (\Exception $e) {
            return back()->withErrors(['receive' => $e->getMessage()]);
        }
    }

    /**
     * Take action on a document (approve/reject).
     */
    public function action(Request $request, Document $document): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'action_type' => 'required|in:approved,reviewed,under_review',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $this->documentService->takeAction(
                $document,
                $request->user(),
                $validator->validated()['action_type'],
                $validator->validated()['remarks'] ?? null
            );

            return back()->with('success', 'Action taken successfully');
        } catch (\Exception $e) {
            return back()->withErrors(['action' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Mark document as available for pickup.
     */
    public function markAvailableForPickup(Request $request, Document $document): RedirectResponse
    {
        $user = $request->user();

        // Check if user can view the document
        if (!$user->canViewDocument($document)) {
            abort(403, 'You do not have access to this document');
        }

        $validator = Validator::make($request->all(), [
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $this->documentService->markAvailableForPickup(
                $document,
                $user,
                $validator->validated()['remarks'] ?? null
            );

            return back()->with('success', 'Document marked as available for pickup');
        } catch (\Exception $e) {
            return back()->withErrors(['pickup' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Pick up document from holding office.
     */
    public function pickup(Request $request, Document $document): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $this->documentService->pickupDocument(
                $document,
                $request->user(),
                $validator->validated()['remarks'] ?? null
            );

            return back()->with('success', 'Document picked up successfully');
        } catch (\Exception $e) {
            return back()->withErrors(['pickup' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Forward document to next office.
     */
    public function forward(Request $request, Document $document): RedirectResponse
    {
        $user = $request->user();

        // Check if user can view the document
        if (!$user->canViewDocument($document)) {
            abort(403, 'You do not have access to this document');
        }

        $validator = Validator::make($request->all(), [
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $this->documentService->forwardDocument(
                $document,
                $user,
                $validator->validated()['remarks'] ?? null
            );

            return back()->with('success', 'Document forwarded successfully');
        } catch (\Exception $e) {
            return back()->withErrors(['forward' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Unregister (soft delete) a document.
     */
    public function unregister(Request $request, Document $document): RedirectResponse
    {
        try {
            $this->documentService->unregisterDocument($document, $request->user());

            return redirect()->route('documents.index')
                ->with('success', 'Document unregistered successfully');
        } catch (\Exception $e) {
            return back()->withErrors(['unregister' => $e->getMessage()]);
        }
    }

    /**
     * Route document from initiating office to first office in route.
     */
    public function route(Request $request, Document $document): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $this->documentService->routeDocument(
                $document,
                $request->user(),
                $validator->validated()['remarks'] ?? null
            );

            return back()->with('success', 'Document routed successfully');
        } catch (\Exception $e) {
            return back()->withErrors(['route' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Display printable routing slip for a document.
     */
    public function routingSlip(Request $request, Document $document)
    {
        // Check access
        $user = $request->user();
        if ($user && !$user->canViewDocument($document)) {
            abort(403, 'You do not have access to this document');
        }

        $document->load([
            'route.routeOffices.office',
            'currentOffice',
            'originOffice',
            'attachments.uploader',
            'registrar',
        ]);

        return view('documents.routing-slip', [
            'document' => $document,
        ]);
    }

    /**
     * Return document to previous office, sender, or end user.
     */
    public function return(Request $request, Document $document): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'return_type' => 'required|in:previous_office,sender,end_user',
            'return_reason' => 'required|string',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            $this->documentService->returnDocument(
                $document,
                $request->user(),
                $validator->validated()['return_type'],
                $validator->validated()['return_reason'],
                $validator->validated()['remarks'] ?? null
            );

            return back()->with('success', 'Document returned successfully');
        } catch (\Exception $e) {
            return back()->withErrors(['return' => $e->getMessage()])->withInput();
        }
    }
}
