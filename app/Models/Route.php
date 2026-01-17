<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Route extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'procurement_type',
        'min_amount',
        'max_amount',
        'is_active',
        'version',
        'created_by',
    ];

    protected $casts = [
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'version' => 'integer',
    ];

    /**
     * Get the user who created this route.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get all offices in this route (ordered by sequence).
     */
    public function offices(): BelongsToMany
    {
        return $this->belongsToMany(Office::class, 'route_offices')
            ->withPivot(['sequence', 'is_required', 'is_conditional', 'condition_logic', 'estimated_days', 'is_active'])
            ->withTimestamps()
            ->orderByPivot('sequence');
    }

    /**
     * Get route office pivot records (for detailed querying).
     */
    public function routeOffices(): HasMany
    {
        return $this->hasMany(RouteOffice::class)->orderBy('sequence');
    }

    /**
     * Get all documents using this route.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Get the first office in this route.
     */
    public function firstOffice(): ?Office
    {
        $routeOffice = $this->routeOffices()
            ->where('is_active', true)
            ->orderBy('sequence')
            ->first();

        return $routeOffice?->office;
    }

    /**
     * Get the next office after the given sequence.
     */
    public function getNextOffice(int $currentSequence): ?Office
    {
        $routeOffice = $this->routeOffices()
            ->where('sequence', '>', $currentSequence)
            ->where('is_active', true)
            ->orderBy('sequence')
            ->first();

        return $routeOffice?->office;
    }

    /**
     * Get the previous office before the given sequence.
     */
    public function getPreviousOffice(int $currentSequence): ?Office
    {
        $routeOffice = $this->routeOffices()
            ->where('sequence', '<', $currentSequence)
            ->where('is_active', true)
            ->orderByDesc('sequence')
            ->first();

        return $routeOffice?->office;
    }

    /**
     * Scope to get only active routes.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by procurement type.
     */
    public function scopeForProcurementType($query, string $type)
    {
        return $query->where('procurement_type', $type);
    }

    /**
     * Scope to filter by amount range.
     */
    public function scopeForAmount($query, float $amount)
    {
        return $query->where(function ($q) use ($amount) {
            $q->whereNull('min_amount')
              ->orWhere('min_amount', '<=', $amount);
        })
        ->where(function ($q) use ($amount) {
            $q->whereNull('max_amount')
              ->orWhere('max_amount', '>=', $amount);
        });
    }
}
