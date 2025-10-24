<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class LoginAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'email',
        'ip_address',
        'user_agent',
        'status',
        'failure_reason',
        'session_id',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public $timestamps = false;

    /**
     * Get the user that made the login attempt
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for successful login attempts
     */
    public function scopeSuccessful($query)
    {
        return $query->where('status', 'success');
    }

    /**
     * Scope for failed login attempts
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope for blocked login attempts
     */
    public function scopeBlocked($query)
    {
        return $query->where('status', 'blocked');
    }

    /**
     * Scope for recent attempts
     */
    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('created_at', '>=', Carbon::now()->subHours($hours));
    }

    /**
     * Scope for attempts from specific IP
     */
    public function scopeFromIp($query, string $ipAddress)
    {
        return $query->where('ip_address', $ipAddress);
    }

    /**
     * Scope for attempts with specific email
     */
    public function scopeForEmail($query, string $email)
    {
        return $query->where('email', $email);
    }

    /**
     * Get failed attempts count for IP in last N hours
     */
    public static function getFailedAttemptsForIp(string $ipAddress, int $hours = 1): int
    {
        return static::failed()
            ->fromIp($ipAddress)
            ->recent($hours)
            ->count();
    }

    /**
     * Get failed attempts count for email in last N hours
     */
    public static function getFailedAttemptsForEmail(string $email, int $hours = 1): int
    {
        return static::failed()
            ->forEmail($email)
            ->recent($hours)
            ->count();
    }

    /**
     * Check if IP should be blocked based on failed attempts
     */
    public static function shouldBlockIp(string $ipAddress, int $maxAttempts = 5, int $hours = 1): bool
    {
        return static::getFailedAttemptsForIp($ipAddress, $hours) >= $maxAttempts;
    }

    /**
     * Get login statistics for dashboard
     */
    public static function getLoginStats(int $days = 30): array
    {
        $since = Carbon::now()->subDays($days);
        
        return [
            'total_attempts' => static::where('created_at', '>=', $since)->count(),
            'successful_logins' => static::successful()->where('created_at', '>=', $since)->count(),
            'failed_attempts' => static::failed()->where('created_at', '>=', $since)->count(),
            'blocked_attempts' => static::blocked()->where('created_at', '>=', $since)->count(),
            'unique_ips' => static::where('created_at', '>=', $since)->distinct('ip_address')->count(),
            'unique_users' => static::successful()->where('created_at', '>=', $since)->distinct('user_id')->count(),
        ];
    }

    /**
     * Get suspicious IP addresses
     */
    public static function getSuspiciousIps(int $hours = 24, int $minFailedAttempts = 10): array
    {
        return static::failed()
            ->recent($hours)
            ->selectRaw('ip_address, COUNT(*) as failed_count')
            ->groupBy('ip_address')
            ->havingRaw('COUNT(*) >= ?', [$minFailedAttempts])
            ->orderByDesc('failed_count')
            ->get()
            ->toArray();
    }
}