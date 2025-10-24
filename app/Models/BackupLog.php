<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class BackupLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'status',
        'size_bytes',
        'duration_seconds',
        'file_path',
        'error_message',
        'metadata',
        'started_at',
        'completed_at'
    ];

    protected $casts = [
        'metadata' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime'
    ];

    public function getSizeFormattedAttribute(): string
    {
        if (!$this->size_bytes) {
            return '0 B';
        }
        
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = $this->size_bytes;
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 1) . ' ' . $units[$i];
    }

    public function getDurationFormattedAttribute(): string
    {
        if (!$this->duration_seconds) {
            return '0s';
        }
        
        $minutes = floor($this->duration_seconds / 60);
        $seconds = $this->duration_seconds % 60;
        
        if ($minutes > 0) {
            return "{$minutes}m {$seconds}s";
        }
        
        return "{$seconds}s";
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public static function getRecentBackups(int $limit = 10): array
    {
        return self::orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($backup) {
                return [
                    'id' => $backup->id,
                    'type' => $backup->type,
                    'size' => $backup->size_formatted,
                    'created_at' => $backup->created_at->toISOString(),
                    'status' => $backup->status,
                    'duration' => $backup->duration_formatted,
                ];
            })
            ->toArray();
    }

    public static function getBackupHistory(int $days = 30): array
    {
        return self::recent($days)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($backup) {
                return [
                    'date' => $backup->created_at->format('Y-m-d'),
                    'status' => $backup->status === 'completed' ? 'success' : 'failed',
                    'size' => $backup->size_formatted,
                    'type' => $backup->type
                ];
            })
            ->toArray();
    }

    public static function getLastBackupInfo(): ?array
    {
        $lastBackup = self::completed()
            ->orderBy('completed_at', 'desc')
            ->first();
            
        if (!$lastBackup) {
            return null;
        }
        
        return [
            'date' => $lastBackup->completed_at->toISOString(),
            'type' => $lastBackup->type,
            'status' => $lastBackup->status,
            'size' => $lastBackup->size_formatted
        ];
    }

    public static function getTotalBackupSize(): int
    {
        return self::completed()->sum('size_bytes');
    }
}
