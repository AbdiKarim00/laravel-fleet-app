<?php

namespace Tests\Feature;

use App\Mail\AccessRequestConfirmation;
use App\Models\AccessRequest;
use App\Models\MailTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailTemplateIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_access_request_confirmation_uses_database_template()
    {
        // Create a custom template
        $template = MailTemplate::create([
            'name' => 'access-request-confirmation',
            'display_name' => 'Access Request Confirmation',
            'subject' => 'Custom Subject for {{user_name}}',
            'content' => '<p>Custom content for {{user_name}} with email {{user_email}}</p>',
            'variables' => [
                ['name' => 'user_name', 'required' => true],
                ['name' => 'user_email', 'required' => true],
            ],
            'category' => 'access_request',
            'is_active' => true,
        ]);

        // Create an access request
        $accessRequest = AccessRequest::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Create the mail instance
        $mail = new AccessRequestConfirmation($accessRequest);

        // Get the envelope and content
        $envelope = $mail->envelope();
        $content = $mail->content();

        // Verify the template was used
        $this->assertEquals('Custom Subject for Test User', $envelope->subject);
        $this->assertStringContainsString('Custom content for Test User', $content->html);
        $this->assertStringContainsString('test@example.com', $content->html);
    }

    public function test_mail_falls_back_when_template_not_found()
    {
        // Create an access request
        $accessRequest = AccessRequest::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Create the mail instance (no template in database)
        $mail = new AccessRequestConfirmation($accessRequest);

        // Get the envelope and content
        $envelope = $mail->envelope();
        $content = $mail->content();

        // Verify fallback was used
        $this->assertEquals('Access Request Submitted - Pending Admin Approval', $envelope->subject);
        $this->assertStringContainsString('Test User', $content->html);
    }

    public function test_template_variables_are_replaced_correctly()
    {
        // Create template with conditional blocks
        $template = MailTemplate::create([
            'name' => 'access-request-approved',
            'display_name' => 'Access Request Approved',
            'subject' => 'Welcome {{user_name}}!',
            'content' => '<p>Hello {{user_name}}</p>{{#admin_notes}}<p>Notes: {{admin_notes}}</p>{{/admin_notes}}',
            'variables' => [
                ['name' => 'user_name', 'required' => true],
                ['name' => 'admin_notes', 'required' => false],
            ],
            'category' => 'access_request',
            'is_active' => true,
        ]);

        // Create an access request
        $accessRequest = AccessRequest::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);

        // Test with admin notes
        $mail = new \App\Mail\AccessRequestApproved($accessRequest, [
            'admin_notes' => 'Approved with conditions'
        ]);

        $envelope = $mail->envelope();
        $content = $mail->content();

        $this->assertEquals('Welcome John Doe!', $envelope->subject);
        $this->assertStringContainsString('Hello John Doe', $content->html);
        $this->assertStringContainsString('Notes: Approved with conditions', $content->html);
    }
}