<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'office_id',
        'role',
        'is_active',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the office this user belongs to (nullable for admin users).
     */
    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    /**
     * Check if user is a super administrator.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Check if user is an office user.
     */
    public function isOfficeUser(): bool
    {
        return $this->role === 'office_user';
    }

    /**
     * Check if user can manage routes.
     */
    public function canManageRoutes(): bool
    {
        return $this->isSuperAdmin();
    }

    /**
     * Check if user can view document.
     */
    public function canViewDocument(Document $document): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Office users can view documents:
        // 1. Currently at their office
        // 2. Registered by them
        // 3. Routed to their office (even if already forwarded/marked for pickup)
        if ($this->isOfficeUser() && $this->office_id) {
            // Can view if document is at their office OR they registered it
            if ($document->current_office_id === $this->office_id || $document->registered_by === $this->id) {
                return true;
            }

            // Check if document was ever routed to their office (via movements)
            // This allows viewing even after forwarding or marking for pickup
            $wasRoutedToOffice = $document->movements()
                ->where('to_office_id', $this->office_id)
                ->exists();

            return $wasRoutedToOffice;
        }

        return false;
    }

    /**
     * Get documents registered by this user.
     */
    public function registeredDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'registered_by');
    }

    /**
     * Get document logs created by this user.
     */
    public function documentLogs(): HasMany
    {
        return $this->hasMany(DocumentLog::class);
    }

    /**
     * Get all notifications for this user.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Get unread notifications for this user.
     */
    public function unreadNotifications(): HasMany
    {
        return $this->hasMany(Notification::class)->where('is_read', false);
    }

    /**
     * Scope to filter by role.
     */
    public function scopeRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    /**
     * Scope to filter active users.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
