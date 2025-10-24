<?php

namespace Tests\Feature;

use App\Models\SystemConfiguration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemConfigurationControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $systemAdmin;
    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        $systemAdminRole = \App\Models\Role::where('name', 'system_admin')->first();
        $employeeRole = \App\Models\Role::where('name', 'employee')->first();
        $this->systemAdmin = User::factory()->create(['role_id' => $systemAdminRole->id]);
        $this->regularUser = User::factory()->create(['role_id' => $employeeRole->id]);
    }

    public function test_system_admin_can_access_configuration_index()
    {
        $response = $this->actingAs($this->systemAdmin)
            ->get(route('admin.system.configuration.index'));

        $response->assertStatus(200);
    }

    public function test_non_system_admin_cannot_access_configuration_index()
    {
        $response = $this->actingAs($this->regularUser)
            ->get(route('admin.system.configuration.index'));

        $response->assertStatus(403);
    }

    public function test_can_get_all_configurations()
    {
        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
        ]);

        $response = $this->actingAs($this->systemAdmin)
            ->get(route('admin.system.configuration.api.all'));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'general' => [
                        '*' => [
                            'id',
                            'category',
                            'key',
                            'value',
                        ]
                    ]
                ]
            ]);
    }

    public function test_can_get_configurations_by_category()
    {
        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
        ]);

        $response = $this->actingAs($this->systemAdmin)
            ->get(route('admin.system.configuration.api.category', 'general'));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'category',
                        'key',
                        'value',
                    ]
                ]
            ]);
    }

    public function test_can_get_single_configuration()
    {
        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
        ]);

        $response = $this->actingAs($this->systemAdmin)
            ->get(route('admin.system.configuration.api.get', ['general', 'app_name']));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'category' => 'general',
                    'key' => 'app_name',
                    'value' => 'Test App',
                ]
            ]);
    }

    public function test_can_set_configuration()
    {
        $response = $this->actingAs($this->systemAdmin)
            ->post(route('admin.system.configuration.api.set'), [
                'category' => 'general',
                'key' => 'app_name',
                'value' => 'New App Name',
                'type' => 'string',
                'description' => 'Application name',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Configuration updated successfully',
            ]);

        $this->assertDatabaseHas('system_configurations', [
            'category' => 'general',
            'key' => 'app_name',
        ]);
    }

    public function test_set_configuration_validates_input()
    {
        $response = $this->actingAs($this->systemAdmin)
            ->post(route('admin.system.configuration.api.set'), [
                'category' => '', // Invalid empty category
                'key' => 'app_name',
                'value' => 'New App Name',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['category']);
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

        $response = $this->actingAs($this->systemAdmin)
            ->post(route('admin.system.configuration.api.update-multiple'), [
                'configurations' => $configurations,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Configurations updated successfully',
            ]);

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

        $response = $this->actingAs($this->systemAdmin)
            ->delete(route('admin.system.configuration.api.delete', ['general', 'app_name']));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Configuration deleted successfully',
            ]);

        $this->assertDatabaseMissing('system_configurations', [
            'category' => 'general',
            'key' => 'app_name',
        ]);
    }

    public function test_delete_nonexistent_configuration_returns_404()
    {
        $response = $this->actingAs($this->systemAdmin)
            ->delete(route('admin.system.configuration.api.delete', ['general', 'nonexistent']));

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Configuration not found',
            ]);
    }

    public function test_can_test_configuration()
    {
        SystemConfiguration::factory()->create([
            'category' => 'integrations',
            'key' => 'hr_system_url',
            'value' => 'https://api.example.com',
        ]);

        $response = $this->actingAs($this->systemAdmin)
            ->post(route('admin.system.configuration.api.test', ['integrations', 'hr_system_url']));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'success',
                    'message',
                ]
            ]);
    }

    public function test_can_backup_configurations()
    {
        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
        ]);

        $response = $this->actingAs($this->systemAdmin)
            ->post(route('admin.system.configuration.api.backup'));

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Configurations backed up successfully',
            ])
            ->assertJsonStructure([
                'data' => [
                    'backup_count',
                    'timestamp',
                ]
            ]);
    }

    public function test_can_download_backup()
    {
        SystemConfiguration::factory()->create([
            'category' => 'general',
            'key' => 'app_name',
            'value' => 'Test App',
        ]);

        $response = $this->actingAs($this->systemAdmin)
            ->get(route('admin.system.configuration.api.backup.download'));

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/json')
            ->assertHeader('Content-Disposition');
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

        $response = $this->actingAs($this->systemAdmin)
            ->post(route('admin.system.configuration.api.restore'), [
                'backup' => $backup,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Configurations restored successfully',
            ]);

        $this->assertDatabaseHas('system_configurations', [
            'category' => 'general',
            'key' => 'app_name',
        ]);
    }

    public function test_can_upload_and_restore_backup_file()
    {
        Storage::fake('local');

        $backup = [
            [
                'category' => 'general',
                'key' => 'app_name',
                'value' => 'Uploaded App',
                'type' => 'string',
                'description' => 'Application name',
                'is_sensitive' => false,
                'requires_restart' => false,
            ],
        ];

        $file = UploadedFile::fake()->createWithContent(
            'backup.json',
            json_encode($backup)
        );

        $response = $this->actingAs($this->systemAdmin)
            ->post(route('admin.system.configuration.api.restore.upload'), [
                'backup_file' => $file,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Configurations restored from file successfully',
            ]);

        $this->assertDatabaseHas('system_configurations', [
            'category' => 'general',
            'key' => 'app_name',
        ]);
    }

    public function test_upload_restore_validates_file_format()
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('backup.txt', 100); // Wrong file type

        $response = $this->actingAs($this->systemAdmin)
            ->post(route('admin.system.configuration.api.restore.upload'), [
                'backup_file' => $file,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['backup_file']);
    }

    public function test_upload_restore_validates_json_content()
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->createWithContent(
            'backup.json',
            'invalid json content'
        );

        $response = $this->actingAs($this->systemAdmin)
            ->post(route('admin.system.configuration.api.restore.upload'), [
                'backup_file' => $file,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid JSON file format',
            ]);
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

        $response = $this->actingAs($this->systemAdmin)
            ->get(route('admin.system.configuration.api.requiring-restart'));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'category',
                        'key',
                        'requires_restart',
                    ]
                ]
            ]);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('app_timezone', $data[0]['key']);
    }

    public function test_can_validate_configuration()
    {
        $response = $this->actingAs($this->systemAdmin)
            ->post(route('admin.system.configuration.api.validate'), [
                'category' => 'general',
                'key' => 'app_name',
                'value' => 'Valid App Name',
                'type' => 'string',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Configuration is valid',
            ]);
    }

    public function test_validation_fails_for_invalid_configuration()
    {
        $response = $this->actingAs($this->systemAdmin)
            ->post(route('admin.system.configuration.api.validate'), [
                'category' => '', // Invalid empty category
                'key' => 'app_name',
                'value' => 'Valid App Name',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['category']);
    }

    public function test_non_system_admin_cannot_access_api_endpoints()
    {
        $response = $this->actingAs($this->regularUser)
            ->get(route('admin.system.configuration.api.all'));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_access_endpoints()
    {
        $response = $this->get(route('admin.system.configuration.api.all'));

        $response->assertRedirect(route('login'));
    }
}