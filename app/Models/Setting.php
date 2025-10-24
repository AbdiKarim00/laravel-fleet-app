<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'key',
        'value',
        'type'
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    // Type constants
    public const TYPE_USER = 'user';
    public const TYPE_SYSTEM = 'system';

    public const TYPES = [
        self::TYPE_USER => 'User Setting',
        self::TYPE_SYSTEM => 'System Setting',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByKey($query, string $key)
    {
        return $query->where('key', $key);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeUserSettings($query)
    {
        return $query->where('type', self::TYPE_USER);
    }

    public function scopeSystemSettings($query)
    {
        return $query->where('type', self::TYPE_SYSTEM);
    }

    // Static helper methods
    public static function getUserSetting(int $userId, string $key, $default = null)
    {
        $setting = self::where('user_id', $userId)->where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public static function setUserSetting(int $userId, string $key, $value): self
    {
        return self::updateOrCreate(
            ['user_id' => $userId, 'key' => $key],
            ['value' => $value, 'type' => self::TYPE_USER]
        );
    }

    public static function getSystemSetting(string $key, $default = null)
    {
        $setting = self::whereNull('user_id')->where('key', $key)->where('type', self::TYPE_SYSTEM)->first();
        return $setting ? $setting->value : $default;
    }

    public static function setSystemSetting(string $key, $value): self
    {
        return self::updateOrCreate(
            ['user_id' => null, 'key' => $key, 'type' => self::TYPE_SYSTEM],
            ['value' => $value]
        );
    }
}
