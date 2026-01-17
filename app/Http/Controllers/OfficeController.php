<?php

namespace App\Http\Controllers;

use App\Models\Office;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class OfficeController extends Controller
{
    /**
     * Display a listing of offices.
     */
    public function index(Request $request): Response
    {
        $query = Office::query();

        // Filter by active
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        } else {
            $query->where('is_active', true);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('acronym', 'like', "%{$search}%");
            });
        }

        $offices = $query->orderBy('display_order')->orderBy('name')->get();

        return Inertia::render('offices/index', [
            'offices' => $offices,
            'filters' => $request->only(['is_active', 'search']),
        ]);
    }

    /**
     * Show the form for creating a new office.
     */
    public function create(): Response
    {
        return Inertia::render('offices/create');
    }

    /**
     * Store a newly created office.
     */
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:20|unique:offices,code',
            'name' => 'required|string|max:255',
            'acronym' => 'required|string|max:50',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'display_order' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        Office::create($validator->validated());

        return redirect()->route('offices.index')->with('success', 'Office created successfully');
    }

    /**
     * Display the specified office.
     */
    public function show(Office $office): Response
    {
        $office->load(['user', 'routes', 'currentDocuments', 'originDocuments']);

        return Inertia::render('offices/show', [
            'office' => $office,
        ]);
    }

    /**
     * Show the form for editing the specified office.
     */
    public function edit(Office $office): Response
    {
        return Inertia::render('offices/edit', [
            'office' => $office,
        ]);
    }

    /**
     * Update the specified office.
     */
    public function update(Request $request, Office $office): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:20|unique:offices,code,' . $office->id,
            'name' => 'required|string|max:255',
            'acronym' => 'required|string|max:50',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'display_order' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $office->update($validator->validated());

        return redirect()->route('offices.index')->with('success', 'Office updated successfully');
    }

    /**
     * Remove the specified office (soft delete).
     */
    public function destroy(Office $office): RedirectResponse
    {
        // Check if office has users
        if ($office->user) {
            return back()->withErrors(['office' => 'Cannot delete office that has assigned users.']);
        }

        // Check if office is in use by routes
        if ($office->routeOffices()->exists()) {
            return back()->withErrors(['office' => 'Cannot delete office that is used in routes. Deactivate it instead.']);
        }

        // Soft delete
        $office->delete();

        return redirect()->route('offices.index')->with('success', 'Office deleted successfully');
    }
}
