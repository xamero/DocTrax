<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Office extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'acronym',
        'description',
        'is_active',
        'display_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];

    /**
     * Get the user associated with this office (one-to-one).
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * Get all routes this office is part of.
     */
    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'route_offices')
            ->withPivot(['sequence', 'is_required', 'is_conditional', 'condition_logic', 'estimated_days', 'is_active'])
            ->withTimestamps()
            ->orderByPivot('sequence');
    }

    /**
     * Get route office pivot records.
     */
    public function routeOffices(): HasMany
    {
        return $this->hasMany(RouteOffice::class);
    }

    /**
     * Get documents currently at this office.
     */
    public function currentDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'current_office_id');
    }

    /**
     * Get documents originating from this office.
     */
    public function originDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'origin_office_id');
    }

    /**
     * Get document movements from this office.
     */
    public function movementsFrom(): HasMany
    {
        return $this->hasMany(DocumentMovement::class, 'from_office_id');
    }

    /**
     * Get document movements to this office.
     */
    public function movementsTo(): HasMany
    {
        return $this->hasMany(DocumentMovement::class, 'to_office_id');
    }

    /**
     * Get document logs for actions in this office.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(DocumentLog::class);
    }

    /**
     * Scope to get only active offices.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to order by display order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderBy('name');
    }
}
