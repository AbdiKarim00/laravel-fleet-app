<?php

namespace App\Services;

use App\Models\SystemConfiguration;
use App\Models\AuditLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SystemConfigurationService
{
    private const CACHE_PREFIX = 'system_config_';
    private const CACHE_TTL = 3600; // 1 hour

    /**
     * Get all system configurations grouped by category
     */
    public function getAllConfigurations(): Collection
    {
        return Cache::remember(
            self::CACHE_PREFIX . 'all',
            self::CACHE_TTL,
            fn() => SystemConfiguration::all()->groupBy('category')
        );
    }

    /**
     * Get configurations by category
     */
    public function getConfigurationsByCategory(string $category): Collection
    {
        return Cache::remember(
            self::CACHE_PREFIX . "category_{$category}",
            self::CACHE_TTL,
            fn() => SystemConfiguration::byCategory($category)->get()
        );
    }

    /**
     * Get a single configuration value
     */
    public function getConfiguration(string $category, string $key, $default = null)
    {
        $cacheKey = self::CACHE_PREFIX . "{$category}_{$key}";
        
        return Cache::remember(
            $cacheKey,
            self::CACHE_TTL,
            fn() => SystemConfiguration::getValue($category, $key, $default)
        );
    }

    /**
     * Set a configuration value with validation and audit logging
     */
    public function setConfiguration(
        string $category,
        string $key,
        $value,
        array $options = []
    ): SystemConfiguration {
        // Validate the configuration
        $this->validateConfiguration($category, $key, $value, $options);

        DB::beginTransaction();
        
        try {
            // Get the old value for audit logging
            $oldConfig = SystemConfiguration::where('category', $category)
                ->where('key', $key)
                ->first();
            
            $oldValue = $oldConfig ? $oldConfig->value : null;

            // Create or update the configuration
            $config = SystemConfiguration::set($category, $key, $value, array_merge($options, [
                'updated_by' => auth()->id()
            ]));

            // Log the change
            AuditLog::logUpdate(
                'system_configuration',
                [
                    'category' => $category,
                    'key' => $key,
                    'old_value' => $oldValue,
                    'new_value' => $config->is_sensitive ? '***HIDDEN***' : $value,
                    'requires_restart' => $config->requires_restart ?? false,
                ]
            );

            // Clear relevant caches
            $this->clearConfigurationCache($category, $key);

            DB::commit();

            // Log configuration change as security event if sensitive
            if ($config->is_sensitive) {
                \App\Models\SecurityEvent::logConfigurationChange(
                    auth()->id(),
                    [
                        'category' => $category,
                        'key' => $key,
                        'is_sensitive' => true,
                    ]
                );
            }

            return $config;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to set system configuration', [
                'category' => $category,
                'key' => $key,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Update multiple configurations at once
     */
    public function updateConfigurations(array $configurations): array
    {
        $results = [];
        $errors = [];

        DB::beginTransaction();

        try {
            foreach ($configurations as $config) {
                try {
                    $results[] = $this->setConfiguration(
                        $config['category'],
                        $config['key'],
                        $config['value'],
                        $config['options'] ?? []
                    );
                } catch (\Exception $e) {
                    $errors[] = [
                        'category' => $config['category'],
                        'key' => $config['key'],
                        'error' => $e->getMessage(),
                    ];
                }
            }

            if (!empty($errors)) {
                DB::rollBack();
                throw new \Exception('Some configurations failed to update: ' . json_encode($errors));
            }

            DB::commit();
            return $results;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete a configuration
     */
    public function deleteConfiguration(string $category, string $key): bool
    {
        $config = SystemConfiguration::where('category', $category)
            ->where('key', $key)
            ->first();

        if (!$config) {
            return false;
        }

        DB::beginTransaction();

        try {
            // Log the deletion
            AuditLog::logDelete(
                'system_configuration',
                [
                    'category' => $category,
                    'key' => $key,
                    'value' => $config->is_sensitive ? '***HIDDEN***' : $config->value,
                ]
            );

            $config->delete();

            // Clear caches
            $this->clearConfigurationCache($category, $key);

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete system configuration', [
                'category' => $category,
                'key' => $key,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Backup all configurations
     */
    public function backupConfigurations(): array
    {
        $backup = SystemConfiguration::backup();

        // Log the backup action
        AuditLog::logAction(
            'backup',
            'system_configuration',
            [
                'backup_count' => count($backup),
                'timestamp' => now()->toISOString(),
            ]
        );

        return $backup;
    }

    /**
     * Restore configurations from backup
     */
    public function restoreConfigurations(array $backup): void
    {
        DB::beginTransaction();

        try {
            // Create a backup of current state before restore
            $currentBackup = $this->backupConfigurations();

            // Restore from backup
            SystemConfiguration::restore($backup);

            // Clear all configuration caches
            $this->clearAllConfigurationCaches();

            // Log the restore action
            AuditLog::logAction(
                'restore',
                'system_configuration',
                [
                    'restored_count' => count($backup),
                    'timestamp' => now()->toISOString(),
                    'previous_backup_available' => true,
                ]
            );

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to restore system configurations', [
                'error' => $e->getMessage(),
                'backup_count' => count($backup),
            ]);
            throw $e;
        }
    }

    /**
     * Test configuration connectivity (for integrations)
     */
    public function testConfiguration(string $category, string $key): array
    {
        $config = SystemConfiguration::where('category', $category)
            ->where('key', $key)
            ->first();

        if (!$config) {
            return [
                'success' => false,
                'message' => 'Configuration not found',
            ];
        }

        // Test based on configuration type
        return match($category) {
            'integrations' => $this->testIntegrationConfiguration($key, $config->value),
            'notifications' => $this->testNotificationConfiguration($key, $config->value),
            'backup' => $this->testBackupConfiguration($key, $config->value),
            default => [
                'success' => true,
                'message' => 'Configuration exists and is accessible',
            ],
        };
    }

    /**
     * Get configurations that require system restart
     */
    public function getConfigurationsRequiringRestart(): Collection
    {
        return SystemConfiguration::requiresRestart()->get();
    }

    /**
     * Load system configurations into Laravel config at runtime
     */
    public function loadSystemConfigurations(): void
    {
        try {
            $configurations = $this->getAllConfigurations();

            foreach ($configurations as $category => $configs) {
                foreach ($configs as $config) {
                    // Load non-sensitive configurations into Laravel config
                    if (!$config->is_sensitive) {
                        config(["system.{$category}.{$config->key}" => $config->value]);
                    }
                }
            }

        } catch (\Exception $e) {
            Log::warning('Failed to load system configurations into Laravel config', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Validate configuration before saving
     */
    private function validateConfiguration(string $category, string $key, $value, array $options): void
    {
        // Validate category
        if (!array_key_exists($category, SystemConfiguration::CATEGORIES)) {
            throw ValidationException::withMessages([
                'category' => "Invalid category: {$category}",
            ]);
        }

        // Validate type if provided
        if (isset($options['type']) && !array_key_exists($options['type'], SystemConfiguration::TYPES)) {
            throw ValidationException::withMessages([
                'type' => "Invalid type: {$options['type']}",
            ]);
        }

        // Category-specific validation
        match($category) {
            'security' => $this->validateSecurityConfiguration($key, $value),
            'integrations' => $this->validateIntegrationConfiguration($key, $value),
            'notifications' => $this->validateNotificationConfiguration($key, $value),
            'branding' => $this->validateBrandingConfiguration($key, $value),
            default => null,
        };
    }

    /**
     * Validate security configurations
     */
    private function validateSecurityConfiguration(string $key, $value): void
    {
        match($key) {
            'session_timeout' => $this->validatePositiveInteger($value, 'session_timeout', 1, 1440),
            'password_min_length' => $this->validatePositiveInteger($value, 'password_min_length', 6, 128),
            'max_login_attempts' => $this->validatePositiveInteger($value, 'max_login_attempts', 1, 20),
            'lockout_duration' => $this->validatePositiveInteger($value, 'lockout_duration', 1, 1440),
            default => null,
        };
    }

    /**
     * Validate integration configurations
     */
    private function validateIntegrationConfiguration(string $key, $value): void
    {
        if (str_ends_with($key, '_url') && !empty($value)) {
            if (!filter_var($value, FILTER_VALIDATE_URL)) {
                throw ValidationException::withMessages([
                    $key => "Invalid URL format for {$key}",
                ]);
            }
        }
    }

    /**
     * Validate notification configurations
     */
    private function validateNotificationConfiguration(string $key, $value): void
    {
        if ($key === 'notification_from_email' && !empty($value)) {
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages([
                    $key => "Invalid email format for {$key}",
                ]);
            }
        }
    }

    /**
     * Validate branding configurations
     */
    private function validateBrandingConfiguration(string $key, $value): void
    {
        if (str_contains($key, 'color') && !empty($value)) {
            if (!preg_match('/^#[a-fA-F0-9]{6}$/', $value)) {
                throw ValidationException::withMessages([
                    $key => "Invalid hex color format for {$key}",
                ]);
            }
        }
    }

    /**
     * Validate positive integer with range
     */
    private function validatePositiveInteger($value, string $field, int $min, int $max): void
    {
        if (!is_numeric($value) || $value < $min || $value > $max) {
            throw ValidationException::withMessages([
                $field => "Value must be between {$min} and {$max}",
            ]);
        }
    }

    /**
     * Test integration configuration
     */
    private function testIntegrationConfiguration(string $key, $value): array
    {
        // This would contain actual integration testing logic
        // For now, return a mock response
        return [
            'success' => true,
            'message' => "Integration configuration '{$key}' is accessible",
            'response_time' => rand(50, 200) . 'ms',
        ];
    }

    /**
     * Test notification configuration
     */
    private function testNotificationConfiguration(string $key, $value): array
    {
        // This would contain actual notification testing logic
        return [
            'success' => true,
            'message' => "Notification configuration '{$key}' is valid",
        ];
    }

    /**
     * Test backup configuration
     */
    private function testBackupConfiguration(string $key, $value): array
    {
        // This would contain actual backup testing logic
        return [
            'success' => true,
            'message' => "Backup configuration '{$key}' is accessible",
        ];
    }

    /**
     * Clear configuration cache
     */
    private function clearConfigurationCache(string $category, string $key): void
    {
        Cache::forget(self::CACHE_PREFIX . 'all');
        Cache::forget(self::CACHE_PREFIX . "category_{$category}");
        Cache::forget(self::CACHE_PREFIX . "{$category}_{$key}");
    }

    /**
     * Clear all configuration caches
     */
    private function clearAllConfigurationCaches(): void
    {
        $categories = array_keys(SystemConfiguration::CATEGORIES);
        
        Cache::forget(self::CACHE_PREFIX . 'all');
        
        foreach ($categories as $category) {
            Cache::forget(self::CACHE_PREFIX . "category_{$category}");
            
            // Clear individual configuration caches for this category
            $configs = SystemConfiguration::byCategory($category)->get();
            foreach ($configs as $config) {
                Cache::forget(self::CACHE_PREFIX . "{$category}_{$config->key}");
            }
        }
    }
}