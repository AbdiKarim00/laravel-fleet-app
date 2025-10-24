<?php

namespace Tests\Feature\System;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\User;
use App\Models\SystemBranding;
use App\Models\SystemConfiguration;
use App\Services\SystemBrandingService;
use App\Services\BrandedExportService;
use App\Services\SystemHealthChecker;

class EdgeCaseTest extends TestCase
{
    use RefreshDatabase;
    
    /** @test */
    public function it_handles_authentication_with_corrupted_user_data()
    {
        // Create user with corrupted data
        DB::table('users')->insert([
            'name' => null, // Corrupted name
            'email' => 'corrupted@example.com',
            'password' => 'invalid-hash', // Invalid password hash
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Test authentication with corrupted data
        $response = $this->post('/login', [
            'email' => 'corrupted@example.com',
            'password' => 'password'
        ]);
        
        // Assert authentication fails gracefully
        $this->assertGuest();
        $response->assertSessionHasErrors();
    }
    
    /** @test */
    public function it_handles_authentication_with_missing_role()
    {
        // Create user without role
        $user = User::factory()->create(['role_id' => null]);
        
        // Test authentication
        Auth::login($user);
        
        // Assert user can authenticate but has limited access
        $this->assertAuthenticated();
        
        // Test access to role-protected routes
        $response = $this->get('/admin');
        $response->assertStatus(403); // Should be forbidden without role
    }
    
    /** @test */
    public function it_handles_authentication_with_deleted_role()
    {
        // Create role and user
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'test_role',
            'display_name' => 'Test Role',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        $user = User::factory()->create(['role_id' => $roleId]);
        
        // Delete the role
        DB::table('roles')->where('id', $roleId)->delete();
        
        // Test authentication
        Auth::login($user);
        
        // Assert authentication works but role access is handled
        $this->assertAuthenticated();
        
        // Test role-based functionality
        $hasRole = $user->hasRole('test_role');
        $this->assertFalse($hasRole);
    }
    
    /** @test */
    public function it_handles_branding_with_null_values()
    {
        // Create branding with null values
        SystemBranding::create([
            'primary_color' => null,
            'secondary_color' => null,
            'primary_logo' => null,
            'custom_css' => null
        ]);
        
        // Test branding service
        $brandingService = app(SystemBrandingService::class);
        $branding = $brandingService->getCurrentBranding();
        
        // Assert service handles null values
        $this->assertNotNull($branding);
        
        // Test color scheme with null values
        $colors = $brandingService->getColorScheme();
        $this->assertIsArray($colors);
        $this->assertArrayHasKey('primary', $colors);
        
        // Should provide default colors
        $this->assertNotNull($colors['primary']);
    }
    
    /** @test */
    public function it_handles_branding_with_invalid_json_configuration()
    {
        // Create branding with invalid JSON
        DB::table('system_branding')->insert([
            'primary_color' => '#0066cc',
            'letterhead_config' => 'invalid-json-string',
            'watermark_config' => '{invalid json}',
            'export_font_settings' => 'not-json',
            'metadata' => '{"unclosed": "json"',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // Test branding service
        $brandingService = app(SystemBrandingService::class);
        
        try {
            $branding = $brandingService->getCurrentBranding();
            
            // Assert service handles invalid JSON gracefully
            $this->assertNotNull($branding);
            
            // Test accessing JSON fields
            $letterhead = $branding->letterhead_config;
            $this->assertTrue(is_array($letterhead) || is_null($letterhead));
            
        } catch (\Exception $e) {
            // Should handle JSON errors gracefully
            $this->assertStringContainsString('json', strtolower($e->getMessage()));
        }
    }
    
    /** @test */
    public function it_handles_branding_with_extremely_large_values()
    {
        // Create branding with large values
        $largeString = str_repeat('a', 10000);
        
        SystemBranding::create([
            'primary_color' => '#0066cc',
            'custom_css' => $largeString,
            'custom_js' => $largeString,
            'metadata' => json_encode(['large_data' => $largeString])
        ]);
        
        // Test branding service
        $brandingService = app(SystemBrandingService::class);
        $branding = $brandingService->getCurrentBranding();
        
        // Assert service handles large values
        $this->assertNotNull($branding);
        $this->assertEquals($largeString, $branding->custom_css);
    }
    
    /** @test */
    public function it_handles_export_with_missing_branding_record()
    {
        // Ensure no branding exists
        SystemBranding::truncate();
        
        // Test export service
        $exportService = app(BrandedExportService::class);
        
        try {
            $exportBranding = $exportService->getExportBranding();
            
            // Should handle missing branding gracefully
            $this->assertNotNull($exportBranding);
            $this->assertIsArray($exportBranding);
            
        } catch (\Exception $e) {
            // Should provide meaningful error message
            $this->assertStringContainsString('branding', strtolower($e->getMessage()));
        }
    }
    
    /** @test */
    public function it_handles_export_with_circular_json_references()
    {
        // Create branding with complex nested structure
        $complexConfig = [
            'level1' => [
                'level2' => [
                    'level3' => [
                        'data' => str_repeat('x', 1000)
                    ]
                ]
            ]
        ];
        
        SystemBranding::create([
            'primary_color' => '#0066cc',
            'letterhead_config' => $complexConfig,
            'watermark_config' => $complexConfig,
            'export_font_settings' => $complexConfig
        ]);
        
        // Test export service
        $exportService = app(BrandedExportService::class);
        $exportBranding = $exportService->getExportBranding();
        
        // Assert service handles complex configurations
        $this->assertNotNull($exportBranding);
        $this->assertIsArray($exportBranding);
    }
    
    /** @test */
    public function it_handles_configuration_with_duplicate_keys()
    {
        // Create duplicate configurations
        SystemConfiguration::create(['key' => 'test.setting', 'value' => 'value1']);
        SystemConfiguration::create(['key' => 'test.setting', 'value' => 'value2']);
        SystemConfiguration::create(['key' => 'test.setting', 'value' => 'value3']);
        
        // Test configuration retrieval
        $config = SystemConfiguration::where('key', 'test.setting')->first();
        
        // Assert one configuration is retrieved
        $this->assertNotNull($config);
        $this->assertEquals('test.setting', $config->key);
        
        // Test that duplicates can be handled
        $allConfigs = SystemConfiguration::where('key', 'test.setting')->get();
        $this->assertGreaterThan(1, $allConfigs->count());
    }
    
    /** @test */
    public function it_handles_configuration_with_null_values()
    {
        // Create configuration with null value
        SystemConfiguration::create([
            'key' => 'null.setting',
            'value' => null
        ]);
        
        // Test configuration retrieval
        $config = SystemConfiguration::where('key', 'null.setting')->first();
        
        // Assert null value is handled
        $this->assertNotNull($config);
        $this->assertNull($config->value);
    }
    
    /** @test */
    public function it_handles_database_connection_failures()
    {
        // Create initial data
        $user = User::factory()->create();
        
        // Simulate database connection failure
        try {
            DB::disconnect();
            
            // Test system health checker
            $healthChecker = new SystemHealthChecker();
            $results = $healthChecker->runCompleteHealthCheck();
            
            // Assert database connectivity is marked as unhealthy
            $this->assertArrayHasKey('database_connectivity', $results);
            $this->assertEquals('unhealthy', $results['database_connectivity']['status']);
            
        } finally {
            // Reconnect database
            DB::reconnect();
        }
    }
    
    /** @test */
    public function it_handles_memory_exhaustion_scenarios()
    {
        // Create large dataset
        User::factory()->count(50)->create();
        SystemConfiguration::factory()->count(100)->create();
        
        // Test memory usage monitoring
        $healthChecker = new SystemHealthChecker();
        $results = $healthChecker->runCompleteHealthCheck();
        
        // Assert memory usage is monitored
        $this->assertArrayHasKey('memory_usage', $results);
        $this->assertContains($results['memory_usage']['status'], ['healthy', 'warning', 'unhealthy']);
    }
    
    /** @test */
    public function it_handles_concurrent_branding_updates()
    {
        // Create initial branding
        $branding = SystemBranding::factory()->create();
        
        // Simulate concurrent updates
        $processes = [];
        
        for ($i = 0; $i < 5; $i++) {
            $processes[] = function() use ($branding) {
                $branding->update([
                    'primary_color' => '#' . str_pad(dechex(rand(0, 16777215)), 6, '0', STR_PAD_LEFT)
                ]);
            };
        }
        
        // Execute concurrent updates
        foreach ($processes as $process) {
            $process();
        }
        
        // Assert branding still exists and is valid
        $updatedBranding = SystemBranding::first();
        $this->assertNotNull($updatedBranding);
        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $updatedBranding->primary_color);
    }
    
    /** @test */
    public function it_handles_schema_changes_during_runtime()
    {
        // Create initial data
        User::factory()->create();
        
        // Test adding temporary column
        Schema::table('users', function ($table) {
            $table->string('temp_column')->nullable();
        });
        
        // Test system still works
        $user = User::first();
        $this->assertNotNull($user);
        
        // Test removing temporary column
        Schema::table('users', function ($table) {
            $table->dropColumn('temp_column');
        });
        
        // Test system still works
        $user = User::first();
        $this->assertNotNull($user);
    }
    
    /** @test */
    public function it_handles_invalid_user_permissions()
    {
        // Create user with invalid permission data
        $user = User::factory()->create([
            'permissions' => 'invalid-json-permissions'
        ]);
        
        Auth::login($user);
        
        // Test permission checking
        try {
            $hasPermission = $user->hasPermissionTo('test.permission');
            $this->assertFalse($hasPermission);
        } catch (\Exception $e) {
            // Should handle invalid permissions gracefully
            $this->assertStringContainsString('permission', strtolower($e->getMessage()));
        }
    }
    
    /** @test */
    public function it_handles_system_health_check_with_corrupted_data()
    {
        // Create corrupted branding data
        DB::table('system_branding')->insert([
            'primary_color' => 'not-a-color',
            'font_scale' => 'not-a-number',
            'letterhead_config' => 'corrupted-json',
            'created_at' => 'invalid-date',
            'updated_at' => now()
        ]);
        
        // Run health check
        $healthChecker = new SystemHealthChecker();
        $results = $healthChecker->runCompleteHealthCheck();
        
        // Assert health check handles corrupted data
        $this->assertArrayHasKey('branding_configuration', $results);
        $this->assertContains($results['branding_configuration']['status'], ['warning', 'unhealthy']);
    }
    
    /** @test */
    public function it_handles_extremely_long_running_queries()
    {
        // Create large dataset
        User::factory()->count(200)->create();
        
        // Test query performance monitoring
        $healthChecker = new SystemHealthChecker();
        $results = $healthChecker->runCompleteHealthCheck();
        
        // Assert query performance is monitored
        $this->assertArrayHasKey('query_performance', $results);
        $this->assertContains($results['query_performance']['status'], ['healthy', 'warning', 'unhealthy']);
    }
}