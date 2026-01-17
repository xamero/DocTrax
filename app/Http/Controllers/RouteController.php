<?php

namespace App\Http\Controllers;

use App\Models\Office;
use App\Models\Route;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class RouteController extends Controller
{
    /**
     * Display a listing of routes.
     */
    public function index(Request $request): Response
    {
        $query = Route::query()->with(['routeOffices.office', 'creator']);

        // Filter by active
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        } else {
            $query->where('is_active', true);
        }

        // Filter by procurement type
        if ($request->has('procurement_type')) {
            $query->where('procurement_type', $request->procurement_type);
        }

        $routes = $query->orderBy('created_at', 'desc')->get()->map(function ($route) {
            return [
                'id' => $route->id,
                'code' => $route->code,
                'name' => $route->name,
                'description' => $route->description,
                'procurement_type' => $route->procurement_type,
                'min_amount' => $route->min_amount,
                'max_amount' => $route->max_amount,
                'is_active' => $route->is_active,
                'version' => $route->version,
                'route_offices' => $route->routeOffices->map(function ($routeOffice) {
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
                'creator' => $route->creator ? [
                    'id' => $route->creator->id,
                    'name' => $route->creator->name,
                ] : null,
            ];
        });

        return Inertia::render('routes/index', [
            'routes' => $routes,
            'filters' => $request->only(['is_active', 'procurement_type']),
        ]);
    }

    /**
     * Show the form for creating a new route.
     */
    public function create(): Response
    {
        $offices = Office::where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'acronym']);

        return Inertia::render('routes/create', [
            'offices' => $offices,
        ]);
    }

    /**
     * Store a newly created route.
     */
    public function store(Request $request): RedirectResponse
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
            return back()->withErrors($validator)->withInput();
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
            $route->routeOffices()->create([
                'office_id' => $officeData['office_id'],
                'sequence' => $officeData['sequence'],
                'is_required' => $officeData['is_required'] ?? true,
                'estimated_days' => $officeData['estimated_days'] ?? null,
            ]);
        }

        return redirect()->route('routes.index')->with('success', 'Route created successfully');
    }

    /**
     * Display the specified route.
     */
    public function show(Route $route): Response
    {
        $route->load(['routeOffices.office', 'creator']);

        return Inertia::render('routes/show', [
            'route' => $route,
        ]);
    }

    /**
     * Show the form for editing the specified route.
     */
    public function edit(Route $route): Response
    {
        $route->load(['routeOffices.office', 'creator']);

        $offices = Office::where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'acronym']);

        return Inertia::render('routes/edit', [
            'route' => $route,
            'offices' => $offices,
        ]);
    }

    /**
     * Update the specified route.
     */
    public function update(Request $request, Route $route): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:50|unique:routes,code,' . $route->id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'procurement_type' => 'nullable|in:shopping,small_value,competitive_bidding,negotiated,repeat_order,emergency',
            'min_amount' => 'nullable|numeric|min:0',
            'max_amount' => 'nullable|numeric|min:0|gt:min_amount',
            'is_active' => 'boolean',
            'offices' => 'required|array|min:1',
            'offices.*.office_id' => 'required|exists:offices,id',
            'offices.*.sequence' => 'required|integer|min:1',
            'offices.*.is_required' => 'nullable|boolean',
            'offices.*.estimated_days' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $offices = $data['offices'];
        unset($data['offices']);

        // Increment version for tracking
        $route->update([
            ...$data,
            'version' => $route->version + 1,
        ]);

        // Remove all existing offices
        $route->routeOffices()->delete();

        // Add offices to route
        foreach ($offices as $officeData) {
            $route->routeOffices()->create([
                'office_id' => $officeData['office_id'],
                'sequence' => $officeData['sequence'],
                'is_required' => $officeData['is_required'] ?? true,
                'estimated_days' => $officeData['estimated_days'] ?? null,
            ]);
        }

        return redirect()->route('routes.index')->with('success', 'Route updated successfully');
    }

    /**
     * Remove the specified route (deactivate).
     */
    public function destroy(Route $route): RedirectResponse
    {
        // Soft delete (deactivate)
        $route->update(['is_active' => false]);

        return redirect()->route('routes.index')->with('success', 'Route deactivated successfully');
    }
}
