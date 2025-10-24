<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SystemConfiguration extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'key',
        'value',
        'metadata',
        'data_type',
        'is_sensitive',
        'requires_restart',
        'is_readonly',
        'description',
        'group_name',
        'sort_order',
        'created_by',
        'updated_by',
        'change_history',
        'last_validated_at',
        'validation_errors',
    ];

    protected $casts = [
        'metadata' => 'array',
        'change_history' => 'array',
    ];

    // Data type constants
    const TYPE_STRING = 'string';
    const TYPE_INTEGER = 'integer';
    const TYPE_BOOLEAN = 'boolean';
    const TYPE_JSON = 'json';
    const TYPE_ENCRYPTED = 'encrypted';
    const TYPE_FILE = 'file';

    // Category constants for government systems
    const CATEGORY_APPLICATION = 'application';
    const CATEGORY_GENERAL = 'general';
    const CATEGORY_SECURITY = 'security';
    const CATEGORY_INTEGRATION = 'integration';
    const CATEGORY_COMPLIANCE = 'compliance';
    const CATEGORY_AUDIT = 'audit';
    const CATEGORY_NOTIFICATION = 'notification';
    const CATEGORY_BACKUP = 'backup';
    const CATEGORY_PERFORMANCE = 'performance';
    const CATEGORY_EMAIL = 'email';
    const CATEGORY_BRANDING = 'branding';
    const CATEGORY_MAINTENANCE = 'maintenance';

    // All available categories
    const CATEGORIES = [
        self::CATEGORY_APPLICATION => 'Application Settings',
        self::CATEGORY_GENERAL => 'General Settings',
        self::CATEGORY_SECURITY => 'Security Settings',
        self::CATEGORY_INTEGRATION => 'Integration Settings',
        self::CATEGORY_COMPLIANCE => 'Compliance Settings',
        self::CATEGORY_AUDIT => 'Audit Settings',
        self::CATEGORY_NOTIFICATION => 'Notification Settings',
        self::CATEGORY_BACKUP => 'Backup Settings',
        self::CATEGORY_PERFORMANCE => 'Performance Settings',
        self::CATEGORY_EMAIL => 'Email Settings',
        self::CATEGORY_BRANDING => 'Branding Settings',
        self::CATEGORY_MAINTENANCE => 'Maintenance Settings',
    ];

    // Data type constants with descriptions
    const TYPES = [
        self::TYPE_STRING => 'Text String',
        self::TYPE_INTEGER => 'Integer Number',
        self::TYPE_BOOLEAN => 'Boolean (True/False)',
        self::TYPE_JSON => 'JSON Object',
        self::TYPE_ENCRYPTED => 'Encrypted Text',
        self::TYPE_FILE => 'File Path',
    ];

    // Relationships
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Accessors
    public function getDecryptedValueAttribute()
    {
        if ($this->data_type === self::TYPE_ENCRYPTED && $this->value) {
            try {
                return Crypt::decryptString($this->value);
            } catch (\Exception $e) {
                return null;
            }
        }
        
        return $this->value;
    }

    public function getTypedValueAttribute()
    {
        $value = $this->data_type === self::TYPE_ENCRYPTED ? $this->decrypted_value : $this->value;
        
        return match($this->data_type) {
            self::TYPE_INTEGER => (int) $value,
            self::TYPE_BOOLEAN => (bool) $value,
            self::TYPE_JSON => json_decode($value, true),
            default => $value,
        };
    }

    public function getDisplayValueAttribute()
    {
        if ($this->is_sensitive) {
            return '••••••••';
        }
        
        return $this->typed_value;
    }

    public function getDisplayValue()
    {
        if ($this->is_sensitive) {
            return '***HIDDEN***';
        }
        
        return $this->typed_value;
    }

    // Mutators
    public function setValueAttribute($value)
    {
        if ($this->data_type === self::TYPE_ENCRYPTED && $value) {
            $this->attributes['value'] = Crypt::encryptString($value);
        } elseif ($this->data_type === self::TYPE_JSON && is_array($value)) {
            $this->attributes['value'] = json_encode($value);
        } elseif ($this->data_type === self::TYPE_BOOLEAN) {
            $this->attributes['value'] = $value ? '1' : '0';
        } else {
            $this->attributes['value'] = $value;
        }
    }

    // Methods
    public function updateValue($newValue, User $user, ?string $reason = null): bool
    {
        $oldValue = $this->is_sensitive ? '••••••••' : $this->typed_value;
        $displayNewValue = $this->is_sensitive ? '••••••••' : $newValue;
        
        // Add to change history
        $history = $this->change_history ?? [];
        
        // Ensure history is an array (in case it's stored as JSON string or other format)
        if (is_string($history)) {
            $history = json_decode($history, true) ?? [];
        } elseif (!is_array($history)) {
            $history = [];
        }
        
        $history[] = [
            'old_value' => $oldValue,
            'new_value' => $displayNewValue,
            'changed_by' => $user->id,
            'changed_by_name' => $user->name,
            'changed_at' => now()->toISOString(),
            'reason' => $reason,
            'ip_address' => request()->ip(),
        ];

        $this->update([
            'value' => $newValue,
            'updated_by' => $user->id,
            'change_history' => $history,
        ]);

        return true;
    }

    public function validate(): bool
    {
        $errors = [];
        $metadata = $this->metadata ?? [];

        // Required validation
        if (($metadata['required'] ?? false) && empty($this->value)) {
            $errors[] = 'This field is required';
        }

        // Type validation
        switch ($this->data_type) {
            case self::TYPE_INTEGER:
                if (!is_numeric($this->value)) {
                    $errors[] = 'Must be a valid number';
                }
                break;
            case self::TYPE_BOOLEAN:
                if (!in_array($this->value, ['0', '1', 'true', 'false', true, false])) {
                    $errors[] = 'Must be a valid boolean value';
                }
                break;
            case self::TYPE_JSON:
                if ($this->value && json_decode($this->value) === null) {
                    $errors[] = 'Must be valid JSON';
                }
                break;
        }

        // Custom validation rules
        if (isset($metadata['validation'])) {
            foreach ($metadata['validation'] as $rule => $ruleValue) {
                switch ($rule) {
                    case 'min_length':
                        if (strlen($this->value) < $ruleValue) {
                            $errors[] = "Must be at least {$ruleValue} characters";
                        }
                        break;
                    case 'max_length':
                        if (strlen($this->value) > $ruleValue) {
                            $errors[] = "Must not exceed {$ruleValue} characters";
                        }
                        break;
                    case 'pattern':
                        if (!preg_match($ruleValue, $this->value)) {
                            $errors[] = 'Invalid format';
                        }
                        break;
                    case 'min_value':
                        if (is_numeric($this->value) && $this->value < $ruleValue) {
                            $errors[] = "Must be at least {$ruleValue}";
                        }
                        break;
                    case 'max_value':
                        if (is_numeric($this->value) && $this->value > $ruleValue) {
                            $errors[] = "Must not exceed {$ruleValue}";
                        }
                        break;
                }
            }
        }

        $this->update([
            'last_validated_at' => now(),
            'validation_errors' => empty($errors) ? null : implode(', ', $errors),
        ]);

        return empty($errors);
    }

    // Scopes
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByGroup($query, string $group)
    {
        return $query->where('group_name', $group);
    }

    public function scopeSensitive($query)
    {
        return $query->where('is_sensitive', true);
    }

    public function scopeRequiresRestart($query)
    {
        return $query->where('requires_restart', true);
    }

    public function scopeReadonly($query)
    {
        return $query->where('is_readonly', true);
    }

    public function scopeNonSensitive($query)
    {
        return $query->where('is_sensitive', false);
    }

    // Static methods
    public static function getValue(string $category, string $key, $default = null)
    {
        $config = self::where('category', $category)->where('key', $key)->first();
        return $config ? $config->typed_value : $default;
    }

    public static function setValue(string $category, string $key, $value, User $user, ?string $reason = null): bool
    {
        $config = self::where('category', $category)->where('key', $key)->first();
        
        if (!$config) {
            return false;
        }

        return $config->updateValue($value, $user, $reason);
    }

    public static function getByCategory(string $category)
    {
        return self::where('category', $category)
            ->orderBy('group_name')
            ->orderBy('sort_order')
            ->orderBy('key')
            ->get();
    }

    public static function get(string $category, string $key, $default = null)
    {
        $config = self::where('category', $category)->where('key', $key)->first();
        return $config ? $config->typed_value : $default;
    }

    public static function set(string $category, string $key, $value, array $options = []): self
    {
        $config = self::updateOrCreate(
            ['category' => $category, 'key' => $key],
            array_merge([
                'value' => $value,
                'data_type' => $options['type'] ?? self::TYPE_STRING,
                'description' => $options['description'] ?? null,
                'group_name' => $options['group_name'] ?? null,
                'is_sensitive' => $options['is_sensitive'] ?? false,
                'requires_restart' => $options['requires_restart'] ?? false,
                'is_readonly' => $options['is_readonly'] ?? false,
                'sort_order' => $options['sort_order'] ?? 0,
                'metadata' => $options['metadata'] ?? null,
                'updated_by' => $options['updated_by'] ?? null,
            ], $options)
        );

        // Clear relevant caches
        Cache::forget("system_config_all");
        Cache::forget("system_config_category_{$category}");
        Cache::forget("system_config_{$category}_{$key}");

        return $config;
    }

    public static function backup(): array
    {
        return self::all()->map(function ($config) {
            return [
                'category' => $config->category,
                'key' => $config->key,
                'value' => $config->value,
                'data_type' => $config->data_type,
                'description' => $config->description,
                'group_name' => $config->group_name,
                'is_sensitive' => $config->is_sensitive,
                'requires_restart' => $config->requires_restart,
                'is_readonly' => $config->is_readonly,
                'sort_order' => $config->sort_order,
                'metadata' => $config->metadata,
            ];
        })->toArray();
    }

    public static function restore(array $backup): void
    {
        DB::beginTransaction();
        
        try {
            // Clear existing configurations
            self::truncate();
            
            // Restore from backup
            foreach ($backup as $config) {
                self::create($config);
            }
            
            // Clear all caches
            Cache::flush();
            
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}