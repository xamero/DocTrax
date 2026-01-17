<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Route;
use App\Models\RouteOffice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RouteController extends Controller
{
    /**
     * List all routes (admin only).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Route::query()->withCount('offices as office_count');

        // Filter by active
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Filter by procurement type
        if ($request->has('procurement_type')) {
            $query->where('procurement_type', $request->procurement_type);
        }

        $routes = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => [
                'routes' => $routes,
            ],
        ]);
    }

    /**
     * Create a new route (admin only).
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:50|unique:routes,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'procurement_type' => 'nullable|in:shopping,small_value,competitive_bidding,negotiated,repeat_order,emergency',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0|gt:min_amount',
            'offices' => 'required|array|min:1',
            'offices.*.office_id' => 'required|exists:offices,id',
            'offices.*.sequence' => 'required|integer|min:1',
            'offices.*.is_required' => 'nullable|boolean',
            'offices.*.estimated_days' => 'nullable|integer|min:1',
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

        $data = $validator->validated();
        $offices = $data['offices'];
        unset($data['offices']);

        $route = Route::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        // Add offices to route
        foreach ($offices as $officeData) {
            RouteOffice::create([
                'route_id' => $route->id,
                'office_id' => $officeData['office_id'],
                'sequence' => $officeData['sequence'],
                'is_required' => $officeData['is_required'] ?? true,
                'estimated_days' => $officeData['estimated_days'] ?? null,
            ]);
        }

        $route->load(['routeOffices.office']);

        return response()->json([
            'success' => true,
            'data' => $route,
            'message' => 'Route created successfully',
        ], 201);
    }

    /**
     * Get route details (admin only).
     */
    public function show(Route $route): JsonResponse
    {
        $route->load(['routeOffices.office', 'creator']);

        return response()->json([
            'success' => true,
            'data' => $route,
        ]);
    }

    /**
     * Update route (admin only) - creates new version.
     */
    public function update(Request $request, Route $route): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'procurement_type' => 'nullable|in:shopping,small_value,competitive_bidding,negotiated,repeat_order,emergency',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0|gt:min_amount',
            'is_active' => 'sometimes|boolean',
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

        // Increment version for tracking
        $route->update([
            ...$validator->validated(),
            'version' => $route->version + 1,
        ]);

        $route->load(['routeOffices.office']);

        return response()->json([
            'success' => true,
            'data' => $route,
            'message' => 'Route updated successfully',
        ]);
    }

    /**
     * Deactivate route (admin only).
     */
    public function destroy(Route $route): JsonResponse
    {
        // Soft delete (deactivate)
        $route->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Route deactivated successfully',
        ]);
    }

    /**
     * Add office to route (admin only).
     */
    public function addOffice(Request $request, Route $route): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'office_id' => 'required|exists:offices,id',
            'sequence' => 'required|integer|min:1',
            'is_required' => 'nullable|boolean',
            'estimated_days' => 'nullable|integer|min:1',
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

        $routeOffice = RouteOffice::create([
            'route_id' => $route->id,
            ...$validator->validated(),
        ]);

        $routeOffice->load('office');

        return response()->json([
            'success' => true,
            'data' => $routeOffice,
            'message' => 'Office added to route successfully',
        ], 201);
    }

    /**
     * Remove office from route (admin only).
     */
    public function removeOffice(Route $route, RouteOffice $routeOffice): JsonResponse
    {
        if ($routeOffice->route_id !== $route->id) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_ROUTE_OFFICE',
                    'message' => 'Route office does not belong to this route',
                ],
            ], 400);
        }

        $routeOffice->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Office removed from route successfully',
        ]);
    }
}
