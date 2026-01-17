<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteOffice extends Model
{
    use HasFactory;

    protected $fillable = [
        'route_id',
        'office_id',
        'sequence',
        'is_required',
        'is_conditional',
        'condition_logic',
        'estimated_days',
        'is_active',
    ];

    protected $casts = [
        'sequence' => 'integer',
        'is_required' => 'boolean',
        'is_conditional' => 'boolean',
        'estimated_days' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Get the route this office belongs to.
     */
    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    /**
     * Get the office.
     */
    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    /**
     * Get condition logic as array.
     */
    public function getConditionLogicAttribute($value)
    {
        return $value ? json_decode($value, true) : null;
    }

    /**
     * Set condition logic from array.
     */
    public function setConditionLogicAttribute($value)
    {
        $this->attributes['condition_logic'] = $value ? json_encode($value) : null;
    }
}
