<?php

namespace Tests\Unit;

use App\Models\SystemConfiguration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SystemConfigurationGlobalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Clear cache before each test
        Cache::flush();
    }

    public function test_can_create_global_configuration_without_tenant()
    {
        $config = SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'test_setting',
            'value' => 'test_value',
            'data_type' => SystemConfiguration::TYPE_STRING,
            'description' => 'Test configuration',
        ]);

        $this->assertDatabaseHas('system_configurations', [
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'test_setting',
            'value' => 'test_value',
        ]);

        // Verify no tenant_id column exists
        $this->assertDatabaseMissing('system_configurations', [
            'tenant_id' => 1,
        ]);
    }

    public function test_can_retrieve_global_configuration_value()
    {
        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'app_name',
            'value' => 'Fleet Management System',
            'data_type' => SystemConfiguration::TYPE_STRING,
        ]);

        $value = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_GENERAL, 'app_name');
        
        $this->assertEquals('Fleet Management System', $value);
    }

    public function test_can_set_global_configuration_value()
    {
        $config = SystemConfiguration::set(
            SystemConfiguration::CATEGORY_GENERAL,
            'new_setting',
            'new_value'
        );

        $this->assertEquals('new_value', $config->value);
        $this->assertDatabaseHas('system_configurations', [
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'new_setting',
            'value' => 'new_value',
        ]);
    }

    public function test_configurations_work_globally_without_tenant_scoping()
    {
        // Create configurations in different categories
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

        // Retrieve all configurations - should work globally
        $allConfigs = SystemConfiguration::all();
        $this->assertCount(2, $allConfigs);

        // Retrieve by category - should work globally
        $generalConfigs = SystemConfiguration::byCategory(SystemConfiguration::CATEGORY_GENERAL)->get();
        $this->assertCount(1, $generalConfigs);
        $this->assertEquals('setting1', $generalConfigs->first()->key);

        $securityConfigs = SystemConfiguration::byCategory(SystemConfiguration::CATEGORY_SECURITY)->get();
        $this->assertCount(1, $securityConfigs);
        $this->assertEquals('setting2', $securityConfigs->first()->key);
    }

    public function test_configuration_caching_works_globally()
    {
        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'cached_setting',
            'value' => 'cached_value',
        ]);

        // First call should cache the value
        $value1 = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_GENERAL, 'cached_setting');
        $this->assertEquals('cached_value', $value1);

        // Update the database directly (bypassing cache clearing)
        \DB::table('system_configurations')
            ->where('category', SystemConfiguration::CATEGORY_GENERAL)
            ->where('key', 'cached_setting')
            ->update(['value' => 'updated_value']);

        // Should still return cached value
        $value2 = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_GENERAL, 'cached_setting');
        $this->assertEquals('cached_value', $value2);

        // Clear cache and try again
        Cache::flush();
        $value3 = SystemConfiguration::getValue(SystemConfiguration::CATEGORY_GENERAL, 'cached_setting');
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

        // The display value should be masked
        $this->assertEquals('***HIDDEN***', $config->getDisplayValue());

        // But the actual value should be retrievable
        $this->assertEquals('secret_key_123', $config->typed_value);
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

        // Test sensitive scope
        $sensitiveConfigs = SystemConfiguration::sensitive()->get();
        $this->assertCount(1, $sensitiveConfigs);
        $this->assertEquals('secret_setting', $sensitiveConfigs->first()->key);

        // Test non-sensitive scope
        $nonSensitiveConfigs = SystemConfiguration::nonSensitive()->get();
        $this->assertCount(2, $nonSensitiveConfigs);

        // Test requires restart scope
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

        // Create backup
        $backup = SystemConfiguration::backup();
        $this->assertCount(2, $backup);

        // Clear configurations
        SystemConfiguration::truncate();
        $this->assertEquals(0, SystemConfiguration::count());

        // Restore from backup
        SystemConfiguration::restore($backup);
        
        $this->assertEquals(2, SystemConfiguration::count());
        $this->assertEquals('value1', SystemConfiguration::getValue(SystemConfiguration::CATEGORY_GENERAL, 'setting1'));
        $this->assertEquals('value2', SystemConfiguration::getValue(SystemConfiguration::CATEGORY_SECURITY, 'setting2'));
    }
}