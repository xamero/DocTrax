<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tracking_number',
        'title',
        'description',
        'procurement_type',
        'amount',
        'route_id',
        'origin_office_id',
        'current_office_id',
        'status',
        'registered_by',
        'registered_at',
        'completed_at',
        'qr_code_path',
        'barcode_path',
        'routing_slip_path',
        'metadata',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'registered_at' => 'datetime',
        'completed_at' => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * Get the route assigned to this document.
     */
    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    /**
     * Get the originating office.
     */
    public function originOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'origin_office_id');
    }

    /**
     * Get the current office.
     */
    public function currentOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'current_office_id');
    }

    /**
     * Get the user who registered this document.
     */
    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    /**
     * Get all attachments for this document.
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(DocumentAttachment::class);
    }

    /**
     * Get all movements for this document.
     */
    public function movements(): HasMany
    {
        return $this->hasMany(DocumentMovement::class)->orderBy('moved_at');
    }

    /**
     * Get all audit logs for this document.
     */
    public function logs(): HasMany
    {
        return $this->hasMany(DocumentLog::class)->orderBy('created_at');
    }

    /**
     * Get all notifications for this document.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Get the next office in the route.
     */
    public function getNextOffice(): ?Office
    {
        if (!$this->current_office_id) {
            // Document not assigned to any office yet
            return $this->route->firstOffice();
        }

        $currentRouteOffice = $this->route->routeOffices()
            ->where('office_id', $this->current_office_id)
            ->first();

        if (!$currentRouteOffice) {
            return null;
        }

        return $this->route->getNextOffice($currentRouteOffice->sequence);
    }

    /**
     * Get the previous office in the route.
     */
    public function getPreviousOffice(): ?Office
    {
        if (!$this->current_office_id) {
            return null;
        }

        $currentRouteOffice = $this->route->routeOffices()
            ->where('office_id', $this->current_office_id)
            ->first();

        if (!$currentRouteOffice) {
            return null;
        }

        return $this->route->getPreviousOffice($currentRouteOffice->sequence);
    }

    /**
     * Check if document is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if document can be forwarded.
     */
    public function canBeForwarded(): bool
    {
        return in_array($this->status, ['approved', 'under_review']);
    }

    /**
     * Check if document can be returned.
     */
    public function canBeReturned(): bool
    {
        return in_array($this->status, ['received', 'under_review']);
    }

    /**
     * Scope to filter by status.
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter by current office.
     */
    public function scopeAtOffice($query, int $officeId)
    {
        return $query->where('current_office_id', $officeId);
    }

    /**
     * Scope to filter by procurement type.
     */
    public function scopeProcurementType($query, string $type)
    {
        return $query->where('procurement_type', $type);
    }

    /**
     * Scope to search in title and tracking number.
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('tracking_number', 'like', "%{$search}%");
        });
    }
}
