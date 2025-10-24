<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class AccessChange extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'changed_by',
        'change_type',
        'field_name',
        'old_value',
        'new_value',
        'reason',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user whose access was changed
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the user who made the change
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    /**
     * Scope for role changes
     */
    public function scopeRoleChanges($query)
    {
        return $query->where('change_type', 'role_change');
    }

    /**
     * Scope for permission changes
     */
    public function scopePermissionChanges($query)
    {
        return $query->where('change_type', 'permission_change');
    }

    /**
     * Scope for status changes
     */
    public function scopeStatusChanges($query)
    {
        return $query->where('change_type', 'status_change');
    }

    /**
     * Scope for recent changes
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', Carbon::now()->subDays($days));
    }

    /**
     * Scope for changes by specific user
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for changes made by specific user
     */
    public function scopeMadeBy($query, int $userId)
    {
        return $query->where('changed_by', $userId);
    }

    /**
     * Get change type label
     */
    public function getChangeTypeLabelAttribute(): string
    {
        return match($this->change_type) {
            'role_change' => 'Role Change',
            'permission_change' => 'Permission Change',
            'status_change' => 'Status Change',
            'department_change' => 'Department Change',
            'access_grant' => 'Access Granted',
            'access_revoke' => 'Access Revoked',
            default => ucfirst(str_replace('_', ' ', $this->change_type))
        };
    }

    /**
     * Get formatted old value
     */
    public function getFormattedOldValueAttribute(): string
    {
        if (is_array($this->old_value)) {
            return implode(', ', $this->old_value);
        }
        return $this->old_value ?? 'None';
    }

    /**
     * Get formatted new value
     */
    public function getFormattedNewValueAttribute(): string
    {
        if (is_array($this->new_value)) {
            return implode(', ', $this->new_value);
        }
        return $this->new_value ?? 'None';
    }

    /**
     * Get access change statistics
     */
    public static function getChangeStats(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        return [
            'total_changes' => static::where('created_at', '>=', $since)->count(),
            'role_changes' => static::roleChanges()->where('created_at', '>=', $since)->count(),
            'permission_changes' => static::permissionChanges()->where('created_at', '>=', $since)->count(),
            'status_changes' => static::statusChanges()->where('created_at', '>=', $since)->count(),
            'unique_users_affected' => static::where('created_at', '>=', $since)->distinct('user_id')->count(),
            'unique_administrators' => static::where('created_at', '>=', $since)->distinct('changed_by')->count(),
        ];
    }

    /**
     * Get recent privilege escalations
     */
    public static function getPrivilegeEscalations(int $days = 7): array
    {
        return static::with(['user', 'changedBy'])
            ->where('change_type', 'role_change')
            ->where('created_at', '>=', Carbon::now()->subDays($days))
            ->whereRaw("JSON_EXTRACT(new_value, '$') LIKE '%admin%' OR JSON_EXTRACT(new_value, '$') LIKE '%manager%'")
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($change) {
                return [
                    'user_name' => $change->user->name,
                    'user_email' => $change->user->email,
                    'old_role' => $change->formatted_old_value,
                    'new_role' => $change->formatted_new_value,
                    'changed_by' => $change->changedBy->name,
                    'reason' => $change->reason,
                    'timestamp' => $change->created_at->toISOString(),
                ];
            })
            ->toArray();
    }

    /**
     * Get audit trail for specific user
     */
    public static function getAuditTrailForUser(int $userId, int $days = 90): array
    {
        return static::with(['changedBy'])
            ->byUser($userId)
            ->where('created_at', '>=', Carbon::now()->subDays($days))
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($change) {
                return [
                    'change_type' => $change->change_type_label,
                    'field' => $change->field_name,
                    'old_value' => $change->formatted_old_value,
                    'new_value' => $change->formatted_new_value,
                    'changed_by' => $change->changedBy->name,
                    'reason' => $change->reason,
                    'ip_address' => $change->ip_address,
                    'timestamp' => $change->created_at->toISOString(),
                ];
            })
            ->toArray();
    }
}