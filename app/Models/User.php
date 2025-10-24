<?php

namespace App\Models;

// use App\Traits\Auditable; // Keep disabled for now
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Role;
use App\Models\Session; // Added for Session relationship
use App\Models\Incident; // Added for Incident relationship

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes; // Auditable still disabled

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'department',
        'is_active',
        'personal_number',

        'role_id',
        'permissions',
        'last_login_ip',
        'last_login_at',
        'dashboard_preferences',
        'session_timeout_minutes',
        'login_notifications_enabled',
        'avatar',
        'location',
        'bio',
        'preferences',
        'must_change_password',
        'password_changed_at',
        'user_type',
        'start_date',
        'end_date',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the name of the unique identifier for the user.
     */
    public function getAuthIdentifierName()
    {
        return 'personal_number';
    }

    /**
     * Get the unique identifier for the user.
     */
    public function getAuthIdentifier()
    {
        return $this->getAttribute('personal_number');
    }

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'permissions' => 'array',
            'last_login_ip' => 'string',
            'last_login_at' => 'datetime',
            'dashboard_preferences' => 'array',
            'preferences' => 'array',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
        ];
    }

    // Audit configuration - temporarily disabled
    // protected string $auditResource = 'user';
    // protected array $auditExclude = ['password', 'remember_token'];



    // User Type constants
    public const USER_TYPE_EMPLOYEE = 'employee';
    public const USER_TYPE_CONTRACTOR = 'contractor';
    public const USER_TYPE_VENDOR = 'vendor';
    public const USER_TYPE_TEMPORARY = 'temporary';

    public const USER_TYPES = [
        self::USER_TYPE_EMPLOYEE => 'Employee',
        self::USER_TYPE_CONTRACTOR => 'Contractor',
        self::USER_TYPE_VENDOR => 'Vendor',
        self::USER_TYPE_TEMPORARY => 'Temporary',
    ];

    // Relationships
    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class);
    }

    public function assignedRequests(): HasMany
    {
        return $this->hasMany(Request::class, 'assigned_to');
    }

    public function userRequests(): HasMany
    {
        return $this->hasMany(Request::class, 'user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    /**
     * Get the incidents reported by the user.
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'user_id');
    }

    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }

    // Messaging relationships removed - messaging system removed

    // New Role relationship
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // Role-based functionality
    public function hasRole(string $roleName): bool
    {
        // Use relationship only
        return $this->role && $this->role->name === $roleName;
    }

    public function hasAnyRole(array $roleNames): bool
    {
        // Use relationship only
        return $this->role && in_array($this->role->name, $roleNames);
    }

    /**
     * Check if user has a specific permission
     */
    public function hasPermission(string $permission): bool
    {
        // System administrators have all permissions
        if ($this->isSystemAdmin()) {
            return true;
        }

        // For other roles, check the role's assigned permissions
        if (!$this->role) {
            return false;
        }
        
        return in_array($permission, $this->role->permissions ?? []);
    }

    /**
     * Check if user has any of the given permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if user has all of the given permissions
     */
    public function hasAllPermissions(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($permission)) {
                return false;
            }
        }
        
        return true;
    }

    public function isSystemAdmin(): bool
    {
        return $this->hasRole('system_admin');
    }

    public function isTransportOfficer(): bool
    {
        return $this->hasRole('transport_officer');
    }

    public function isOperationalAdmin(): bool
    {
        return $this->hasRole('operational_admin');
    }

    public function isDriver(): bool
    {
        return $this->hasRole('driver');
    }

    public function isEmployee(): bool
    {
        return $this->hasRole('employee');
    }

    public function canManageUsers(): bool
    {
        return $this->hasAnyRole(['system_admin', 'transport_officer']);
    }

    public function canManageVehicles(): bool
    {
        return $this->hasAnyRole([
            'system_admin',
            'transport_officer',
            'operational_admin'
        ]);
    }

    public function canManageDrivers(): bool
    {
        return $this->hasAnyRole([
            'system_admin',
            'transport_officer',
            'operational_admin'
        ]);
    }

    public function canViewReports(): bool
    {
        return $this->hasAnyRole([
            'system_admin',
            'transport_officer',
            'operational_admin'
        ]);
    }

    // Accessors
    public function getAvatarUrlAttribute(): ?string
    {
        if (!$this->avatar) {
            return null;
        }
        
        // Extract filename from the avatar path
        $filename = basename($this->avatar);
        return route('avatar.serve', ['filename' => $filename]) . '?v=' . $this->updated_at->timestamp;
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }



    public function scopeByDepartment($query, string $department)
    {
        return $query->where('department', $department);
    }

    // Password change methods
    public function requiresPasswordChange(): bool
    {
        return (bool) $this->must_change_password;
    }

    public function markPasswordChanged(): void
    {
        $this->update([
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
    }


}
