<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable audit log for document activities.
 * 
 * Note: This model should never be updated or deleted.
 * All changes create new log entries.
 */
class DocumentLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'user_id',
        'office_id',
        'to_office_id',
        'action_type',
        'action_description',
        'previous_status',
        'new_status',
        'remarks',
        'ip_address',
        'user_agent',
        'elapsed_time_seconds',
        'metadata',
    ];

    protected $casts = [
        'elapsed_time_seconds' => 'integer',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Disable timestamps updates.
     * Logs are immutable - only created_at is set.
     */
    public $timestamps = false;

    /**
     * Get the document this log belongs to.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Get the user who performed this action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the office where this action occurred.
     */
    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    /**
     * Get the office this action was directed to.
     */
    public function toOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'to_office_id');
    }

    /**
     * Get elapsed time in hours.
     */
    public function getElapsedTimeHoursAttribute(): ?float
    {
        return $this->elapsed_time_seconds ? round($this->elapsed_time_seconds / 3600, 2) : null;
    }

    /**
     * Scope to filter by action type.
     */
    public function scopeActionType($query, string $type)
    {
        return $query->where('action_type', $type);
    }

    /**
     * Scope to filter by office.
     */
    public function scopeOffice($query, int $officeId)
    {
        return $query->where('office_id', $officeId);
    }

    /**
     * Scope to filter by date range.
     */
    public function scopeDateRange($query, $from, $to)
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }

    /**
     * Prevent updates to log entries.
     */
    public function update(array $attributes = [], array $options = []): bool
    {
        throw new \Exception('Document logs are immutable and cannot be updated.');
    }

    /**
     * Prevent deletion of log entries.
     */
    public function delete(): bool
    {
        throw new \Exception('Document logs are immutable and cannot be deleted.');
    }
}
