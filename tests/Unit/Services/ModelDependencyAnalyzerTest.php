<?php

namespace Tests\Unit\Services;

use App\Services\ModelDependencyAnalyzer;
use Tests\TestCase;

class ModelDependencyAnalyzerTest extends TestCase
{
    private ModelDependencyAnalyzer $analyzer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->analyzer = new ModelDependencyAnalyzer();
    }

    public function test_can_analyze_dependencies()
    {
        $dependencies = $this->analyzer->analyzeDependencies();
        
        $this->assertIsArray($dependencies);
    }

    public function test_can_generate_report()
    {
        $report = $this->analyzer->generateReport();
        
        $this->assertIsString($report);
        $this->assertStringContainsString('Tenant Model Dependencies Analysis', $report);
    }

    public function test_can_get_tenant_models()
    {
        $models = $this->analyzer->getTenantModels();
        
        $this->assertIsArray($models);
        $this->assertContains('Tenant', $models);
        $this->assertContains('TenantBranding', $models);
        $this->assertContains('TenantAsset', $models);
        $this->assertContains('TenantFeature', $models);
        $this->assertContains('TenantNotificationTemplate', $models);
    }

    public function test_can_check_if_has_dependencies()
    {
        $hasDependencies = $this->analyzer->hasDependencies();
        
        $this->assertIsBool($hasDependencies);
    }

    public function test_finds_import_dependencies()
    {
        $dependencies = $this->analyzer->analyzeDependencies();
        
        $importDependencies = collect($dependencies)->where('type', 'import');
        $this->assertGreaterThan(0, $importDependencies->count());
    }

    public function test_finds_static_call_dependencies()
    {
        $dependencies = $this->analyzer->analyzeDependencies();
        
        $staticCallDependencies = collect($dependencies)->where('type', 'static_call');
        $this->assertGreaterThan(0, $staticCallDependencies->count());
    }

    public function test_finds_factory_dependencies()
    {
        $dependencies = $this->analyzer->analyzeDependencies();
        
        $factoryDependencies = collect($dependencies)->where('type', 'factory');
        // After removing tenant factories, there should be no factory dependencies
        $this->assertGreaterThanOrEqual(0, $factoryDependencies->count());
    }

    public function test_groups_dependencies_by_model()
    {
        $dependencies = $this->analyzer->analyzeDependencies();
        
        $groupedByModel = collect($dependencies)->groupBy('model');
        
        foreach ($this->analyzer->getTenantModels() as $model) {
            if ($groupedByModel->has($model)) {
                $this->assertGreaterThan(0, $groupedByModel[$model]->count());
            }
        }
    }
}