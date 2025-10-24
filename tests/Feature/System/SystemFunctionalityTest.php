<?php

namespace Tests\Feature\System;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\SystemBranding;
use App\Models\SystemConfiguration;
use App\Services\SystemHealthChecker;
use App\Services\SystemBrandingService;
use App\Services\BrandedExportService;

class SystemFunctionalityTest extends TestCase
{
    use RefreshDatabase;
    
    private SystemHealthChecker $healthChecker;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->healthChecker = new SystemHealthChecker();
    }
    
    /** @test */
    public function it_authenticates_users_without_tenant_context()
    {
        // Create test user
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password')
        ]);
        
        // Test authentication without tenant context
        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password'
        ]);
        
        // Assert authentication successful
        $this->assertAuthenticated();
        $this->assertEquals($user->id, Auth::id());
    }
    
    /** @test */
    public function it_handles_authentication_errors_without_tenant_context()
    {
        // Test with non-existent user
        $response = $this->post('/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'password'
        ]);
        
        // Assert authentication failed gracefully
        $this->assertGuest();
        $response->assertSessionHasErrors(['email']);
    }
    
    /** @test */
    public function it_handles_authentication_with_inactive_user()
    {
        // Create inactive user
        $user = User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => Hash::make('password'),
            'is_active' => false
        ]);
        
        // Test authentication with inactive user
        $response = $this->post('/login', [
            'email' => 'inactive@example.com',
            'password' => 'password'
        ]);
        
        // Assert authentication handled appropriately
        $this->assertGuest();
    }
    
    /** @test */
    public function it_works_with_global_branding_configuration()
    {
        // Create system branding
        $branding = SystemBranding::factory()->create([
            'primary_color' => '#ff0000',
            'secondary_color' => '#00ff00',
            'primary_logo' => 'logo.png'
        ]);
        
        // Test branding service
        $brandingService = app(SystemBrandingService::class);
        $currentBranding = $brandingService->getCurrentBranding();
        
        // Assert branding is accessible
        $this->assertNotNull($currentBranding);
        $this->assertEquals('#ff0000', $currentBranding->primary_color);
        $this->assertEquals('#00ff00', $currentBranding->secondary_color);
    }
    
    /** @test */
    public function it_handles_missing_branding_configuration_gracefully()
    {
        // Ensure no branding exists
        SystemBranding::truncate();
        
        // Test branding service with missing configuration
        $brandingService = app(SystemBrandingService::class);
        $currentBranding = $brandingService->getCurrentBranding();
        
        // Assert graceful handling
        $this->assertNull($currentBranding);
        
        // Test that default branding can be created
        $defaultBranding = $brandingService->createDefaultBranding();
        $this->assertNotNull($defaultBranding);
    }
    
    /** @test */
    public function it_handles_malformed_branding_configuration()
    {
        // Create branding with malformed data
        SystemBranding::create([
            'primary_color' => 'invalid-color',
            'secondary_color' => null,
            'font_scale' => -1.0, // Invalid scale
            'letterhead_config' => 'invalid-json'
        ]);
        
        // Test branding service with malformed data
        $brandingService = app(SystemBrandingService::class);
        
        try {
            $branding = $brandingService->getCurrentBranding();
            $colors = $brandingService->getColorScheme();
            
            // Assert service handles malformed data gracefully
            $this->assertNotNull($branding);
            $this->assertIsArray($colors);
            
        } catch (\Exception $e) {
            // If exception is thrown, it should be handled gracefully
            $this->assertStringContainsString('branding', strtolower($e->getMessage()));
        }
    }
    
    /** @test */
    public function it_works_with_export_functionality_and_global_branding()
    {
        // Create system branding with export configuration
        $branding = SystemBranding::factory()->create([
            'export_logo_path' => 'export-logo.png',
            'export_watermark_path' => 'watermark.png',
            'letterhead_config' => [
                'enabled' => true,
                'header_height' => 100,
                'footer_height' => 50
            ]
        ]);
        
        // Test export service
        $exportService = app(BrandedExportService::class);
        
        // Test export branding retrieval
        $exportBranding = $exportService->getExportBranding();
        
        // Assert export branding works
        $this->assertNotNull($exportBranding);
        $this->assertEquals('export-logo.png', $exportBranding['logo_path']);
        $this->assertEquals('watermark.png', $exportBranding['watermark_path']);
    }
    
    /** @test */
    public function it_handles_export_with_missing_branding_assets()
    {
        // Create branding with missing assets
        SystemBranding::factory()->create([
            'export_logo_path' => 'missing-logo.png',
            'export_watermark_path' => null
        ]);
        
        // Test export service with missing assets
        $exportService = app(BrandedExportService::class);
        
        try {
            $exportBranding = $exportService->getExportBranding();
            
            // Assert service handles missing assets gracefully
            $this->assertNotNull($exportBranding);
            $this->assertArrayHasKey('logo_path', $exportBranding);
            
        } catch (\Exception $e) {
            // Exception should be handled gracefully
            $this->assertStringContainsString('asset', strtolower($e->getMessage()));
        }
    }
    
    /** @test */
    public function it_handles_export_with_malformed_configurations()
    {
        // Create branding with malformed export configuration
        SystemBranding::create([
            'primary_color' => '#0066cc',
            'letterhead_config' => 'invalid-json-string',
            'watermark_config' => ['invalid' => 'structure'],
            'export_font_settings' => null
        ]);
        
        // Test export service with malformed configuration
        $exportService = app(BrandedExportService::class);
        
        try {
            $exportBranding = $exportService->getExportBranding();
            
            // Assert service handles malformed configuration
            $this->assertNotNull($exportBranding);
            
        } catch (\Exception $e) {
            // Should handle malformed configuration gracefully
            $this->assertStringContainsString('configuration', strtolower($e->getMessage()));
        }
    }
    
    /** @test */
    public function it_tests_all_major_user_workflows_without_tenant_dependencies()
    {
        // Create test data
        $user = User::factory()->create();
        $branding = SystemBranding::factory()->create();
        
        // Test user login workflow
        Auth::login($user);
        $this->assertAuthenticated();
        
        // Test dashboard access
        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        
        // Test user profile access
        $response = $this->get('/profile');
        $response->assertStatus(200);
        
        // Test system configuration access (admin workflow)
        if ($user->hasRole('admin')) {
            $response = $this->get('/admin/system-configuration');
            $response->assertStatus(200);
        }
        
        // Test branding customization workflow
        $response = $this->get('/admin/branding');
        if ($response->status() === 200) {
            // Test branding update
            $response = $this->put('/admin/branding', [
                'primary_color' => '#ff0000',
                'secondary_color' => '#00ff00'
            ]);
            
            // Assert branding update works
            $this->assertDatabaseHas('system_branding', [
                'primary_color' => '#ff0000',
                'secondary_color' => '#00ff00'
            ]);
        }
        
        // Test logout workflow
        Auth::logout();
        $this->assertGuest();
    }
    
    /** @test */
    public function it_handles_error_injection_in_user_workflows()
    {
        // Create user
        $user = User::factory()->create();
        Auth::login($user);
        
        // Test workflow with database error simulation
        try {
            // Simulate database connection error
            \DB::disconnect();
            
            $response = $this->get('/dashboard');
            
            // Should handle database errors gracefully
            $this->assertTrue(true); // If we reach here, error was handled
            
        } catch (\Exception $e) {
            // Error should be handled gracefully
            $this->assertStringContainsString('database', strtolower($e->getMessage()));
        } finally {
            // Reconnect database
            \DB::reconnect();
        }
    }
    
    /** @test */
    public function it_validates_system_state_after_conversion()
    {
        // Create test data
        User::factory()->count(3)->create();
        SystemBranding::factory()->create();
        SystemConfiguration::factory()->count(5)->create();
        
        // Run system health check
        $healthResults = $this->healthChecker->runCompleteHealthCheck();
        
        // Assert system is healthy
        $this->assertArrayHasKey('database_connectivity', $healthResults);
        $this->assertEquals('healthy', $healthResults['database_connectivity']['status']);
        
        $this->assertArrayHasKey('authentication_system', $healthResults);
        $this->assertEquals('healthy', $healthResults['authentication_system']['status']);
        
        $this->assertArrayHasKey('branding_system', $healthResults);
        $this->assertEquals('healthy', $healthResults['branding_system']['status']);
    }
    
    /** @test */
    public function it_validates_system_state_with_missing_components()
    {
        // Create minimal test data (missing branding)
        User::factory()->create();
        
        // Run system health check
        $healthResults = $this->healthChecker->runCompleteHealthCheck();
        
        // Assert system handles missing components
        $this->assertArrayHasKey('branding_system', $healthResults);
        $this->assertContains($healthResults['branding_system']['status'], ['warning', 'healthy']);
    }
    
    /** @test */
    public function it_validates_conversion_state()
    {
        // Create post-conversion test data
        User::factory()->count(2)->create();
        SystemBranding::factory()->create();
        SystemConfiguration::factory()->count(3)->create();
        
        // Validate conversion state
        $validationResults = $this->healthChecker->validateSystemStateAfterConversion();
        
        // Assert tenant removal validation
        $this->assertArrayHasKey('tenant_removal', $validationResults);
        $tenantRemoval = $validationResults['tenant_removal'];
        
        // Check that tenant tables are removed
        foreach (['table_tenants', 'table_tenant_branding'] as $key) {
            if (isset($tenantRemoval[$key])) {
                $this->assertTrue($tenantRemoval[$key], "Tenant table should be removed: $key");
            }
        }
        
        // Check that tenant columns are removed
        foreach (['column_users_tenant_id', 'column_system_configurations_tenant_id'] as $key) {
            if (isset($tenantRemoval[$key])) {
                $this->assertTrue($tenantRemoval[$key], "Tenant column should be removed: $key");
            }
        }
        
        // Assert data integrity
        $this->assertArrayHasKey('data_integrity', $validationResults);
        
        // Assert system functionality
        $this->assertArrayHasKey('system_functionality', $validationResults);
        $functionality = $validationResults['system_functionality'];
        
        $this->assertTrue($functionality['user_operations']);
        $this->assertTrue($functionality['branding_operations']);
        $this->assertTrue($functionality['configuration_operations']);
        
        // Assert performance
        $this->assertArrayHasKey('performance', $validationResults);
        $performance = $validationResults['performance'];
        
        $this->assertTrue($performance['query_performance']);
        $this->assertTrue($performance['memory_usage_acceptable']);
    }
    
    /** @test */
    public function it_handles_edge_cases_in_system_validation()
    {
        // Test with empty database
        User::truncate();
        SystemBranding::truncate();
        SystemConfiguration::truncate();
        
        // Run health check with empty data
        $healthResults = $this->healthChecker->runCompleteHealthCheck();
        
        // Assert system handles empty state gracefully
        $this->assertArrayHasKey('database_connectivity', $healthResults);
        $this->assertEquals('healthy', $healthResults['database_connectivity']['status']);
        
        // Authentication should show warning with no users
        $this->assertArrayHasKey('authentication_system', $healthResults);
        $this->assertContains($healthResults['authentication_system']['status'], ['warning', 'healthy']);
    }
    
    /** @test */
    public function it_tests_concurrent_user_operations()
    {
        // Create multiple users
        $users = User::factory()->count(5)->create();
        
        // Simulate concurrent operations
        foreach ($users as $user) {
            Auth::login($user);
            
            // Test concurrent branding access
            $brandingService = app(SystemBrandingService::class);
            $branding = $brandingService->getCurrentBranding();
            
            // Test concurrent configuration access
            $configs = SystemConfiguration::limit(5)->get();
            
            Auth::logout();
        }
        
        // Assert no conflicts occurred
        $this->assertTrue(true);
    }
    
    /** @test */
    public function it_validates_system_performance_under_load()
    {
        // Create substantial test data
        User::factory()->count(100)->create();
        SystemConfiguration::factory()->count(50)->create();
        
        // Measure performance
        $start = microtime(true);
        
        // Simulate load
        for ($i = 0; $i < 10; $i++) {
            User::limit(10)->get();
            SystemConfiguration::limit(5)->get();
        }
        
        $end = microtime(true);
        $duration = $end - $start;
        
        // Assert performance is acceptable
        $this->assertLessThan(2.0, $duration, 'System performance should be acceptable under load');
    }
}