<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemConfiguration;
use App\Models\BackupLog;
use App\Models\MailTemplate;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Carbon\Carbon;

class SystemConfigurationController extends Controller
{
    /**
     * Display application settings page (main index)
     */
    public function index(Request $request)
    {
        try {
            // Get all configurations and group them simply
            $configurations = SystemConfiguration::where('category', 'application')
                ->orderBy('key')
                ->get()
                ->map(function($config) {
                    return [
                        'id' => $config->id,
                        'category' => $config->category,
                        'key' => $config->key,
                        'value' => $config->value,
                        'display_name' => ucwords(str_replace('_', ' ', $config->key)),
                        'description' => 'Configuration setting for ' . $config->key,
                        'type' => 'string',
                        'group' => 'General',
                    ];
                })
                ->groupBy('group');

            return Inertia::render('Admin/Config/Application/Index', [
                'configurations' => $configurations,
                'systemStatus' => [
                    'status' => 'healthy',
                    'uptime' => $this->getSystemUptime(),
                    'version' => config('app.version', '1.0.0')
                ],
                'recentChanges' => [],
                'categories' => ['General'],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load application settings: ' . $e->getMessage());
            
            return Inertia::render('Admin/Config/Application/Index', [
                'configurations' => collect(['General' => []]),
                'systemStatus' => [
                    'status' => 'error',
                    'message' => 'Failed to load system status'
                ],
                'recentChanges' => [],
                'categories' => ['General'],
                'error' => 'Failed to load application settings: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update configuration value
     */
    public function updateConfiguration(Request $request, int $id)
    {
        $request->validate([
            'value' => 'required',
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $configuration = SystemConfiguration::findOrFail($id);
            
            if ($configuration->is_readonly) {
                return back()->withErrors(['error' => 'This configuration is read-only and cannot be modified.']);
            }

            // Validate the new value
            $tempConfig = clone $configuration;
            $tempConfig->value = $request->value;
            
            if (!$tempConfig->validate()) {
                return back()->withErrors(['error' => 'Invalid value: ' . $tempConfig->validation_errors]);
            }

            // Update the configuration
            $configuration->updateValue(
                $request->value,
                auth()->user(),
                $request->reason
            );

            $message = 'Configuration updated successfully.';
            if ($configuration->requires_restart) {
                $message .= ' Note: System restart may be required for changes to take effect.';
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Failed to update configuration: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to update configuration: ' . $e->getMessage()]);
        }
    }

    /**
     * Bulk update configurations
     */
    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'configurations' => 'required|array',
            'configurations.*.id' => 'required|integer|exists:system_configurations,id',
            'configurations.*.value' => 'required',
            'reason' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        
        try {
            $requiresRestart = false;
            $updatedCount = 0;

            foreach ($request->configurations as $configData) {
                $configuration = SystemConfiguration::findOrFail($configData['id']);
                
                if ($configuration->is_readonly) {
                    continue;
                }

                // Validate the new value
                $tempConfig = clone $configuration;
                $tempConfig->value = $configData['value'];
                
                if (!$tempConfig->validate()) {
                    DB::rollBack();
                    return back()->withErrors(['error' => "Invalid value for {$configuration->key}: {$tempConfig->validation_errors}"]);
                }

                // Update the configuration
                $configuration->updateValue(
                    $configData['value'],
                    auth()->user(),
                    $request->reason
                );

                if ($configuration->requires_restart) {
                    $requiresRestart = true;
                }

                $updatedCount++;
            }

            DB::commit();

            $message = "{$updatedCount} configuration(s) updated successfully.";
            if ($requiresRestart) {
                $message .= ' Note: System restart may be required for some changes to take effect.';
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to bulk update configurations: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to update configurations: ' . $e->getMessage()]);
        }
    }

    /**
     * Reset configuration to default value
     */
    public function resetToDefault(Request $request, int $id)
    {
        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $configuration = SystemConfiguration::findOrFail($id);
            
            if ($configuration->is_readonly) {
                return back()->withErrors(['error' => 'This configuration is read-only and cannot be reset.']);
            }

            $defaultValue = $configuration->metadata['default'] ?? '';
            
            $configuration->updateValue(
                $defaultValue,
                auth()->user(),
                $request->reason ?: 'Reset to default value'
            );

            return back()->with('success', 'Configuration reset to default value successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to reset configuration: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to reset configuration: ' . $e->getMessage()]);
        }
    }

    /**
     * Export configurations
     */
    public function exportConfigurations(Request $request)
    {
        try {
            $category = $request->input('category', SystemConfiguration::CATEGORY_APPLICATION);
            
            $configurations = SystemConfiguration::byCategory($category)
                ->orderBy('group_name')
                ->orderBy('sort_order')
                ->orderBy('key')
                ->get();

            $export = [
                'exported_at' => now()->toISOString(),
                'exported_by' => auth()->user()->name,
                'category' => $category,
                'configurations' => $configurations->map(function ($config) {
                    return [
                        'key' => $config->key,
                        'value' => $config->is_sensitive ? '••••••••' : $config->typed_value,
                        'description' => $config->description,
                        'group_name' => $config->group_name,
                        'data_type' => $config->data_type,
                        'is_sensitive' => $config->is_sensitive,
                        'requires_restart' => $config->requires_restart,
                    ];
                }),
            ];

            return response()->json([
                'success' => true,
                'data' => $export,
                'filename' => "system_config_{$category}_" . now()->format('Y-m-d_H-i-s') . '.json'
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to export configurations: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to export configurations: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get system status information
     */
    private function getSystemStatus(): array
    {
        try {
            return [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'environment' => app()->environment(),
                'debug_mode' => config('app.debug'),
                'timezone' => config('app.timezone'),
                'locale' => config('app.locale'),
                'database_connection' => config('database.default'),
                'cache_driver' => config('cache.default'),
                'queue_driver' => config('queue.default'),
                'mail_driver' => config('mail.default'),
                'last_config_update' => SystemConfiguration::latest('updated_at')->first()?->updated_at?->format('Y-m-d H:i:s'),
                'total_configurations' => SystemConfiguration::count(),
                'sensitive_configurations' => SystemConfiguration::sensitive()->count(),
                'readonly_configurations' => SystemConfiguration::readonly()->count(),
            ];
        } catch (\Exception $e) {
            Log::warning('Failed to get system status: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent configuration changes
     */
    private function getRecentChanges(): array
    {
        try {
            return SystemConfiguration::whereNotNull('change_history')
                ->with(['updatedBy'])
                ->latest('updated_at')
                ->limit(10)
                ->get()
                ->map(function ($config) {
                    $lastChange = collect($config->change_history)->last();
                    return [
                        'id' => $config->id,
                        'key' => $config->key,
                        'group_name' => $config->group_name,
                        'changed_by' => $lastChange['changed_by_name'] ?? 'Unknown',
                        'changed_at' => $lastChange['changed_at'] ?? $config->updated_at->toISOString(),
                        'reason' => $lastChange['reason'] ?? 'No reason provided',
                        'requires_restart' => $config->requires_restart,
                    ];
                })
                ->toArray();
        } catch (\Exception $e) {
            Log::warning('Failed to get recent changes: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Display email configuration page
     */
    public function emailConfiguration(Request $request)
    {
        try {
            // Get email-related configurations
            $configurations = SystemConfiguration::where('category', SystemConfiguration::CATEGORY_EMAIL)
                ->orderBy('key')
                ->get();

            // If no email configurations exist, create default ones
            if ($configurations->isEmpty()) {
                $this->createDefaultEmailConfigurations();
                $configurations = SystemConfiguration::where('category', SystemConfiguration::CATEGORY_EMAIL)
                    ->orderBy('key')
                    ->get();
            }

            $configurations = $configurations->map(function($config) {
                return [
                    'id' => $config->id,
                    'category' => $config->category,
                    'key' => $config->key,
                    'value' => $config->is_sensitive ? '••••••••' : $config->value,
                    'display_name' => ucwords(str_replace(['_', 'mail', 'email'], [' ', 'Mail', 'Email'], $config->key)),
                    'description' => $this->getEmailConfigDescription($config->key),
                    'type' => $this->getEmailConfigType($config->key),
                    'group' => $this->getEmailConfigGroup($config->key),
                    'is_sensitive' => $config->is_sensitive ?? false,
                    'requires_restart' => $config->requires_restart ?? false,
                ];
            })->groupBy('group');

            // Get mail templates grouped by category
            $mailTemplates = MailTemplate::orderBy('category')
                ->orderBy('display_name')
                ->get()
                ->groupBy('category');

            return Inertia::render('Admin/Config/Email/Index', [
                'configurations' => $configurations,
                'emailStatus' => $this->getEmailStatus(),
                'recentChanges' => $this->getRecentEmailChanges(),
                'testResults' => session('email_test_results'),
                'mailTemplates' => $mailTemplates,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load email configuration: ' . $e->getMessage());
            
            return Inertia::render('Admin/Config/Email/Index', [
                'configurations' => collect(['SMTP Settings' => []]),
                'emailStatus' => ['status' => 'error', 'message' => 'Failed to load email status'],
                'recentChanges' => [],
                'mailTemplates' => collect([]),
                'error' => 'Failed to load email configuration: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update email configuration
     */
    public function updateEmailConfiguration(Request $request)
    {
        $request->validate([
            'configurations' => 'required|array',
            'configurations.*.id' => 'required|integer|exists:system_configurations,id',
            'configurations.*.value' => 'required',
            'reason' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        
        try {
            $updatedCount = 0;

            foreach ($request->configurations as $configData) {
                $configuration = SystemConfiguration::findOrFail($configData['id']);
                
                if ($configuration->is_readonly) {
                    continue;
                }

                // Update the configuration
                $configuration->updateValue(
                    $configData['value'],
                    auth()->user(),
                    $request->reason ?: 'Email configuration update'
                );

                $updatedCount++;
            }

            DB::commit();

            $message = "{$updatedCount} email configuration(s) updated successfully.";
            
            // Add info about restart requirement if any config requires it
            $requiresRestart = false;
            foreach ($request->configurations as $configData) {
                $configuration = SystemConfiguration::findOrFail($configData['id']);
                if ($configuration->requires_restart) {
                    $requiresRestart = true;
                    break;
                }
            }
            
            if ($requiresRestart) {
                return back()->with('warning', $message . ' Some changes may require a system restart to take effect.');
            }
            
            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update email configuration: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to update email configuration: ' . $e->getMessage()]);
        }
    }

    /**
     * Test email configuration
     */
    public function testEmailConfiguration(Request $request)
    {
        $request->validate([
            'test_email' => 'required|email',
            'test_type' => 'required|in:connection,send_test',
        ]);

        try {
            $results = [];
            
            if ($request->test_type === 'connection') {
                // Test SMTP connection
                $results = $this->testSmtpConnection();
            } elseif ($request->test_type === 'send_test') {
                // Send test email
                $results = $this->sendTestEmail($request->test_email);
            }

            if ($results['success']) {
                return back()->with('success', $results['message']);
            } else {
                return back()->with('error', $results['message']);
            }
        } catch (\Exception $e) {
            Log::error('Email test failed: ' . $e->getMessage());
            return back()->with('error', 'Email test failed: ' . $e->getMessage());
        }
    }

    /**
     * Create default email configurations
     */
    private function createDefaultEmailConfigurations()
    {
        $defaultConfigs = [
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_driver',
                'value' => config('mail.default', 'smtp'),
                'description' => 'Email driver (smtp, sendmail, mailgun, etc.)',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['required' => true],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_host',
                'value' => config('mail.mailers.smtp.host', 'localhost'),
                'description' => 'SMTP server hostname',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['required' => true],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_port',
                'value' => config('mail.mailers.smtp.port', '587'),
                'description' => 'SMTP server port',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_INTEGER,
                'metadata' => ['required' => true],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_username',
                'value' => config('mail.mailers.smtp.username') ?? '',
                'description' => 'SMTP username',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'is_sensitive' => true,
                'metadata' => [],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_password',
                'value' => config('mail.mailers.smtp.password') ?? '',
                'description' => 'SMTP password',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_ENCRYPTED,
                'is_sensitive' => true,
                'metadata' => [],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_encryption',
                'value' => config('mail.mailers.smtp.encryption') ?? 'tls',
                'description' => 'Email encryption (tls, ssl, or none)',
                'group_name' => 'SMTP Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => [],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_from_address',
                'value' => config('mail.from.address', 'noreply@example.com'),
                'description' => 'Default from email address',
                'group_name' => 'Email Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['required' => true],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_EMAIL,
                'key' => 'mail_from_name',
                'value' => config('mail.from.name', 'Fleet Management System'),
                'description' => 'Default from name',
                'group_name' => 'Email Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['required' => true],
            ],
        ];

        foreach ($defaultConfigs as $config) {
            SystemConfiguration::create($config);
        }
    }

    /**
     * Get email configuration description
     */
    private function getEmailConfigDescription(string $key): string
    {
        $descriptions = [
            'mail_driver' => 'Email driver (smtp, sendmail, mailgun, etc.)',
            'mail_host' => 'SMTP server hostname',
            'mail_port' => 'SMTP server port (usually 587 for TLS, 465 for SSL)',
            'mail_username' => 'SMTP authentication username',
            'mail_password' => 'SMTP authentication password',
            'mail_encryption' => 'Email encryption method (tls, ssl, or null)',
            'mail_from_address' => 'Default sender email address',
            'mail_from_name' => 'Default sender name',
            'email_notifications_enabled' => 'Enable/disable email notifications',
            'email_queue_enabled' => 'Queue emails for background processing',
        ];

        return $descriptions[$key] ?? 'Email configuration setting';
    }

    /**
     * Get email configuration type
     */
    private function getEmailConfigType(string $key): string
    {
        $types = [
            'mail_port' => 'number',
            'email_notifications_enabled' => 'boolean',
            'email_queue_enabled' => 'boolean',
        ];

        return $types[$key] ?? 'string';
    }

    /**
     * Get email configuration group
     */
    private function getEmailConfigGroup(string $key): string
    {
        if (str_starts_with($key, 'mail_')) {
            if (in_array($key, ['mail_from_address', 'mail_from_name'])) {
                return 'Email Settings';
            }
            return 'SMTP Settings';
        }

        return 'Email Settings';
    }

    /**
     * Get email system status
     */
    private function getEmailStatus(): array
    {
        try {
            // Get email configurations from database (SystemConfiguration)
            $driver = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_EMAIL, 'mail_driver', config('mail.default', 'smtp'));
            $host = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_EMAIL, 'mail_host', config('mail.mailers.smtp.host', 'localhost'));
            $port = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_EMAIL, 'mail_port', config('mail.mailers.smtp.port', '587'));
            $encryption = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_EMAIL, 'mail_encryption', config('mail.mailers.smtp.encryption', 'tls'));
            $fromAddress = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_EMAIL, 'mail_from_address', config('mail.from.address', 'noreply@example.com'));
            $fromName = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_EMAIL, 'mail_from_name', config('mail.from.name', 'Fleet Management System'));
            $username = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_EMAIL, 'mail_username', '');
            $password = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_EMAIL, 'mail_password', '');

            // Determine overall status based on configuration completeness
            $isConfigured = !empty($host) && !empty($fromAddress) && $host !== 'localhost';
            $hasCredentials = !empty($username) && !empty($password);
            
            $status = 'unknown';
            $statusMessage = 'Email configuration status unknown';
            
            if ($isConfigured && $hasCredentials) {
                $status = 'configured';
                $statusMessage = 'Email system is fully configured';
            } elseif ($isConfigured) {
                $status = 'partial';
                $statusMessage = 'Email system is partially configured (missing credentials)';
            } elseif ($host === 'localhost') {
                $status = 'default';
                $statusMessage = 'Using default localhost configuration';
            }

            return [
                'status' => $status,
                'status_message' => $statusMessage,
                'driver' => $driver,
                'host' => $host,
                'port' => (int) $port,
                'encryption' => $encryption,
                'from_address' => $fromAddress,
                'from_name' => $fromName,
                'username' => $username,
                'has_password' => !empty($password),
                'queue_enabled' => config('queue.default') !== 'sync',
                'last_test' => session('last_email_test'),
                'is_configured' => $isConfigured,
                'has_credentials' => $hasCredentials,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get email status: ' . $e->getMessage());
            return [
                'status' => 'error', 
                'status_message' => 'Failed to get email status: ' . $e->getMessage(),
                'driver' => 'unknown',
                'host' => 'unknown',
                'port' => 0,
                'encryption' => 'unknown',
                'from_address' => 'unknown',
                'from_name' => 'unknown',
                'is_configured' => false,
                'has_credentials' => false,
            ];
        }
    }

    /**
     * Get recent email configuration changes
     */
    private function getRecentEmailChanges(): array
    {
        try {
            return SystemConfiguration::where('category', SystemConfiguration::CATEGORY_EMAIL)
                ->whereNotNull('change_history')
                ->latest('updated_at')
                ->limit(5)
                ->get()
                ->map(function ($config) {
                    $lastChange = collect($config->change_history)->last();
                    return [
                        'key' => $config->key,
                        'changed_by' => $lastChange['changed_by_name'] ?? 'Unknown',
                        'changed_at' => $lastChange['changed_at'] ?? $config->updated_at->toISOString(),
                        'reason' => $lastChange['reason'] ?? 'No reason provided',
                    ];
                })
                ->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Test SMTP connection
     */
    private function testSmtpConnection(): array
    {
        try {
            // Use Laravel's mail configuration to test connection
            $config = config('mail.mailers.smtp');
            
            // Create a socket connection to test SMTP
            $connection = @fsockopen($config['host'], $config['port'], $errno, $errstr, 10);
            
            if (!$connection) {
                throw new \Exception("Could not connect to {$config['host']}:{$config['port']} - {$errstr}");
            }
            
            fclose($connection);

            return [
                'success' => true,
                'message' => 'SMTP connection successful',
                'timestamp' => now()->toISOString()
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'SMTP connection failed: ' . $e->getMessage(),
                'timestamp' => now()->toISOString()
            ];
        }
    }

    /**
     * Send test email
     */
    private function sendTestEmail(string $email): array
    {
        try {
            \Mail::raw('This is a test email from the Fleet Management System.', function ($message) use ($email) {
                $message->to($email)
                        ->subject('Test Email - Fleet Management System')
                        ->from(config('mail.from.address'), config('mail.from.name'));
            });

            return [
                'success' => true,
                'message' => "Test email sent successfully to {$email}",
                'timestamp' => now()->toISOString()
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to send test email: ' . $e->getMessage(),
                'timestamp' => now()->toISOString()
            ];
        }
    }

    /**
     * Display branding configuration page
     */
    public function brandingConfiguration(Request $request)
    {
        try {
            // Get branding-related configurations
            $configurations = SystemConfiguration::where('category', SystemConfiguration::CATEGORY_BRANDING)
                ->orderBy('key')
                ->get();

            // If no branding configurations exist, create default ones
            if ($configurations->isEmpty()) {
                $this->createDefaultBrandingConfigurations();
                $configurations = SystemConfiguration::where('category', SystemConfiguration::CATEGORY_BRANDING)
                    ->orderBy('key')
                    ->get();
            }

            // Convert configurations to the expected branding object format
            $branding = [
                'id' => 1, // Single tenant system
                'primary_color' => SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BRANDING, 'primary_color', '#1f2937'),
                'secondary_color' => SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BRANDING, 'secondary_color', '#6b7280'),
                'accent_color' => SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BRANDING, 'accent_color', '#3b82f6'),
                'success_color' => '#10b981',
                'warning_color' => '#f59e0b',
                'error_color' => '#ef4444',
                'neutral_color' => '#6b7280',
                'primary_font' => 'Inter',
                'heading_font' => 'Inter',
                'font_scale' => 1.0,
                'default_theme' => 'light',
                'allow_theme_switching' => true,
                'custom_css' => SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BRANDING, 'custom_css', ''),
                'primary_logo' => SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BRANDING, 'organization_logo', ''),
                'secondary_logo' => '',
                'favicon' => '',
                'login_background' => '',
            ];

            // Available fonts for the UI
            $availableFonts = [
                'Inter' => 'Inter',
                'Roboto' => 'Roboto',
                'Open Sans' => 'Open Sans',
                'Lato' => 'Lato',
                'Montserrat' => 'Montserrat',
                'Source Sans Pro' => 'Source Sans Pro',
            ];

            // Color palettes for quick selection
            $colorPalettes = [
                'corporate' => [
                    'name' => 'Corporate Blue',
                    'primary' => '#1e40af',
                    'secondary' => '#64748b',
                    'accent' => '#0ea5e9',
                ],
                'forest' => [
                    'name' => 'Forest Green',
                    'primary' => '#059669',
                    'secondary' => '#6b7280',
                    'accent' => '#10b981',
                ],
                'sunset' => [
                    'name' => 'Sunset Orange',
                    'primary' => '#ea580c',
                    'secondary' => '#78716c',
                    'accent' => '#f97316',
                ],
                'royal' => [
                    'name' => 'Royal Purple',
                    'primary' => '#7c3aed',
                    'secondary' => '#6b7280',
                    'accent' => '#a855f7',
                ],
            ];

            // Single tenant info
            $tenant = [
                'id' => 1,
                'name' => SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BRANDING, 'organization_name', config('app.name', 'Fleet Management System')),
                'domain' => request()->getHost(),
            ];

            return Inertia::render('Admin/Config/Branding/Index', [
                'branding' => $branding,
                'assets' => [], // No separate assets table in single-tenant
                'availableFonts' => $availableFonts,
                'colorPalettes' => $colorPalettes,
                'tenant' => $tenant,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load branding configuration: ' . $e->getMessage());
            
            return Inertia::render('Admin/Config/Branding/Index', [
                'branding' => [
                    'id' => 1,
                    'primary_color' => '#1f2937',
                    'secondary_color' => '#6b7280',
                    'accent_color' => '#3b82f6',
                    'success_color' => '#10b981',
                    'warning_color' => '#f59e0b',
                    'error_color' => '#ef4444',
                    'neutral_color' => '#6b7280',
                    'primary_font' => 'Inter',
                    'heading_font' => 'Inter',
                    'font_scale' => 1.0,
                    'default_theme' => 'light',
                    'allow_theme_switching' => true,
                    'custom_css' => '',
                ],
                'assets' => [],
                'availableFonts' => ['Inter' => 'Inter'],
                'colorPalettes' => [],
                'tenant' => [
                    'id' => 1,
                    'name' => config('app.name', 'Fleet Management System'),
                    'domain' => request()->getHost(),
                ],
                'error' => 'Failed to load branding configuration: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update branding configuration
     */
    public function updateBrandingConfiguration(Request $request)
    {
        $request->validate([
            'primary_color' => 'nullable|string|regex:/^#[a-fA-F0-9]{6}$/',
            'secondary_color' => 'nullable|string|regex:/^#[a-fA-F0-9]{6}$/',
            'accent_color' => 'nullable|string|regex:/^#[a-fA-F0-9]{6}$/',
            'success_color' => 'nullable|string|regex:/^#[a-fA-F0-9]{6}$/',
            'warning_color' => 'nullable|string|regex:/^#[a-fA-F0-9]{6}$/',
            'error_color' => 'nullable|string|regex:/^#[a-fA-F0-9]{6}$/',
            'neutral_color' => 'nullable|string|regex:/^#[a-fA-F0-9]{6}$/',
            'primary_font' => 'nullable|string|max:100',
            'heading_font' => 'nullable|string|max:100',
            'font_scale' => 'nullable|numeric|min:0.5|max:2.0',
            'default_theme' => 'nullable|string|in:light,dark',
            'allow_theme_switching' => 'nullable|boolean',
            'custom_css' => 'nullable|string|max:10000',
            'primary_logo' => 'nullable|file|mimes:png,jpg,jpeg,svg|max:5120',
            'secondary_logo' => 'nullable|file|mimes:png,jpg,jpeg,svg|max:5120',
            'favicon' => 'nullable|file|mimes:png,ico|max:1024',
            'login_background' => 'nullable|file|mimes:png,jpg,jpeg|max:10240',
        ]);

        DB::beginTransaction();
        
        try {
            $updatedCount = 0;
            $user = auth()->user();

            // Update color configurations
            $colorFields = [
                'primary_color', 'secondary_color', 'accent_color',
                'success_color', 'warning_color', 'error_color', 'neutral_color'
            ];

            foreach ($colorFields as $field) {
                if ($request->has($field) && $request->$field) {
                    SystemConfiguration::set(
                        SystemConfiguration::CATEGORY_BRANDING,
                        $field,
                        $request->$field,
                        [
                            'description' => ucwords(str_replace('_', ' ', $field)),
                            'group_name' => 'Colors',
                            'updated_by' => $user->id,
                        ]
                    );
                    $updatedCount++;
                }
            }

            // Update font configurations
            $fontFields = ['primary_font', 'heading_font', 'font_scale'];
            foreach ($fontFields as $field) {
                if ($request->has($field) && $request->$field !== null) {
                    SystemConfiguration::set(
                        SystemConfiguration::CATEGORY_BRANDING,
                        $field,
                        $request->$field,
                        [
                            'description' => ucwords(str_replace('_', ' ', $field)),
                            'group_name' => 'Typography',
                            'updated_by' => $user->id,
                        ]
                    );
                    $updatedCount++;
                }
            }

            // Update theme configurations
            if ($request->has('default_theme')) {
                SystemConfiguration::set(
                    SystemConfiguration::CATEGORY_BRANDING,
                    'default_theme',
                    $request->default_theme,
                    [
                        'description' => 'Default theme',
                        'group_name' => 'Theme',
                        'updated_by' => $user->id,
                    ]
                );
                $updatedCount++;
            }

            if ($request->has('allow_theme_switching')) {
                SystemConfiguration::set(
                    SystemConfiguration::CATEGORY_BRANDING,
                    'allow_theme_switching',
                    $request->allow_theme_switching ? '1' : '0',
                    [
                        'description' => 'Allow theme switching',
                        'group_name' => 'Theme',
                        'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                        'updated_by' => $user->id,
                    ]
                );
                $updatedCount++;
            }

            // Update custom CSS
            if ($request->has('custom_css')) {
                SystemConfiguration::set(
                    SystemConfiguration::CATEGORY_BRANDING,
                    'custom_css',
                    $request->custom_css,
                    [
                        'description' => 'Custom CSS styles',
                        'group_name' => 'Advanced',
                        'data_type' => SystemConfiguration::TYPE_STRING,
                        'updated_by' => $user->id,
                    ]
                );
                $updatedCount++;
            }

            // Handle file uploads (simplified for now - would need proper file handling)
            $fileFields = ['primary_logo', 'secondary_logo', 'favicon', 'login_background'];
            foreach ($fileFields as $field) {
                if ($request->hasFile($field)) {
                    // In a real implementation, you'd store the file and save the path
                    // For now, just acknowledge the upload
                    Log::info("File uploaded for {$field}: " . $request->file($field)->getClientOriginalName());
                }
            }

            DB::commit();

            $message = "Branding configuration updated successfully.";
            if ($updatedCount > 0) {
                $message .= " {$updatedCount} setting(s) were updated.";
            }
            
            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update branding configuration: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to update branding configuration: ' . $e->getMessage()]);
        }
    }

    /**
     * Create default branding configurations
     */
    private function createDefaultBrandingConfigurations()
    {
        $defaultConfigs = [
            [
                'category' => SystemConfiguration::CATEGORY_BRANDING,
                'key' => 'organization_name',
                'value' => config('app.name', 'Fleet Management System'),
                'description' => 'Organization name displayed in the application',
                'group_name' => 'Organization',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['required' => true],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BRANDING,
                'key' => 'organization_logo',
                'value' => '',
                'description' => 'Organization logo file path',
                'group_name' => 'Organization',
                'data_type' => SystemConfiguration::TYPE_FILE,
                'metadata' => [],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BRANDING,
                'key' => 'primary_color',
                'value' => '#1f2937',
                'description' => 'Primary brand color (hex format)',
                'group_name' => 'Colors',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['pattern' => '/^#[a-fA-F0-9]{6}$/'],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BRANDING,
                'key' => 'secondary_color',
                'value' => '#6b7280',
                'description' => 'Secondary brand color (hex format)',
                'group_name' => 'Colors',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['pattern' => '/^#[a-fA-F0-9]{6}$/'],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BRANDING,
                'key' => 'accent_color',
                'value' => '#3b82f6',
                'description' => 'Accent brand color (hex format)',
                'group_name' => 'Colors',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => ['pattern' => '/^#[a-fA-F0-9]{6}$/'],
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BRANDING,
                'key' => 'footer_text',
                'value' => 'Powered by Fleet Management System',
                'description' => 'Footer text displayed in the application',
                'group_name' => 'Content',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => [],
            ],
        ];

        foreach ($defaultConfigs as $config) {
            SystemConfiguration::create($config);
        }
    }

    /**
     * Get branding configuration description
     */
    private function getBrandingConfigDescription(string $key): string
    {
        $descriptions = [
            'organization_name' => 'Organization name displayed throughout the application',
            'organization_logo' => 'Organization logo file (PNG, JPG, SVG)',
            'primary_color' => 'Primary brand color used for headers and main elements',
            'secondary_color' => 'Secondary brand color used for supporting elements',
            'accent_color' => 'Accent color used for buttons and highlights',
            'footer_text' => 'Text displayed in the application footer',
        ];

        return $descriptions[$key] ?? 'Branding configuration setting';
    }

    /**
     * Get branding configuration type
     */
    private function getBrandingConfigType(string $key): string
    {
        $types = [
            'organization_logo' => 'file',
            'primary_color' => 'color',
            'secondary_color' => 'color',
            'accent_color' => 'color',
        ];

        return $types[$key] ?? 'string';
    }

    /**
     * Get branding configuration group
     */
    private function getBrandingConfigGroup(string $key): string
    {
        if (str_contains($key, 'color')) {
            return 'Colors';
        }
        
        if (in_array($key, ['organization_name', 'organization_logo'])) {
            return 'Organization';
        }

        return 'Content';
    }

    /**
     * Get branding system status
     */
    private function getBrandingStatus(): array
    {
        try {
            return [
                'organization_name' => SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BRANDING, 'organization_name', config('app.name')),
                'primary_color' => SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BRANDING, 'primary_color', '#1f2937'),
                'secondary_color' => SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BRANDING, 'secondary_color', '#6b7280'),
                'accent_color' => SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BRANDING, 'accent_color', '#3b82f6'),
                'logo_configured' => !empty(SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BRANDING, 'organization_logo')),
            ];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Failed to get branding status'];
        }
    }

    /**
     * Get recent branding configuration changes
     */
    private function getRecentBrandingChanges(): array
    {
        try {
            return SystemConfiguration::where('category', SystemConfiguration::CATEGORY_BRANDING)
                ->whereNotNull('change_history')
                ->latest('updated_at')
                ->limit(5)
                ->get()
                ->map(function ($config) {
                    $lastChange = collect($config->change_history)->last();
                    return [
                        'key' => $config->key,
                        'changed_by' => $lastChange['changed_by_name'] ?? 'Unknown',
                        'changed_at' => $lastChange['changed_at'] ?? $config->updated_at->toISOString(),
                        'reason' => $lastChange['reason'] ?? 'No reason provided',
                    ];
                })
                ->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Display backup configuration page
     */
    public function backupConfiguration(Request $request)
    {
        try {
            // Get backup-related configurations
            $configurations = SystemConfiguration::where('category', SystemConfiguration::CATEGORY_BACKUP)
                ->orderBy('sort_order')
                ->orderBy('key')
                ->get();

            // If no backup configurations exist, create default ones
            if ($configurations->isEmpty()) {
                $this->createDefaultBackupConfigurations();
                $configurations = SystemConfiguration::where('category', SystemConfiguration::CATEGORY_BACKUP)
                    ->orderBy('sort_order')
                    ->orderBy('key')
                    ->get();
            }

            $configurations = $configurations->map(function($config) {
                return [
                    'id' => $config->id,
                    'category' => $config->category,
                    'key' => $config->key,
                    'value' => $config->is_sensitive ? '••••••••' : $config->value,
                    'display_name' => ucwords(str_replace(['_', 'backup'], [' ', 'Backup'], $config->key)),
                    'description' => $this->getBackupConfigDescription($config->key),
                    'type' => $this->getBackupConfigType($config->key),
                    'group' => $this->getBackupConfigGroup($config->key),
                    'is_sensitive' => $config->is_sensitive ?? false,
                    'requires_restart' => $config->requires_restart ?? false,
                ];
            })->groupBy('group');

            return Inertia::render('Admin/Config/Backup/Index', [
                'configurations' => $configurations,
                'backupStatus' => $this->getBackupStatus(),
                'recentBackups' => $this->getRecentBackups(),
                'backupHistory' => $this->getBackupHistory(),
                'storageInfo' => $this->getStorageInfo(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load backup configuration: ' . $e->getMessage());
            
            return Inertia::render('Admin/Config/Backup/Index', [
                'configurations' => collect(['Backup Settings' => []]),
                'backupStatus' => ['status' => 'error', 'message' => 'Failed to load backup status'],
                'recentBackups' => [],
                'backupHistory' => [],
                'storageInfo' => [],
                'error' => 'Failed to load backup configuration: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update backup configuration
     */
    public function updateBackupConfiguration(Request $request)
    {
        $request->validate([
            'configurations' => 'required|array',
            'configurations.*.id' => 'required|integer|exists:system_configurations,id',
            'configurations.*.value' => 'required',
            'reason' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        
        try {
            $updatedCount = 0;

            foreach ($request->configurations as $configData) {
                $configuration = SystemConfiguration::findOrFail($configData['id']);
                
                if ($configuration->is_readonly) {
                    continue;
                }

                // Update the configuration
                $configuration->updateValue(
                    $configData['value'],
                    auth()->user(),
                    $request->reason ?: 'Backup configuration update'
                );

                $updatedCount++;
            }

            DB::commit();

            $message = "{$updatedCount} backup configuration(s) updated successfully.";
            
            // Add warning if backup is disabled
            $backupEnabled = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BACKUP, 'backup_enabled', true);
            if (!$backupEnabled) {
                return back()->with('warning', $message . ' Note: Automatic backups are currently disabled.');
            }
            
            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update backup configuration: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to update backup configuration: ' . $e->getMessage()]);
        }
    }

    /**
     * Test backup configuration
     */
    public function testBackupConfiguration(Request $request)
    {
        $request->validate([
            'test_type' => 'required|in:connection,storage,full_test',
        ]);

        try {
            $results = [];
            
            switch ($request->test_type) {
                case 'connection':
                    $results = $this->testBackupConnection();
                    break;
                case 'storage':
                    $results = $this->testBackupStorage();
                    break;
                case 'full_test':
                    $results = $this->runFullBackupTest();
                    break;
            }

            if ($results['success']) {
                return back()->with('success', $results['message']);
            } else {
                return back()->with('error', $results['message']);
            }
        } catch (\Exception $e) {
            Log::error('Backup test failed: ' . $e->getMessage());
            return back()->with('error', 'Backup test failed: ' . $e->getMessage());
        }
    }

    /**
     * Run manual backup
     */
    public function runBackup(Request $request)
    {
        $request->validate([
            'backup_type' => 'required|in:database,files,full',
        ]);

        try {
            $results = $this->executeBackup($request->backup_type);
            if ($results['success']) {
                return back()->with('success', $results['message']);
            } else {
                return back()->with('error', $results['message']);
            }
        } catch (\Exception $e) {
            Log::error('Manual backup failed: ' . $e->getMessage());
            return back()->with('error', 'Manual backup failed: ' . $e->getMessage());
        }
    }

    /**
     * Create default backup configurations
     */
    private function createDefaultBackupConfigurations()
    {
        $defaultConfigs = [
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_enabled',
                'value' => 'true',
                'description' => 'Enable/disable automatic backups',
                'group_name' => 'General Settings',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'metadata' => [],
                'sort_order' => 1,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_frequency',
                'value' => 'daily',
                'description' => 'Backup frequency (daily, weekly, monthly)',
                'group_name' => 'Schedule Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => [],
                'sort_order' => 2,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_time',
                'value' => '02:00',
                'description' => 'Time to run backups (24-hour format)',
                'group_name' => 'Schedule Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => [],
                'sort_order' => 3,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_retention_days',
                'value' => '30',
                'description' => 'Number of days to keep backups',
                'group_name' => 'Retention Settings',
                'data_type' => SystemConfiguration::TYPE_INTEGER,
                'metadata' => [],
                'sort_order' => 4,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_storage_path',
                'value' => storage_path('app/backups'),
                'description' => 'Local storage path for backups',
                'group_name' => 'Storage Settings',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'metadata' => [],
                'sort_order' => 5,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_compression',
                'value' => 'true',
                'description' => 'Enable backup compression',
                'group_name' => 'Storage Settings',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'metadata' => [],
                'sort_order' => 6,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_include_files',
                'value' => 'true',
                'description' => 'Include application files in backup',
                'group_name' => 'Content Settings',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'metadata' => [],
                'sort_order' => 7,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_BACKUP,
                'key' => 'backup_include_database',
                'value' => 'true',
                'description' => 'Include database in backup',
                'group_name' => 'Content Settings',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'metadata' => [],
                'sort_order' => 8,
            ],
        ];

        foreach ($defaultConfigs as $config) {
            SystemConfiguration::create($config);
        }
    }

    /**
     * Get backup configuration description
     */
    private function getBackupConfigDescription(string $key): string
    {
        $descriptions = [
            'backup_enabled' => 'Enable or disable automatic backup system',
            'backup_frequency' => 'How often backups should run (daily, weekly, monthly)',
            'backup_time' => 'Time of day to run scheduled backups (24-hour format)',
            'backup_retention_days' => 'Number of days to keep backup files before deletion',
            'backup_storage_path' => 'Local directory path where backups are stored',
            'backup_compression' => 'Compress backup files to save storage space',
            'backup_include_files' => 'Include application files and uploads in backup',
            'backup_include_database' => 'Include database dump in backup',
        ];

        return $descriptions[$key] ?? 'Backup configuration setting';
    }

    /**
     * Get backup configuration type
     */
    private function getBackupConfigType(string $key): string
    {
        $types = [
            'backup_enabled' => 'boolean',
            'backup_compression' => 'boolean',
            'backup_include_files' => 'boolean',
            'backup_include_database' => 'boolean',
            'backup_retention_days' => 'number',
        ];

        return $types[$key] ?? 'string';
    }

    /**
     * Get backup configuration group
     */
    private function getBackupConfigGroup(string $key): string
    {
        $groups = [
            'backup_enabled' => 'General Settings',
            'backup_frequency' => 'Schedule Settings',
            'backup_time' => 'Schedule Settings',
            'backup_retention_days' => 'Retention Settings',
            'backup_storage_path' => 'Storage Settings',
            'backup_compression' => 'Storage Settings',
            'backup_include_files' => 'Content Settings',
            'backup_include_database' => 'Content Settings',
        ];

        return $groups[$key] ?? 'General Settings';
    }

    /**
     * Get backup system status
     */
    private function getBackupStatus(): array
    {
        try {
            $enabled = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BACKUP, 'backup_enabled', false);
            $lastBackup = $this->getLastBackupInfo();
            
            return [
                'enabled' => $enabled,
                'last_backup' => $lastBackup,
                'next_backup' => $this->getNextBackupTime(),
                'storage_usage' => $this->getStorageUsage(),
                'status' => $enabled ? 'active' : 'disabled',
            ];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Failed to get backup status'];
        }
    }

    /**
     * Get recent backups from real backup logs
     */
    private function getRecentBackups(): array
    {
        try {
            return BackupLog::getRecentBackups(10);
        } catch (\Exception $e) {
            Log::error('Failed to get recent backups: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get backup history from real backup logs
     */
    private function getBackupHistory(): array
    {
        try {
            return BackupLog::getBackupHistory(30);
        } catch (\Exception $e) {
            Log::error('Failed to get backup history: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get real storage information
     */
    private function getStorageInfo(): array
    {
        try {
            $backupService = new BackupService();
            return $backupService->getStorageInfo();
        } catch (\Exception $e) {
            Log::error('Failed to get storage info: ' . $e->getMessage());
            return [
                'path' => storage_path('app/backups'),
                'total_space' => 'Unknown',
                'used_space' => 'Unknown',
                'available_space' => 'Unknown',
                'usage_percentage' => 0,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Test backup connection
     */
    private function testBackupConnection(): array
    {
        try {
            $backupPath = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BACKUP, 'backup_storage_path', storage_path('app/backups'));
            
            if (!is_dir($backupPath)) {
                mkdir($backupPath, 0755, true);
            }
            
            if (!is_writable($backupPath)) {
                throw new \Exception("Backup directory is not writable: {$backupPath}");
            }

            return [
                'success' => true,
                'message' => 'Backup storage connection successful',
                'timestamp' => now()->toISOString()
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Backup connection failed: ' . $e->getMessage(),
                'timestamp' => now()->toISOString()
            ];
        }
    }

    /**
     * Test backup storage using real BackupService
     */
    private function testBackupStorage(): array
    {
        try {
            $backupService = new BackupService();
            return $backupService->testBackupStorage();
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Backup storage test failed: ' . $e->getMessage(),
                'timestamp' => now()->toISOString()
            ];
        }
    }

    /**
     * Run full backup test using real BackupService
     */
    private function runFullBackupTest(): array
    {
        try {
            $backupService = new BackupService();
            $backup = $backupService->createBackup('database'); // Use database backup for testing
            
            if ($backup->status === 'completed') {
                return [
                    'success' => true,
                    'message' => 'Full backup test completed successfully',
                    'timestamp' => now()->toISOString(),
                    'backup_id' => $backup->id,
                    'size' => $backup->size_formatted
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Backup test failed: ' . ($backup->error_message ?? 'Unknown error'),
                    'timestamp' => now()->toISOString()
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Full backup test failed: ' . $e->getMessage(),
                'timestamp' => now()->toISOString()
            ];
        }
    }

    /**
     * Execute backup using real BackupService
     */
    private function executeBackup(string $type): array
    {
        try {
            $backupService = new BackupService();
            $backup = $backupService->createBackup($type);
            
            if ($backup->status === 'completed') {
                return [
                    'success' => true,
                    'message' => ucfirst($type) . ' backup completed successfully. Size: ' . $backup->size_formatted,
                    'timestamp' => now()->toISOString(),
                    'type' => $type,
                    'backup_id' => $backup->id,
                    'size' => $backup->size_formatted,
                    'duration' => $backup->duration_formatted
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Backup failed: ' . ($backup->error_message ?? 'Unknown error'),
                    'timestamp' => now()->toISOString(),
                    'type' => $type
                ];
            }
        } catch (\Exception $e) {
            Log::error('Backup execution failed: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Backup execution failed: ' . $e->getMessage(),
                'timestamp' => now()->toISOString()
            ];
        }
    }

    /**
     * Get last backup info
     */
    private function getLastBackupInfo(): ?array
    {
        try {
            return BackupLog::getLastBackupInfo();
        } catch (\Exception $e) {
            Log::error('Failed to get last backup info: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get next backup time
     */
    private function getNextBackupTime(): ?string
    {
        try {
            $frequency = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BACKUP, 'backup_frequency', 'daily');
            $time = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_BACKUP, 'backup_time', '02:00');
            
            $next = now()->addDay()->setTimeFromTimeString($time);
            return $next->toISOString();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get real storage usage
     */
    private function getStorageUsage(): array
    {
        try {
            $backupService = new BackupService();
            $storageInfo = $backupService->getStorageInfo();
            
            return [
                'used' => $storageInfo['used_space'],
                'total' => $storageInfo['total_space'],
                'percentage' => $storageInfo['usage_percentage']
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get storage usage: ' . $e->getMessage());
            return ['used' => '0 GB', 'total' => '0 GB', 'percentage' => 0];
        }
    }

    /**
     * Get configuration categories
     */
    private function getConfigurationCategories(): array
    {
        return [
            SystemConfiguration::CATEGORY_APPLICATION => 'Application Settings',
            SystemConfiguration::CATEGORY_EMAIL => 'Email Configuration',
            SystemConfiguration::CATEGORY_BACKUP => 'Backup Configuration',
            SystemConfiguration::CATEGORY_SECURITY => 'Security Configuration',
            SystemConfiguration::CATEGORY_INTEGRATION => 'Integration Settings',
            SystemConfiguration::CATEGORY_COMPLIANCE => 'Compliance Configuration',
            SystemConfiguration::CATEGORY_AUDIT => 'Audit Settings',
            SystemConfiguration::CATEGORY_NOTIFICATION => 'Notification Settings',
            SystemConfiguration::CATEGORY_PERFORMANCE => 'Performance Settings',
        ];
    }

    /**
     * Display maintenance configuration page
     */
    public function maintenanceConfiguration(Request $request)
    {
        try {
            // Get maintenance-related configurations
            $configurations = SystemConfiguration::where('category', SystemConfiguration::CATEGORY_MAINTENANCE)
                ->orderBy('sort_order')
                ->orderBy('key')
                ->get();

            // If no maintenance configurations exist, create default ones
            if ($configurations->isEmpty()) {
                $this->createDefaultMaintenanceConfigurations();
                $configurations = SystemConfiguration::where('category', SystemConfiguration::CATEGORY_MAINTENANCE)
                    ->orderBy('sort_order')
                    ->orderBy('key')
                    ->get();
            }

            $configurations = $configurations->map(function($config) {
                return [
                    'id' => $config->id,
                    'category' => $config->category,
                    'key' => $config->key,
                    'value' => $config->is_sensitive ? '••••••••' : $config->value,
                    'display_name' => ucwords(str_replace(['_', 'maintenance'], [' ', 'Maintenance'], $config->key)),
                    'description' => $this->getMaintenanceConfigDescription($config->key),
                    'type' => $this->getMaintenanceConfigType($config->key),
                    'group' => $this->getMaintenanceConfigGroup($config->key),
                    'is_sensitive' => $config->is_sensitive ?? false,
                    'requires_restart' => $config->requires_restart ?? false,
                ];
            })->groupBy('group');

            return Inertia::render('Admin/Config/Maintenance/Index', [
                'configurations' => $configurations,
                'maintenanceStatus' => $this->getMaintenanceStatus(),
                'scheduledWindows' => $this->getScheduledMaintenanceWindows(),
                'maintenanceHistory' => $this->getMaintenanceHistory(),
                'systemHealth' => $this->getSystemHealthForMaintenance(),
                'activeUsers' => $this->getActiveUsersCount(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load maintenance configuration: ' . $e->getMessage());
            
            return Inertia::render('Admin/Config/Maintenance/Index', [
                'configurations' => collect(['Maintenance Settings' => []]),
                'maintenanceStatus' => ['status' => 'error', 'message' => 'Failed to load maintenance status'],
                'scheduledWindows' => [],
                'maintenanceHistory' => [],
                'systemHealth' => [],
                'activeUsers' => 0,
                'error' => 'Failed to load maintenance configuration: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update maintenance configuration
     */
    public function updateMaintenanceConfiguration(Request $request)
    {
        $request->validate([
            'configurations' => 'required|array',
            'configurations.*.id' => 'required|integer|exists:system_configurations,id',
            'configurations.*.value' => 'required',
            'reason' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        
        try {
            $updatedCount = 0;

            foreach ($request->configurations as $configData) {
                $configuration = SystemConfiguration::findOrFail($configData['id']);
                
                if ($configuration->is_readonly) {
                    continue;
                }

                // Update the configuration
                $configuration->updateValue(
                    $configData['value'],
                    auth()->user(),
                    $request->reason ?: 'Maintenance configuration update'
                );

                $updatedCount++;
            }

            DB::commit();

            $message = "{$updatedCount} maintenance configuration(s) updated successfully.";
            
            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update maintenance configuration: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to update maintenance configuration: ' . $e->getMessage()]);
        }
    }

    /**
     * Toggle maintenance mode
     */
    public function toggleMaintenanceMode(Request $request)
    {
        $request->validate([
            'enabled' => 'required|boolean',
            'message' => 'nullable|string|max:500',
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $maintenanceConfig = SystemConfiguration::where('key', 'maintenance_mode')->first();
            
            if (!$maintenanceConfig) {
                return back()->withErrors(['error' => 'Maintenance mode configuration not found.']);
            }

            $newValue = $request->enabled ? '1' : '0';
            
            // Update maintenance mode
            $maintenanceConfig->updateValue(
                $newValue,
                auth()->user(),
                $request->reason ?: ($request->enabled ? 'Enabled maintenance mode' : 'Disabled maintenance mode')
            );

            // Update maintenance message if provided
            if ($request->message) {
                $messageConfig = SystemConfiguration::where('key', 'maintenance_message')->first();
                if ($messageConfig) {
                    $messageConfig->updateValue(
                        $request->message,
                        auth()->user(),
                        'Updated maintenance message'
                    );
                }
            }

            $status = $request->enabled ? 'enabled' : 'disabled';
            $message = "Maintenance mode {$status} successfully.";
            
            if ($request->enabled) {
                $message .= ' Users will see a maintenance page when accessing the system.';
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Failed to toggle maintenance mode: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to toggle maintenance mode: ' . $e->getMessage()]);
        }
    }

    /**
     * Schedule maintenance window
     */
    public function scheduleMaintenanceWindow(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'start_time' => 'required|date|after:now',
            'end_time' => 'required|date|after:start_time',
            'notify_users' => 'boolean',
            'auto_enable' => 'boolean',
        ]);

        try {
            // Store scheduled maintenance in system configurations
            $scheduledWindows = SystemConfiguration::where('key', 'scheduled_maintenance_windows')->first();
            
            if (!$scheduledWindows) {
                $scheduledWindows = SystemConfiguration::create([
                    'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                    'key' => 'scheduled_maintenance_windows',
                    'value' => json_encode([]),
                    'description' => 'Scheduled maintenance windows',
                    'group_name' => 'Scheduling',
                    'data_type' => SystemConfiguration::TYPE_JSON,
                ]);
            }

            $windows = json_decode($scheduledWindows->value, true) ?: [];
            
            $newWindow = [
                'id' => uniqid(),
                'title' => $request->title,
                'description' => $request->description,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'notify_users' => $request->notify_users ?? false,
                'auto_enable' => $request->auto_enable ?? false,
                'created_by' => auth()->user()->name,
                'created_at' => now()->toISOString(),
                'status' => 'scheduled',
            ];

            $windows[] = $newWindow;

            $scheduledWindows->updateValue(
                json_encode($windows),
                auth()->user(),
                'Scheduled new maintenance window: ' . $request->title
            );

            return back()->with('success', 'Maintenance window scheduled successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to schedule maintenance window: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to schedule maintenance window: ' . $e->getMessage()]);
        }
    }

    /**
     * Create default maintenance configurations
     */
    private function createDefaultMaintenanceConfigurations()
    {
        $defaultConfigs = [
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_mode',
                'value' => '0',
                'description' => 'Enable/disable maintenance mode',
                'group_name' => 'Maintenance Mode',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'sort_order' => 1,
                'requires_restart' => false,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_message',
                'value' => 'System is currently under maintenance. Please try again later.',
                'description' => 'Message displayed during maintenance mode',
                'group_name' => 'Maintenance Mode',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'sort_order' => 2,
                'requires_restart' => false,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_allowed_ips',
                'value' => '',
                'description' => 'IP addresses allowed during maintenance (comma-separated)',
                'group_name' => 'Maintenance Mode',
                'data_type' => SystemConfiguration::TYPE_STRING,
                'sort_order' => 3,
                'requires_restart' => false,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'auto_maintenance_enabled',
                'value' => '0',
                'description' => 'Enable automatic maintenance windows',
                'group_name' => 'Scheduling',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'sort_order' => 10,
                'requires_restart' => false,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_notification_hours',
                'value' => '24',
                'description' => 'Hours before maintenance to notify users',
                'group_name' => 'Notifications',
                'data_type' => SystemConfiguration::TYPE_INTEGER,
                'sort_order' => 20,
                'requires_restart' => false,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_backup_before',
                'value' => '1',
                'description' => 'Create backup before maintenance',
                'group_name' => 'Safety',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'sort_order' => 30,
                'requires_restart' => false,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_health_check',
                'value' => '1',
                'description' => 'Perform health check after maintenance',
                'group_name' => 'Safety',
                'data_type' => SystemConfiguration::TYPE_BOOLEAN,
                'sort_order' => 31,
                'requires_restart' => false,
            ],
            [
                'category' => SystemConfiguration::CATEGORY_MAINTENANCE,
                'key' => 'maintenance_log_retention_days',
                'value' => '90',
                'description' => 'Days to retain maintenance logs',
                'group_name' => 'Logging',
                'data_type' => SystemConfiguration::TYPE_INTEGER,
                'sort_order' => 40,
                'requires_restart' => false,
            ],
        ];

        foreach ($defaultConfigs as $config) {
            SystemConfiguration::create($config);
        }
    }

    /**
     * Get maintenance configuration description
     */
    private function getMaintenanceConfigDescription(string $key): string
    {
        $descriptions = [
            'maintenance_mode' => 'Enable/disable maintenance mode to restrict system access',
            'maintenance_message' => 'Custom message displayed to users during maintenance',
            'maintenance_allowed_ips' => 'IP addresses that can access the system during maintenance (comma-separated)',
            'auto_maintenance_enabled' => 'Enable automatic maintenance windows based on schedule',
            'maintenance_notification_hours' => 'Hours before scheduled maintenance to notify users',
            'maintenance_backup_before' => 'Automatically create system backup before maintenance',
            'maintenance_health_check' => 'Perform system health check after maintenance completion',
            'maintenance_log_retention_days' => 'Number of days to retain maintenance activity logs',
        ];

        return $descriptions[$key] ?? 'Maintenance configuration setting';
    }

    /**
     * Get maintenance configuration type
     */
    private function getMaintenanceConfigType(string $key): string
    {
        $types = [
            'maintenance_mode' => 'boolean',
            'maintenance_message' => 'textarea',
            'maintenance_allowed_ips' => 'textarea',
            'auto_maintenance_enabled' => 'boolean',
            'maintenance_notification_hours' => 'number',
            'maintenance_backup_before' => 'boolean',
            'maintenance_health_check' => 'boolean',
            'maintenance_log_retention_days' => 'number',
        ];

        return $types[$key] ?? 'string';
    }

    /**
     * Get maintenance configuration group
     */
    private function getMaintenanceConfigGroup(string $key): string
    {
        $groups = [
            'maintenance_mode' => 'Maintenance Mode',
            'maintenance_message' => 'Maintenance Mode',
            'maintenance_allowed_ips' => 'Maintenance Mode',
            'auto_maintenance_enabled' => 'Scheduling',
            'maintenance_notification_hours' => 'Notifications',
            'maintenance_backup_before' => 'Safety',
            'maintenance_health_check' => 'Safety',
            'maintenance_log_retention_days' => 'Logging',
        ];

        return $groups[$key] ?? 'General';
    }

    /**
     * Get maintenance system status
     */
    private function getMaintenanceStatus(): array
    {
        try {
            $maintenanceMode = SystemConfiguration::where('key', 'maintenance_mode')->first();
            $isEnabled = $maintenanceMode ? ($maintenanceMode->value === '1' || $maintenanceMode->value === 'true') : false;
            
            $message = '';
            if ($isEnabled) {
                $messageConfig = SystemConfiguration::where('key', 'maintenance_message')->first();
                $message = $messageConfig ? $messageConfig->value : 'System is under maintenance';
            }

            return [
                'enabled' => $isEnabled,
                'message' => $message,
                'last_enabled' => $maintenanceMode?->updated_at?->format('Y-m-d H:i:s'),
                'enabled_by' => $maintenanceMode ? $this->getLastChangeUser($maintenanceMode) : null,
                'uptime' => $this->getSystemUptime(),
                'active_sessions' => $this->getActiveUsersCount(),
            ];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Failed to get maintenance status'];
        }
    }

    /**
     * Get scheduled maintenance windows
     */
    private function getScheduledMaintenanceWindows(): array
    {
        try {
            $scheduledWindows = SystemConfiguration::where('key', 'scheduled_maintenance_windows')->first();
            
            if (!$scheduledWindows) {
                return [];
            }

            $windows = json_decode($scheduledWindows->value, true) ?: [];
            
            // Filter future windows and sort by start time
            return collect($windows)
                ->filter(function ($window) {
                    return $window['start_time'] > now()->toISOString();
                })
                ->sortBy('start_time')
                ->values()
                ->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get maintenance history
     */
    private function getMaintenanceHistory(): array
    {
        try {
            $maintenanceConfig = SystemConfiguration::where('key', 'maintenance_mode')->first();
            
            if (!$maintenanceConfig || !$maintenanceConfig->change_history) {
                return [];
            }

            return collect($maintenanceConfig->change_history)
                ->map(function ($change) {
                    return [
                        'action' => $change['new_value'] === '1' ? 'enabled' : 'disabled',
                        'changed_by' => $change['changed_by_name'] ?? 'Unknown',
                        'changed_at' => $change['changed_at'],
                        'reason' => $change['reason'] ?? 'No reason provided',
                        'duration' => $this->calculateMaintenanceDuration($change),
                    ];
                })
                ->take(10)
                ->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get system health for maintenance
     */
    private function getSystemHealthForMaintenance(): array
    {
        try {
            return [
                'cpu_usage' => $this->getRealCpuUsage() . '%',
                'memory_usage' => $this->getRealMemoryUsage() . '%',
                'disk_usage' => $this->getRealDiskUsage() . '%',
                'database_status' => $this->getDatabaseStatus(),
                'cache_status' => $this->getCacheStatus(),
                'queue_status' => 'healthy', // Could be enhanced with real queue monitoring
                'last_backup' => $this->getLastBackupTime(),
            ];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get active users count
     */
    private function getActiveUsersCount(): int
    {
        try {
            // Count active sessions in the last 15 minutes
            return DB::table('sessions')
                ->where('last_activity', '>', now()->subMinutes(15)->timestamp)
                ->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get system uptime
     */
    private function getSystemUptime(): string
    {
        try {
            // Try to get real system uptime first
            if (PHP_OS_FAMILY === 'Linux' || PHP_OS_FAMILY === 'Darwin') {
                $uptime = shell_exec('uptime -p 2>/dev/null');
                if ($uptime) {
                    return trim(str_replace('up ', '', $uptime));
                }
            }
            
            // Fallback: track application start time
            $startTime = cache()->remember('app_start_time', 86400, function () {
                return now();
            });
            
            $uptime = now()->diff(Carbon::parse($startTime));
            
            if ($uptime->days > 0) {
                return $uptime->days . ' days, ' . $uptime->h . ' hours';
            } elseif ($uptime->h > 0) {
                return $uptime->h . ' hours, ' . $uptime->i . ' minutes';
            } else {
                return $uptime->i . ' minutes';
            }
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }

    /**
     * Get last change user from configuration
     */
    private function getLastChangeUser($config): ?string
    {
        if (!$config->change_history) {
            return null;
        }

        $lastChange = collect($config->change_history)->last();
        return $lastChange['changed_by_name'] ?? null;
    }

    /**
     * Calculate maintenance duration
     */
    private function calculateMaintenanceDuration($change): ?string
    {
        // Get real maintenance duration from system events
        $maintenanceEvents = \App\Models\SystemEvent::where('category', 'maintenance')
            ->where('resolved', true)
            ->whereNotNull('resolved_at')
            ->orderBy('created_at', 'desc')
            ->first();
            
        if ($maintenanceEvents) {
            $duration = $maintenanceEvents->created_at->diffInMinutes($maintenanceEvents->resolved_at);
            return $duration . ' minutes';
        }
        
        return 'No recent maintenance';
    }

    /**
     * Get real CPU usage percentage
     */
    private function getRealCpuUsage(): int
    {
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            return min(round($load[0] * 100 / 4), 100); // Assuming 4 cores
        }
        return 0;
    }

    /**
     * Get real memory usage percentage
     */
    private function getRealMemoryUsage(): int
    {
        $memoryLimit = ini_get('memory_limit');
        if ($memoryLimit == -1) {
            return 0; // No limit
        }
        
        $memoryLimitBytes = $this->convertToBytes($memoryLimit);
        $memoryUsage = memory_get_usage(true);
        
        return round(($memoryUsage / $memoryLimitBytes) * 100);
    }

    /**
     * Get real disk usage percentage
     */
    private function getRealDiskUsage(): int
    {
        try {
            $bytes = disk_free_space('/');
            $total = disk_total_space('/');
            
            if ($bytes === false || $total === false) {
                return 0;
            }
            
            $used = $total - $bytes;
            return round(($used / $total) * 100);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get database connection status
     */
    private function getDatabaseStatus(): string
    {
        try {
            DB::connection()->getPdo();
            return 'healthy';
        } catch (\Exception $e) {
            return 'error';
        }
    }

    /**
     * Get cache status
     */
    private function getCacheStatus(): string
    {
        try {
            Cache::put('health_check', 'ok', 60);
            $result = Cache::get('health_check');
            return $result === 'ok' ? 'healthy' : 'error';
        } catch (\Exception $e) {
            return 'error';
        }
    }

    /**
     * Get last backup time from system events
     */
    private function getLastBackupTime(): string
    {
        $lastBackup = \App\Models\SystemEvent::where('event_type', 'backup_completed')
            ->orderBy('created_at', 'desc')
            ->first();
            
        return $lastBackup ? $lastBackup->created_at->format('Y-m-d H:i:s') : 'No recent backup';
    }

    /**
     * Convert memory limit string to bytes
     */
    private function convertToBytes($value): int
    {
        $unit = strtolower(substr($value, -1));
        $value = (int) $value;
        
        switch ($unit) {
            case 'g':
                $value *= 1024;
            case 'm':
                $value *= 1024;
            case 'k':
                $value *= 1024;
        }
        
        return $value;
    }


}
