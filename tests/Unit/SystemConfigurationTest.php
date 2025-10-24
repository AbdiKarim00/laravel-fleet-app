<?php

namespace Tests\Unit;

use App\Models\SystemConfiguration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_system_configuration()
    {
        $user = User::factory()->create();
        
        $config = SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'test_setting',
            'value' => 'test_value',
            'type' => SystemConfiguration::TYPE_STRING,
            'description' => 'Test configuration',
            'updated_by' => $user->id,
        ]);

        $this->assertDatabaseHas('system_configurations', [
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'test_setting',
            'updated_by' => $user->id,
        ]);
    }

    public function test_can_get_configuration_value()
    {
        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'test_setting',
            'value' => 'test_value',
            'type' => SystemConfiguration::TYPE_STRING,
        ]);

        $value = SystemConfiguration::get(SystemConfiguration::CATEGORY_GENERAL, 'test_setting');
        
        $this->assertEquals('test_value', $value);
    }

    public function test_can_set_configuration_value()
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
        ]);
    }

    public function test_sensitive_values_are_encrypted()
    {
        $config = SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_SECURITY,
            'key' => 'api_key',
            'value' => 'secret_key_123',
            'type' => SystemConfiguration::TYPE_STRING,
            'is_sensitive' => true,
        ]);

        // The raw database value should be encrypted (different from input)
        $rawValue = $config->getOriginal('value');
        $this->assertNotEquals('secret_key_123', json_decode($rawValue));
        
        // But the accessor should return the decrypted value
        $this->assertEquals('secret_key_123', $config->value);
    }

    public function test_can_get_configurations_by_category()
    {
        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'setting1',
            'value' => 'value1',
        ]);

        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'setting2',
            'value' => 'value2',
        ]);

        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_SECURITY,
            'key' => 'setting3',
            'value' => 'value3',
        ]);

        $generalConfigs = SystemConfiguration::getByCategory(SystemConfiguration::CATEGORY_GENERAL);
        
        $this->assertCount(2, $generalConfigs);
        $this->assertTrue($generalConfigs->pluck('key')->contains('setting1'));
        $this->assertTrue($generalConfigs->pluck('key')->contains('setting2'));
    }

    public function test_can_backup_and_restore_configurations()
    {
        // Create some test configurations
        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'setting1',
            'value' => 'value1',
            'type' => SystemConfiguration::TYPE_STRING,
        ]);

        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_SECURITY,
            'key' => 'setting2',
            'value' => 'value2',
            'type' => SystemConfiguration::TYPE_STRING,
        ]);

        // Create backup
        $backup = SystemConfiguration::backup();
        
        $this->assertCount(2, $backup);
        $this->assertEquals('setting1', $backup[0]['key']);
        $this->assertEquals('setting2', $backup[1]['key']);

        // Clear configurations
        SystemConfiguration::truncate();
        $this->assertEquals(0, SystemConfiguration::count());

        // Restore from backup
        SystemConfiguration::restore($backup);
        
        $this->assertEquals(2, SystemConfiguration::count());
        $this->assertEquals('value1', SystemConfiguration::get(SystemConfiguration::CATEGORY_GENERAL, 'setting1'));
        $this->assertEquals('value2', SystemConfiguration::get(SystemConfiguration::CATEGORY_SECURITY, 'setting2'));
    }

    public function test_display_value_masks_sensitive_data()
    {
        $config = SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_SECURITY,
            'key' => 'api_key',
            'value' => 'secret_key_123',
            'is_sensitive' => true,
        ]);

        $this->assertEquals('***HIDDEN***', $config->getDisplayValue());
    }

    public function test_display_value_shows_non_sensitive_data()
    {
        $config = SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'app_name',
            'value' => 'Fleet Management',
            'is_sensitive' => false,
        ]);

        $this->assertEquals('Fleet Management', $config->getDisplayValue());
    }

    public function test_scopes_work_correctly()
    {
        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'setting1',
            'value' => 'value1',
            'is_sensitive' => false,
        ]);

        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_SECURITY,
            'key' => 'setting2',
            'value' => 'value2',
            'is_sensitive' => true,
        ]);

        SystemConfiguration::create([
            'category' => SystemConfiguration::CATEGORY_GENERAL,
            'key' => 'setting3',
            'value' => 'value3',
            'requires_restart' => true,
        ]);

        // Test category scope
        $generalConfigs = SystemConfiguration::byCategory(SystemConfiguration::CATEGORY_GENERAL)->get();
        $this->assertCount(2, $generalConfigs);

        // Test sensitive scope
        $sensitiveConfigs = SystemConfiguration::sensitive()->get();
        $this->assertCount(1, $sensitiveConfigs);

        // Test non-sensitive scope
        $nonSensitiveConfigs = SystemConfiguration::nonSensitive()->get();
        $this->assertCount(2, $nonSensitiveConfigs);

        // Test requires restart scope
        $restartConfigs = SystemConfiguration::requiresRestart()->get();
        $this->assertCount(1, $restartConfigs);
    }
}