<?php

namespace Tests\Unit\Services;

use App\Services\ScopeRemovalService;
use Tests\TestCase;
use Illuminate\Support\Facades\File;

class ScopeRemovalServiceTest extends TestCase
{
    private ScopeRemovalService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ScopeRemovalService();
    }

    public function test_can_analyze_scope_usage()
    {
        $usages = $this->service->analyzeScopeUsage();
        
        $this->assertIsArray($usages);
    }

    public function test_can_get_scopes_to_remove()
    {
        $scopes = $this->service->getScopesToRemove();
        
        $this->assertIsArray($scopes);
        $this->assertContains('TenantScope', $scopes);
    }

    public function test_can_validate_scope_removal()
    {
        $issues = $this->service->validateScopeRemoval();
        
        $this->assertIsArray($issues);
        // After removal, TenantScope file should not exist
        $this->assertFalse(File::exists(app_path('Models/Scopes/TenantScope.php')));
    }

    public function test_can_generate_performance_report()
    {
        $report = $this->service->generatePerformanceReport();
        
        $this->assertIsArray($report);
        $this->assertArrayHasKey('queries_analyzed', $report);
        $this->assertArrayHasKey('tenant_filters_removed', $report);
        $this->assertArrayHasKey('performance_improvement', $report);
        $this->assertArrayHasKey('recommendations', $report);
    }

    public function test_can_remove_scope_from_models()
    {
        $modelsUpdated = $this->service->removeScopeFromModels();
        
        $this->assertIsArray($modelsUpdated);
    }

    public function test_can_get_models_updated()
    {
        $modelsUpdated = $this->service->getModelsUpdated();
        
        $this->assertIsArray($modelsUpdated);
    }

    public function test_validates_no_remaining_scope_usages()
    {
        $usages = $this->service->analyzeScopeUsage();
        
        // After removal, there should be no scope usages in models
        $this->assertEmpty($usages, 'Found remaining TenantScope usages in models');
    }

    public function test_tenant_scope_file_does_not_exist()
    {
        $this->assertFalse(
            File::exists(app_path('Models/Scopes/TenantScope.php')),
            'TenantScope file should not exist after removal'
        );
    }
}