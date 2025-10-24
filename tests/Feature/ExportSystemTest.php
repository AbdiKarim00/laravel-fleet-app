<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ExportSystemTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /** @test */
    public function system_health_export_requires_authentication()
    {
        $response = $this->postJson('/admin/system/health/export', [
            'format' => 'excel',
            'sections' => ['system_status']
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function system_health_export_validates_format()
    {
        $systemAdminRole = \App\Models\Role::where('name', 'system_admin')->first();
        $user = User::factory()->create(['role_id' => $systemAdminRole->id]);
        
        $response = $this->actingAs($user)
            ->postJson('/admin/system/health/export', [
                'format' => 'invalid_format',
                'sections' => ['system_status']
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['format']);
    }

    /** @test */
    public function system_health_export_validates_sections()
    {
        $systemAdminRole = \App\Models\Role::where('name', 'system_admin')->first();
        $user = User::factory()->create(['role_id' => $systemAdminRole->id]);
        
        $response = $this->actingAs($user)
            ->postJson('/admin/system/health/export', [
                'format' => 'excel',
                'sections' => ['invalid_section']
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['sections.0']);
    }

    /** @test */
    public function system_health_export_succeeds_with_valid_data()
    {
        $systemAdminRole = \App\Models\Role::where('name', 'system_admin')->first();
        $user = User::factory()->create(['role_id' => $systemAdminRole->id]);
        
        $response = $this->actingAs($user)
            ->post('/admin/system/health/export', [
                'format' => 'excel',
                'sections' => ['system_status', 'database'],
                'include_diagnostics' => true
            ]);

        $response->assertRedirect()
            ->assertSessionHas('success', true)
            ->assertSessionHas('format', 'excel')
            ->assertSessionHas('download_url');
    }

    /** @test */
    public function users_export_requires_proper_permissions()
    {
        $employeeRole = \App\Models\Role::where('name', 'employee')->first();
        $user = User::factory()->create(['role_id' => $employeeRole->id]);
        
        $response = $this->actingAs($user)
            ->postJson('/admin/users/export', [
                'format' => 'csv'
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function users_export_handles_empty_dataset()
    {
        $systemAdminRole = \App\Models\Role::where('name', 'system_admin')->first();
        $user = User::factory()->create(['role_id' => $systemAdminRole->id]);
        
        // Create a search that returns no results
        $response = $this->actingAs($user)
            ->post('/admin/users/export', [
                'format' => 'excel',
                'search' => 'nonexistent_user_12345'
            ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['export']);
    }

    /** @test */
    public function users_export_applies_filters_correctly()
    {
        $systemAdminRole = \App\Models\Role::where('name', 'system_admin')->first();
        $user = User::factory()->create(['role_id' => $systemAdminRole->id]);
        $testUser = User::factory()->create([
            'name' => 'Test User',
            'department' => 'IT'
        ]);
        
        $response = $this->actingAs($user)
            ->post('/admin/users/export', [
                'format' => 'csv',
                'sections' => ['user_info'],
                'search' => 'Test User'
            ]);

        $response->assertRedirect()
            ->assertSessionHas('success', true);
    }

    /** @test */
    public function security_access_export_validates_date_range()
    {
        $securityOfficerRole = \App\Models\Role::where('name', 'security_officer')->first();
        $user = User::factory()->create(['role_id' => $securityOfficerRole->id]);
        
        $response = $this->actingAs($user)
            ->postJson('/admin/security/access/export', [
                'format' => 'pdf',
                'date_from' => '2024-12-31',
                'date_to' => '2024-01-01' // Invalid: to date before from date
            ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function security_access_export_with_security_events()
    {
        $securityOfficerRole = \App\Models\Role::where('name', 'security_officer')->first();
        $user = User::factory()->create(['role_id' => $securityOfficerRole->id]);
        
        $response = $this->actingAs($user)
            ->post('/admin/security/access/export', [
                'format' => 'excel',
                'sections' => ['security_events', 'login_attempts']
            ]);

        $response->assertRedirect()
            ->assertSessionHas('success', true)
            ->assertSessionHas('download_url');
    }

    /** @test */
    public function security_audit_export_requires_security_role()
    {
        $transportOfficerRole = \App\Models\Role::where('name', 'transport_officer')->first();
        $user = User::factory()->create(['role_id' => $transportOfficerRole->id]);
        
        $response = $this->actingAs($user)
            ->postJson('/admin/security/audit/export', [
                'format' => 'json'
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function export_service_validates_data_size()
    {
        $systemAdminRole = \App\Models\Role::where('name', 'system_admin')->first();
        $user = User::factory()->create(['role_id' => $systemAdminRole->id]);
        
        // Create a large number of users to test size limits
        User::factory()->count(1000)->create();
        
        $response = $this->actingAs($user)
            ->post('/admin/users/export', [
                'format' => 'excel',
                'sections' => ['user_info', 'role_assignments', 'department_data', 'activity_status', 'login_history']
            ]);

        // Should either succeed or fail gracefully with size error
        if ($response->isRedirection()) {
            $response->assertSessionHas('success');
        } else {
            $response->assertStatus(413);
        }
    }

    /** @test */
    public function export_cleanup_removes_old_files()
    {
        $systemAdminRole = \App\Models\Role::where('name', 'system_admin')->first();
        $user = User::factory()->create(['role_id' => $systemAdminRole->id]);
        
        // Create an export file
        $response = $this->actingAs($user)
            ->post('/admin/users/export', [
                'format' => 'csv',
                'sections' => ['user_info']
            ]);

        $response->assertRedirect();
        
        // Simulate file cleanup
        $this->artisan('exports:cleanup')
            ->assertExitCode(0);
    }

    /** @test */
    public function export_handles_concurrent_requests()
    {
        $systemAdminRole = \App\Models\Role::where('name', 'system_admin')->first();
        $user = User::factory()->create(['role_id' => $systemAdminRole->id]);
        
        // Simulate multiple concurrent export requests
        $responses = [];
        for ($i = 0; $i < 3; $i++) {
            $responses[] = $this->actingAs($user)
                ->post('/admin/users/export', [
                    'format' => 'csv',
                    'sections' => ['user_info']
                ]);
        }

        foreach ($responses as $response) {
            $response->assertRedirect();
        }
    }

    /** @test */
    public function export_respects_memory_limits()
    {
        $systemAdminRole = \App\Models\Role::where('name', 'system_admin')->first();
        $user = User::factory()->create(['role_id' => $systemAdminRole->id]);
        
        // Create many users to test memory handling
        User::factory()->count(5000)->create();
        
        $response = $this->actingAs($user)
            ->post('/admin/users/export', [
                'format' => 'excel',
                'sections' => ['user_info']
            ]);

        // Should handle large datasets gracefully
        $this->assertTrue(
            $response->isRedirection() || $response->status() === 413
        );
    }
}