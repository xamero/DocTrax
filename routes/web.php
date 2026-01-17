<?php

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('dashboard', function (Request $request) {
        $user = $request->user();

        $query = Document::query();

        // Office users can only see documents at their office
        if ($user->isOfficeUser()) {
            $query->where('current_office_id', $user->office_id);
        }

        // Get statistics
        $stats = [
            'total_documents' => (clone $query)->count(),
            'pending' => (clone $query)->where('status', 'pending')->count(),
            'in_transit' => (clone $query)->where('status', 'in_transit')->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
            'returned' => (clone $query)->where('status', 'returned')->count(),
        ];

        // Recent documents
        $recentDocuments = (clone $query)
            ->with(['currentOffice', 'route'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Documents at current office (if office user)
        $documentsAtOffice = 0;
        if ($user->isOfficeUser()) {
            $documentsAtOffice = (clone $query)
                ->where('current_office_id', $user->office_id)
                ->whereIn('status', ['pending', 'in_transit'])
                ->count();
        }

        // Get routes for modal
        $routes = \App\Models\Route::where('is_active', true)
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

        return Inertia::render('dashboard', [
            'stats' => $stats,
            'recentDocuments' => $recentDocuments,
            'documentsAtOffice' => $documentsAtOffice,
            'userOffice' => $user->office ? [
                'name' => $user->office->name,
                'acronym' => $user->office->acronym,
            ] : null,
            'routes' => $routes,
        ]);
    })->name('dashboard');

    // Document routes (authenticated)
    Route::get('documents/create', [\App\Http\Controllers\DocumentController::class, 'create'])
        ->name('documents.create');
    Route::get('documents/summary', [\App\Http\Controllers\DocumentController::class, 'summary'])
        ->name('documents.summary');
    Route::post('documents', [\App\Http\Controllers\DocumentController::class, 'store'])
        ->name('documents.store');
    Route::resource('documents', \App\Http\Controllers\DocumentController::class)
        ->only(['index', 'show']);
    
    // Document actions
    Route::post('documents/{document}/route', [\App\Http\Controllers\DocumentController::class, 'route'])
        ->name('documents.route');
    Route::post('documents/{document}/receive', [\App\Http\Controllers\DocumentController::class, 'receive'])
        ->name('documents.receive');
    Route::post('documents/{document}/action', [\App\Http\Controllers\DocumentController::class, 'action'])
        ->name('documents.action');
    Route::post('documents/{document}/mark-available-for-pickup', [\App\Http\Controllers\DocumentController::class, 'markAvailableForPickup'])
        ->name('documents.mark-available-for-pickup');
    Route::post('documents/{document}/pickup', [\App\Http\Controllers\DocumentController::class, 'pickup'])
        ->name('documents.pickup');
    Route::post('documents/{document}/forward', [\App\Http\Controllers\DocumentController::class, 'forward'])
        ->name('documents.forward');
    Route::post('documents/{document}/return', [\App\Http\Controllers\DocumentController::class, 'return'])
        ->name('documents.return');
    Route::post('documents/{document}/unregister', [\App\Http\Controllers\DocumentController::class, 'unregister'])
        ->name('documents.unregister');
    Route::get('documents/{document}/routing-slip', [\App\Http\Controllers\DocumentController::class, 'routingSlip'])
        ->name('documents.routing-slip');

    // Route management (admin only - can add middleware later)
    Route::resource('routes', \App\Http\Controllers\RouteController::class);

    // Office management (admin only - can add middleware later)
    Route::resource('offices', \App\Http\Controllers\OfficeController::class);

    // Notification routes
    Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::post('notifications/{notification}/mark-as-read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])
        ->name('notifications.mark-as-read');
    Route::post('notifications/mark-all-as-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])
        ->name('notifications.mark-all-as-read');
    Route::get('notifications/unread-count', [\App\Http\Controllers\NotificationController::class, 'unreadCount'])
        ->name('notifications.unread-count');
});

// Public document tracking route (no authentication required)
Route::get('/track/{tracking_number?}', function (?string $trackingNumber = null) {
    return Inertia::render('tracking', [
        'trackingNumber' => $trackingNumber,
    ]);
})->name('track');

require __DIR__.'/settings.php';
