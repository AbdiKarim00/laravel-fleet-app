<?php

namespace Tests\Feature;

use App\Models\SystemConfiguration;
use App\Models\User;
use App\Services\SystemConfigurationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SystemConfigurationGlobalIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected SystemConfigurationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Only run essential migrations for this test
        $this->artisan('migrate:fresh', ['--path' => 'database/migrations/2014_10_12_000000_create_users_table.php']);
        $this->artisan('migrate', ['--path' => 'database/migrations/2014_10_12_000002_create_system_configurations_table.php']);
        $this->artisan('migrate', ['--path' => 'database/migrations/2025_08_02_112536_add_missing_columns_to_system_configurations_table.php']);
        
        $this->service = new SystemConfigurationService();
        Cache::flush();
    }

    public function test_system_configurations_work_globally_without_tenant_filtering()
    {
        // Verify no tenant_id column exists
        $this->assertFalse(Schema::hasColumn('system_configurations', 'tenant_id'));

        // Test creating configurations globally
        $config1 = SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'app_name',
            'value' => 'Fleet Management System',
            'data_type' => SystemConfiguration::TYPE_STRING,
            'description' => 'Application name',
        ]);

        $config2 = SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_SECURITY,
            'key' => 'session_timeout',
            'value' => '30',
            'data_type' => SystemConfiguration::TYPE_INTEGER,
            'description' => 'Session timeout in minutes',
        ]);

        // Verify configurations are created globally
        $this->assertDatabaseHas('system_configurations', [
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'app_name',
            'value' => 'Fleet Management System',
        ]);

        $this->assertDatabaseHas('system_configurations', [
            'category' => SystemConfiguration::CATEGORY_SECURITY,
            'key' => 'session_timeout',
            'value' => '30',
        ]);

        // Test retrieving configurations globally
        $appName = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_GENERAL, 'app_name');
        $this->assertEquals('Fleet Management System', $appName);

        $sessionTimeout = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_SECURITY, 'session_timeout');
        $this->assertEquals('30', $sessionTimeout);

        // Test category-based retrieval
        $generalConfigs = SystemConfiguration::byCategory(SystemConfiguration::CATEGORY_GENERAL)->get();
        $this->assertCount(1, $generalConfigs);
        $this->assertEquals('app_name', $generalConfigs->first()->key);

        $securityConfigs = SystemConfiguration::byCategory(SystemConfiguration::CATEGORY_SECURITY)->get();
        $this->assertCount(1, $securityConfigs);
        $this->assertEquals('session_timeout', $securityConfigs->first()->key);
    }

    public function test_configuration_service_works_globally()
    {
        // Test setting configuration through service
        $config = $this->service->setConfiguration(
            SystemConfiguration::CATEGORY_GENERAL,
            'test_setting',
            'test_value',
            [
                'description' => 'Test configuration',
                'type' => SystemConfiguration::TYPE_STRING,
            ]
        );

        $this->assertInstanceOf(SystemConfiguration::class, $config);
        $this->assertEquals('test_value', $config->value);

        // Test retrieving configuration through service
        $value = $this->service->getConfiguration(
            SystemConfiguration::CATEGORY_GENERAL,
            'test_setting'
        );
        $this->assertEquals('test_value', $value);

        // Test getting configurations by category through service
        $configs = $this->service->getConfigurationsByCategory(SystemConfiguration::CATEGORY_GENERAL);
        $this->assertCount(1, $configs);
        $this->assertEquals('test_setting', $configs->first()->key);
    }

    public function test_configuration_caching_works_globally()
    {
        // Create a configuration
        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'cached_setting',
            'value' => 'cached_value',
            'data_type' => SystemConfiguration::TYPE_STRING,
        ]);

        // First call should cache the value
        $value1 = $this->service->getConfiguration(
            SystemConfiguration::CATEGORY_GENERAL,
            'cached_setting'
        );
        $this->assertEquals('cached_value', $value1);

        // Update database directly (bypassing cache clearing)
        \DB::table('system_configurations')
            ->where('category', SystemConfiguration::CATEGORY_GENERAL)
            ->where('key', 'cached_setting')
            ->update(['value' => 'updated_value']);

        // Should still return cached value
        $value2 = $this->service->getConfiguration(
            SystemConfiguration::CATEGORY_GENERAL,
            'cached_setting'
        );
        $this->assertEquals('cached_value', $value2);

        // Clear cache and try again
        Cache::flush();
        $value3 = $this->service->getConfiguration(
            SystemConfiguration::CATEGORY_GENERAL,
            'cached_setting'
        );
        $this->assertEquals('updated_value', $value3);
    }

    public function test_sensitive_configurations_work_globally()
    {
        $config = SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_SECURITY,
            'key' => 'api_key',
            'value' => 'secret_key_123',
            'data_type' => SystemConfiguration::TYPE_ENCRYPTED,
            'is_sensitive' => true,
        ]);

        // Display value should be masked
        $this->assertEquals('***HIDDEN***', $config->getDisplayValue());

        // But actual value should be retrievable
        $this->assertEquals('secret_key_123', $config->typed_value);

        // Service should handle sensitive configurations properly
        $value = $this->service->getConfiguration(
            SystemConfiguration::CATEGORY_SECURITY,
            'api_key'
        );
        $this->assertEquals('secret_key_123', $value);
    }

    public function test_configuration_scopes_work_globally()
    {
        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'normal_setting',
            'value' => 'normal_value',
            'is_sensitive' => false,
        ]);

        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_SECURITY,
            'key' => 'secret_setting',
            'value' => 'secret_value',
            'is_sensitive' => true,
        ]);

        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'restart_setting',
            'value' => 'restart_value',
            'requires_restart' => true,
        ]);

        // Test scopes work globally
        $sensitiveConfigs = SystemConfiguration::sensitive()->get();
        $this->assertCount(1, $sensitiveConfigs);
        $this->assertEquals('secret_setting', $sensitiveConfigs->first()->key);

        $nonSensitiveConfigs = SystemConfiguration::nonSensitive()->get();
        $this->assertCount(2, $nonSensitiveConfigs);

        $restartConfigs = SystemConfiguration::requiresRestart()->get();
        $this->assertCount(1, $restartConfigs);
        $this->assertEquals('restart_setting', $restartConfigs->first()->key);
    }

    public function test_backup_and_restore_work_globally()
    {
        // Create test configurations
        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'setting1',
            'value' => 'value1',
        ]);

        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_SECURITY,
            'key' => 'setting2',
            'value' => 'value2',
        ]);

        // Create backup through service
        $backup = $this->service->backupConfigurations();
        $this->assertCount(2, $backup);

        // Clear configurations
        SystemConfiguration::truncate();
        $this->assertEquals(0, SystemConfiguration::count());

        // Restore from backup through service
        $this->service->restoreConfigurations($backup);
        
        $this->assertEquals(2, SystemConfiguration::count());
        $this->assertEquals('value1', SystemConfiguration::getValue(SystemConfiguration::CATEGORY_GENERAL, 'setting1'));
        $this->assertEquals('value2', SystemConfiguration::getValue(SystemConfiguration::CATEGORY_SECURITY, 'setting2'));
    }

    public function test_no_tenant_references_in_queries()
    {
        // Enable query logging
        \DB::enableQueryLog();

        // Perform various configuration operations
        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'test_setting',
            'value' => 'test_value',
        ]);

        SystemConfiguration::getValue(SystemConfiguration::CATEGORY_GENERAL, 'test_setting');
        SystemConfiguration::byCategory(SystemConfiguration::CATEGORY_GENERAL)->get();
        SystemConfiguration::sensitive()->get();

        // Get all executed queries
        $queries = \DB::getQueryLog();

        // Verify no queries contain tenant references
        foreach ($queries as $query) {
            $this->assertStringNotContainsString('tenant_id', $query['query']);
            $this->assertStringNotContainsString('tenant', $query['query']);
        }

        \DB::disableQueryLog();
    }
}