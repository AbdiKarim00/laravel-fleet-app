<?php

namespace Tests\Unit;

use App\Models\AccessRequest;
use App\Models\MailTemplate;
use App\Services\MailTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MailTemplateServiceTest extends TestCase
{
    use RefreshDatabase;

    private MailTemplateService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MailTemplateService();
    }

    public function test_can_render_template_with_data()
    {
        // Create a test template
        $template = MailTemplate::create([
            'name' => 'test-template',
            'display_name' => 'Test Template',
            'subject' => 'Hello {{user_name}}',
            'content' => '<p>Dear {{user_name}}, your email is {{user_email}}</p>',
            'variables' => [
                ['name' => 'user_name', 'required' => true],
                ['name' => 'user_email', 'required' => true],
            ],
            'category' => 'test',
            'is_active' => true,
        ]);

        $data = [
            'user_name' => 'John Doe',
            'user_email' => 'john@example.com',
        ];

        $result = $this->service->renderTemplate('test-template', $data);

        $this->assertEquals('Hello John Doe', $result['subject']);
        $this->assertStringContainsString('Dear John Doe', $result['content']);
        $this->assertStringContainsString('john@example.com', $result['content']);
    }

    public function test_handles_conditional_blocks()
    {
        $template = MailTemplate::create([
            'name' => 'conditional-template',
            'display_name' => 'Conditional Template',
            'subject' => 'Test Subject',
            'content' => '<p>Hello {{user_name}}</p>{{#admin_notes}}<p>Notes: {{admin_notes}}</p>{{/admin_notes}}',
            'variables' => [
                ['name' => 'user_name', 'required' => true],
                ['name' => 'admin_notes', 'required' => false],
            ],
            'category' => 'test',
            'is_active' => true,
        ]);

        // Test with admin_notes present
        $dataWithNotes = [
            'user_name' => 'John Doe',
            'admin_notes' => 'This is a note',
        ];

        $result = $this->service->renderTemplate('conditional-template', $dataWithNotes);
        $this->assertStringContainsString('Notes: This is a note', $result['content']);

        // Test without admin_notes
        $dataWithoutNotes = [
            'user_name' => 'John Doe',
        ];

        $result = $this->service->renderTemplate('conditional-template', $dataWithoutNotes);
        $this->assertStringNotContainsString('Notes:', $result['content']);
    }

    public function test_prepares_access_request_data_correctly()
    {
        $accessRequest = AccessRequest::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'department' => 'IT',
            'position' => 'Developer',
            'requested_role' => 'admin',
            'business_justification' => 'Need admin access',
        ]);

        $data = $this->service->prepareAccessRequestData($accessRequest);

        $this->assertEquals($accessRequest->id, $data['request_id']);
        $this->assertEquals('John Doe', $data['user_name']);
        $this->assertEquals('john@example.com', $data['user_email']);
        $this->assertEquals('IT', $data['department']);
        $this->assertEquals('Developer', $data['position']);
        $this->assertEquals('admin', $data['requested_role']);
        $this->assertEquals('Need admin access', $data['business_justification']);
        $this->assertArrayHasKey('system_name', $data);
        $this->assertArrayHasKey('support_email', $data);
        $this->assertArrayHasKey('login_url', $data);
    }

    public function test_returns_fallback_when_template_not_found()
    {
        $data = ['user_name' => 'John Doe'];
        
        $result = $this->service->renderTemplate('non-existent-template', $data);

        $this->assertEquals('System Notification', $result['subject']);
        $this->assertStringContainsString('system notification', $result['content']);
    }

    public function test_validates_required_variables()
    {
        $template = MailTemplate::create([
            'name' => 'validation-template',
            'display_name' => 'Validation Template',
            'subject' => 'Test',
            'content' => 'Hello {{user_name}}',
            'variables' => [
                ['name' => 'user_name', 'required' => true],
                ['name' => 'optional_field', 'required' => false],
            ],
            'category' => 'test',
            'is_active' => true,
        ]);

        // Test missing required variable
        $missingVariables = $template->validateVariables([]);
        $this->assertContains('user_name', $missingVariables);

        // Test with required variable present
        $missingVariables = $template->validateVariables(['user_name' => 'John']);
        $this->assertEmpty($missingVariables);
    }
}