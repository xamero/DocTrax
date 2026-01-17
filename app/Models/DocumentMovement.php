<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'from_office_id',
        'to_office_id',
        'movement_type',
        'action_taken',
        'remarks',
        'moved_by',
        'moved_at',
        'received_at',
        'elapsed_time_seconds',
    ];

    protected $casts = [
        'moved_at' => 'datetime',
        'received_at' => 'datetime',
        'elapsed_time_seconds' => 'integer',
    ];

    /**
     * Get the document this movement belongs to.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Get the office this document moved from.
     */
    public function fromOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'from_office_id');
    }

    /**
     * Get the office this document moved to.
     */
    public function toOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'to_office_id');
    }

    /**
     * Get the user who moved this document.
     */
    public function mover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by');
    }

    /**
     * Get elapsed time in hours.
     */
    public function getElapsedTimeHoursAttribute(): ?float
    {
        return $this->elapsed_time_seconds ? round($this->elapsed_time_seconds / 3600, 2) : null;
    }

    /**
     * Scope to filter by movement type.
     */
    public function scopeMovementType($query, string $type)
    {
        return $query->where('movement_type', $type);
    }

    /**
     * Scope to filter by office.
     */
    public function scopeToOffice($query, int $officeId)
    {
        return $query->where('to_office_id', $officeId);
    }

    /**
     * Scope to filter by date range.
     */
    public function scopeDateRange($query, $from, $to)
    {
        return $query->whereBetween('moved_at', [$from, $to]);
    }
}
