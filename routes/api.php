<?php

use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\RouteController;
use App\Http\Controllers\Public\TrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API Routes (No Authentication Required)
|--------------------------------------------------------------------------
*/

Route::prefix('public')->group(function () {
    // Public document tracking
    Route::get('/track/{tracking_number}', [TrackingController::class, 'show']);
});

/*
|--------------------------------------------------------------------------
| Authenticated API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Document Management Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('documents')->group(function () {
        Route::get('/', [DocumentController::class, 'index']);
        Route::post('/', [DocumentController::class, 'store']);
        Route::get('/{document}', [DocumentController::class, 'show']);
        
        // Document Actions
        Route::post('/{document}/receive', [DocumentController::class, 'receive']);
        Route::post('/{document}/action', [DocumentController::class, 'action']);
        Route::post('/{document}/forward', [DocumentController::class, 'forward']);
        Route::post('/{document}/return', [DocumentController::class, 'return']);
        
        // Attachments
        Route::post('/{document}/attachments', [DocumentController::class, 'uploadAttachment']);
    });

    /*
    |--------------------------------------------------------------------------
    | Route Management Routes (Admin Only)
    |--------------------------------------------------------------------------
    */
    Route::prefix('routes')->middleware(['role'])->group(function () {
        Route::get('/', [RouteController::class, 'index']);
        Route::post('/', [RouteController::class, 'store']);
        Route::get('/{route}', [RouteController::class, 'show']);
        Route::put('/{route}', [RouteController::class, 'update']);
        Route::delete('/{route}', [RouteController::class, 'destroy']);
        
        // Route Offices
        Route::post('/{route}/offices', [RouteController::class, 'addOffice']);
        Route::delete('/{route}/offices/{routeOffice}', [RouteController::class, 'removeOffice']);
    });

    /*
    |--------------------------------------------------------------------------
    | Audit & Reports Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('audit')->group(function () {
        Route::get('/documents/{document}', [AuditController::class, 'document']);
    });

    Route::prefix('reports')->middleware(['role'])->group(function () {
        Route::get('/performance', [AuditController::class, 'performance']);
        Route::get('/bottlenecks', [AuditController::class, 'bottlenecks']);
    });
});
