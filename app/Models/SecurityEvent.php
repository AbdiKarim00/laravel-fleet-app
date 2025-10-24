<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type',
        'severity',
        'user_id',
        'ip_address',
        'user_agent',
        'details',
        'resolved',
        'resolved_at',
        'resolved_by',
        'resolution_notes'
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'resolved' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    // Event type constants
    public const EVENT_FAILED_LOGIN = 'failed_login';
    public const EVENT_SUCCESSFUL_LOGIN = 'successful_login';
    public const EVENT_SUSPICIOUS_ACTIVITY = 'suspicious_activity';
    public const EVENT_UNAUTHORIZED_ACCESS = 'unauthorized_access';
    public const EVENT_PRIVILEGE_ESCALATION = 'privilege_escalation';
    public const EVENT_DATA_BREACH = 'data_breach';
    public const EVENT_MALICIOUS_REQUEST = 'malicious_request';
    public const EVENT_ACCOUNT_LOCKOUT = 'account_lockout';
    public const EVENT_PASSWORD_RESET = 'password_reset';
    public const EVENT_ROLE_CHANGE = 'role_change';
    public const EVENT_CONFIGURATION_CHANGE = 'configuration_change';

    public const EVENT_TYPES = [
        self::EVENT_FAILED_LOGIN => 'Failed Login Attempt',
        self::EVENT_SUCCESSFUL_LOGIN => 'Successful Login',
        self::EVENT_SUSPICIOUS_ACTIVITY => 'Suspicious Activity',
        self::EVENT_UNAUTHORIZED_ACCESS => 'Unauthorized Access Attempt',
        self::EVENT_PRIVILEGE_ESCALATION => 'Privilege Escalation Attempt',
        self::EVENT_DATA_BREACH => 'Potential Data Breach',
        self::EVENT_MALICIOUS_REQUEST => 'Malicious Request',
        self::EVENT_ACCOUNT_LOCKOUT => 'Account Lockout',
        self::EVENT_PASSWORD_RESET => 'Password Reset',
        self::EVENT_ROLE_CHANGE => 'Role Change',
        self::EVENT_CONFIGURATION_CHANGE => 'Configuration Change',
    ];

    // Severity constants
    public const SEVERITY_LOW = 'low';
    public const SEVERITY_MEDIUM = 'medium';
    public const SEVERITY_HIGH = 'high';
    public const SEVERITY_CRITICAL = 'critical';

    public const SEVERITIES = [
        self::SEVERITY_LOW => 'Low',
        self::SEVERITY_MEDIUM => 'Medium',
        self::SEVERITY_HIGH => 'High',
        self::SEVERITY_CRITICAL => 'Critical',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // Accessors
    public function getEventTypeLabelAttribute(): string
    {
        return self::EVENT_TYPES[$this->event_type] ?? 'Unknown Event';
    }

    public function getSeverityLabelAttribute(): string
    {
        return self::SEVERITIES[$this->severity] ?? 'Unknown';
    }

    public function getSeverityColorAttribute(): string
    {
        return match($this->severity) {
            self::SEVERITY_LOW => 'green',
            self::SEVERITY_MEDIUM => 'yellow',
            self::SEVERITY_HIGH => 'orange',
            self::SEVERITY_CRITICAL => 'red',
            default => 'gray',
        };
    }

    public function getIsResolvedAttribute(): bool
    {
        return $this->resolved;
    }

    // Scopes
    public function scopeByEventType($query, string $eventType)
    {
        return $query->where('event_type', $eventType);
    }

    public function scopeBySeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByIpAddress($query, string $ipAddress)
    {
        return $query->where('ip_address', $ipAddress);
    }

    public function scopeResolved($query)
    {
        return $query->where('resolved', true);
    }

    public function scopeUnresolved($query)
    {
        return $query->where('resolved', false);
    }

    public function scopeCritical($query)
    {
        return $query->where('severity', self::SEVERITY_CRITICAL);
    }

    public function scopeHigh($query)
    {
        return $query->where('severity', self::SEVERITY_HIGH);
    }

    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('created_at', '>=', now()->subHours($hours));
    }

    // Static methods for creating security events
    public static function logFailedLogin(?int $userId = null, array $details = []): self
    {
        return self::create([
            'event_type' => self::EVENT_FAILED_LOGIN,
            'severity' => self::SEVERITY_MEDIUM,
            'user_id' => $userId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'details' => array_merge([
                'attempted_email' => request()->input('email'),
                'timestamp' => now()->toISOString(),
            ], $details),
        ]);
    }

    public static function logSuspiciousActivity(?int $userId = null, array $details = []): self
    {
        return self::create([
            'event_type' => self::EVENT_SUSPICIOUS_ACTIVITY,
            'severity' => self::SEVERITY_HIGH,
            'user_id' => $userId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'details' => array_merge([
                'timestamp' => now()->toISOString(),
                'request_url' => request()->fullUrl(),
            ], $details),
        ]);
    }

    public static function logUnauthorizedAccess(?int $userId = null, array $details = []): self
    {
        return self::create([
            'event_type' => self::EVENT_UNAUTHORIZED_ACCESS,
            'severity' => self::SEVERITY_HIGH,
            'user_id' => $userId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'details' => array_merge([
                'timestamp' => now()->toISOString(),
                'attempted_resource' => request()->path(),
            ], $details),
        ]);
    }

    public static function logPrivilegeEscalation(?int $userId = null, array $details = []): self
    {
        return self::create([
            'event_type' => self::EVENT_PRIVILEGE_ESCALATION,
            'severity' => self::SEVERITY_CRITICAL,
            'user_id' => $userId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'details' => array_merge([
                'timestamp' => now()->toISOString(),
            ], $details),
        ]);
    }

    public static function logConfigurationChange(?int $userId = null, array $details = []): self
    {
        return self::create([
            'event_type' => self::EVENT_CONFIGURATION_CHANGE,
            'severity' => self::SEVERITY_MEDIUM,
            'user_id' => $userId,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'details' => array_merge([
                'timestamp' => now()->toISOString(),
            ], $details),
        ]);
    }

    // Method to resolve the security event
    public function resolve(string $notes = '', ?int $resolvedBy = null): bool
    {
        return $this->update([
            'resolved' => true,
            'resolved_at' => now(),
            'resolved_by' => $resolvedBy ?? auth()->user()?->id,
            'resolution_notes' => $notes,
        ]);
    }

    // Method to get event statistics
    public static function getStatistics(int $days = 30): array
    {
        $events = self::where('created_at', '>=', now()->subDays($days))->get();
        
        return [
            'total_events' => $events->count(),
            'resolved_events' => $events->where('resolved', true)->count(),
            'unresolved_events' => $events->where('resolved', false)->count(),
            'critical_events' => $events->where('severity', self::SEVERITY_CRITICAL)->count(),
            'high_events' => $events->where('severity', self::SEVERITY_HIGH)->count(),
            'by_type' => $events->groupBy('event_type')->map->count(),
            'by_severity' => $events->groupBy('severity')->map->count(),
            'resolution_rate' => $events->count() > 0 ? 
                ($events->where('resolved', true)->count() / $events->count()) * 100 : 0,
        ];
    }

    // Static methods for getting types and levels (used by SecurityController)
    public static function getEventTypes(): array
    {
        return self::EVENT_TYPES;
    }

    public static function getSeverityLevels(): array
    {
        return self::SEVERITIES;
    }
}