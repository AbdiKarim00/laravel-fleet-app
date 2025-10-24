<?php

namespace Tests\Unit;

use App\Models\SystemConfiguration;
use App\Models\User;
use App\Services\SystemConfigurationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SystemConfigurationServiceTest extends TestCase
{
    use RefreshDatabase;

    private SystemConfigurationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SystemConfigurationService();
        
        // Create a test user for authentication
        $user = User::factory()->create();
        $this->actingAs($user);
    }

    public function test_can_get_all_configurations()
    {
        // Create test configurations
        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
        ]);

        SystemConfiguration::factory()->create([
            'category' => 'security',
            'key' => 'session_timeout',
            'value' => 120,
        ]);

        $configurations = $this->service->getAllConfigurations();

        $this->assertCount(2, $configurations);
        $this->assertTrue($configurations->has('general'));
        $this->assertTrue($configurations->has('security'));
    }

    public function test_can_get_configurations_by_category()
    {
        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
        ]);

        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_timezone',
            'value' => 'UTC',
        ]);

        SystemConfiguration::factory()->create([
            'category' => 'security',
            'key' => 'session_timeout',
            'value' => 120,
        ]);

        $generalConfigs = $this->service->getConfigurationsByCategory('general');

        $this->assertCount(2, $generalConfigs);
        $this->assertEquals('general', $generalConfigs->first()->category);
    }

    public function test_can_get_single_configuration()
    {
        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
        ]);

        $value = $this->service->getConfiguration('general', 'app_name');

        $this->assertEquals('Test App', $value);
    }

    public function test_returns_default_for_missing_configuration()
    {
        $value = $this->service->getConfiguration('general', 'missing_key', 'default_value');

        $this->assertEquals('default_value', $value);
    }

    public function test_can_set_configuration()
    {
        $config = $this->service->setConfiguration(
            'general',
            'app_name',
            'New App Name'
        );

        $this->assertEquals('New App Name', $config->value);
        $this->assertDatabaseHas('system_configurations', [
            'category' => 'general',
            'key' => 'app_name',
        ]);
    }

    public function test_setting_configuration_creates_audit_log()
    {
        $this->service->setConfiguration(
            'general',
            'app_name',
            'New App Name'
        );

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update',
            'resource' => 'system_configuration',
        ]);
    }

    public function test_setting_sensitive_configuration_creates_security_event()
    {
        $this->service->setConfiguration(
            'security',
            'api_key',
            'secret_key_123',
            ['is_sensitive' => true]
        );

        $this->assertDatabaseHas('security_events', [
            'event_type' => 'configuration_change',
        ]);
    }

    public function test_can_update_multiple_configurations()
    {
        $configurations = [
            [
                'category' => 'general',
                'key' => 'app_name',
                'value' => 'Test App',
            ],
            [
                'category' => 'security',
                'key' => 'session_timeout',
                'value' => 120,
            ],
        ];

        $results = $this->service->updateConfigurations($configurations);

        $this->assertCount(2, $results);
        $this->assertDatabaseHas('system_configurations', [
            'category' => 'general',
            'key' => 'app_name',
        ]);
        $this->assertDatabaseHas('system_configurations', [
            'category' => 'security',
            'key' => 'session_timeout',
        ]);
    }

    public function test_can_delete_configuration()
    {
        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
        ]);

        $result = $this->service->deleteConfiguration('general', 'app_name');

        $this->assertTrue($result);
        $this->assertDatabaseMissing('system_configurations', [
            'category' => 'general',
            'key' => 'app_name',
        ]);
    }

    public function test_delete_nonexistent_configuration_returns_false()
    {
        $result = $this->service->deleteConfiguration('general', 'nonexistent');

        $this->assertFalse($result);
    }

    public function test_can_backup_configurations()
    {
        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
        ]);

        SystemConfiguration::factory()->create([
            'category' => 'security',
            'key' => 'session_timeout',
            'value' => 120,
        ]);

        $backup = $this->service->backupConfigurations();

        $this->assertCount(2, $backup);
        $this->assertArrayHasKey('category', $backup[0]);
        $this->assertArrayHasKey('key', $backup[0]);
        $this->assertArrayHasKey('value', $backup[0]);
    }

    public function test_can_restore_configurations()
    {
        $backup = [
            [
                'category' => 'general',
                'key' => 'app_name',
                'value' => 'Restored App',
                'type' => 'string',
                'description' => 'Application name',
                'is_sensitive' => false,
                'requires_restart' => false,
            ],
        ];

        $this->service->restoreConfigurations($backup);

        $this->assertDatabaseHas('system_configurations', [
            'category' => 'general',
            'key' => 'app_name',
        ]);

        $value = $this->service->getConfiguration('general', 'app_name');
        $this->assertEquals('Restored App', $value);
    }

    public function test_validates_invalid_category()
    {
        $this->expectException(ValidationException::class);

        $this->service->setConfiguration(
            'invalid_category',
            'test_key',
            'test_value'
        );
    }

    public function test_validates_security_configuration()
    {
        $this->expectException(ValidationException::class);

        $this->service->setConfiguration(
            'security',
            'session_timeout',
            -1 // Invalid negative value
        );
    }

    public function test_validates_email_configuration()
    {
        $this->expectException(ValidationException::class);

        $this->service->setConfiguration(
            'notifications',
            'notification_from_email',
            'invalid-email' // Invalid email format
        );
    }

    public function test_validates_url_configuration()
    {
        $this->expectException(ValidationException::class);

        $this->service->setConfiguration(
            'integrations',
            'hr_system_url',
            'not-a-url' // Invalid URL format
        );
    }

    public function test_validates_color_configuration()
    {
        $this->expectException(ValidationException::class);

        $this->service->setConfiguration(
            'branding',
            'primary_color',
            'not-a-color' // Invalid hex color format
        );
    }

    public function test_can_test_configuration()
    {
        SystemConfiguration::factory()->create([
            'category' => 'integrations',
            'key' => 'hr_system_url',
            'value' => 'https://api.example.com',
        ]);

        $result = $this->service->testConfiguration('integrations', 'hr_system_url');

        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('message', $result);
    }

    public function test_can_get_configurations_requiring_restart()
    {
        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_timezone',
            'value' => 'UTC',
            'requires_restart' => true,
        ]);

        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
            'requires_restart' => false,
        ]);

        $configs = $this->service->getConfigurationsRequiringRestart();

        $this->assertCount(1, $configs);
        $this->assertEquals('app_timezone', $configs->first()->key);
    }

    public function test_caching_works_correctly()
    {
        // Clear any existing cache
        Cache::flush();

        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
        ]);

        // First call should hit the database
        $value1 = $this->service->getConfiguration('general', 'app_name');

        // Second call should hit the cache
        $value2 = $this->service->getConfiguration('general', 'app_name');

        $this->assertEquals($value1, $value2);
        $this->assertEquals('Test App', $value1);
    }

    public function test_cache_is_cleared_when_configuration_is_updated()
    {
        Cache::flush();

        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Original Name',
        ]);

        // Cache the value
        $originalValue = $this->service->getConfiguration('general', 'app_name');
        $this->assertEquals('Original Name', $originalValue);

        // Update the configuration
        $this->service->setConfiguration('general', 'app_name', 'Updated Name');

        // Should get the updated value (cache should be cleared)
        $updatedValue = $this->service->getConfiguration('general', 'app_name');
        $this->assertEquals('Updated Name', $updatedValue);
    }
}