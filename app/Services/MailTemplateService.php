<?php

namespace App\Services;

use App\Models\MailTemplate;
use Illuminate\Support\Facades\Log;

class MailTemplateService
{
    /**
     * Get template content by name and render with data
     */
    public function renderTemplate(string $templateName, array $data = []): array
    {
        $template = MailTemplate::getByName($templateName);
        
        if (!$template) {
            Log::warning("Mail template not found: {$templateName}");
            return $this->getFallbackTemplate($templateName, $data);
        }

        // Validate required variables
        $missingVariables = $template->validateVariables($data);
        if (!empty($missingVariables)) {
            Log::warning("Missing required variables for template {$templateName}: " . implode(', ', $missingVariables));
            // Continue with available data, missing variables will show as placeholders
        }

        return [
            'subject' => $template->renderSubject($data),
            'content' => $template->renderContent($data),
            'template' => $template
        ];
    }

    /**
     * Get fallback template content when database template is not found
     */
    private function getFallbackTemplate(string $templateName, array $data): array
    {
        $fallbacks = [
            'access-request-confirmation' => [
                'subject' => 'Access Request Submitted - Pending Admin Approval',
                'content' => $this->getConfirmationFallback($data)
            ],
            'access-request-approval-needed' => [
                'subject' => 'New Access Request - Admin Approval Required',
                'content' => $this->getApprovalNeededFallback($data)
            ],
            'access-request-approved' => [
                'subject' => 'Access Request Approved - Welcome to Fleet Management System',
                'content' => $this->getApprovedFallback($data)
            ],
            'access-request-rejected' => [
                'subject' => 'Access Request Rejected - Fleet Management System',
                'content' => $this->getRejectedFallback($data)
            ]
        ];

        return $fallbacks[$templateName] ?? [
            'subject' => 'System Notification',
            'content' => 'This is a system notification. Please contact support for more information.'
        ];
    }

    /**
     * Extract template variables from access request data
     */
    public function prepareAccessRequestData($accessRequest, array $additionalData = []): array
    {
        $baseData = [
            'request_id' => $accessRequest->id,
            'user_name' => $accessRequest->name,
            'user_email' => $accessRequest->email,
            'department' => $accessRequest->department,
            'position' => $accessRequest->position,
            'requested_role' => $accessRequest->requested_role,
            'request_type' => $accessRequest->getFormattedRequestType(),
            'priority' => $accessRequest->getFormattedPriority(),
            'business_justification' => $accessRequest->business_justification,
            'submitted_at' => $accessRequest->created_at->format('M j, Y g:i A'),
            'system_name' => config('app.name', 'Fleet Management System'),
            'support_email' => config('mail.support_email', 'support@transport.go.ke'),
            'contact_email' => config('mail.contact_email', 'support@transport.go.ke'),
        ];

        // Add processed information if available
        if ($accessRequest->processed_at) {
            $baseData['processed_at'] = $accessRequest->processed_at->format('M j, Y g:i A');
        }

        if ($accessRequest->processed_by) {
            $baseData['processed_by'] = $accessRequest->processedBy?->name ?? 'System Administrator';
        }

        if ($accessRequest->admin_notes) {
            $baseData['admin_notes'] = $accessRequest->admin_notes;
        }

        if ($accessRequest->rejection_reason) {
            $baseData['rejection_reason'] = $accessRequest->rejection_reason;
        }

        // Add URLs (with fallbacks for testing)
        try {
            $baseData['login_url'] = route('login');
        } catch (\Exception $e) {
            $baseData['login_url'] = '#';
        }
        
        try {
            $baseData['tracking_url'] = $accessRequest->id ? route('access-request.status', $accessRequest->id) : '#';
        } catch (\Exception $e) {
            $baseData['tracking_url'] = '#';
        }
        
        try {
            $baseData['approval_url'] = route('access-requests.approvals.index');
        } catch (\Exception $e) {
            $baseData['approval_url'] = '#';
        }
        
        try {
            $baseData['resubmit_url'] = route('access-request.create');
        } catch (\Exception $e) {
            $baseData['resubmit_url'] = '#';
        }

        return array_merge($baseData, $additionalData);
    }

    /**
     * Convert plain text to HTML format
     */
    private function convertToHtml(string $content): string
    {
        // Convert line breaks to HTML
        $content = nl2br($content);
        
        return "
<!DOCTYPE html>
<html lang=\"en\">
<head>
    <meta charset=\"UTF-8\">
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
    <title>System Notification</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
        .container { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { background: #0B5D4C; color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
        .content { padding: 20px 0; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class=\"container\">
        <div class=\"content\">
            {$content}
        </div>
        <div class=\"footer\">
            <p>This is an automated message from Fleet Management System</p>
        </div>
    </div>
</body>
</html>";
    }

    /**
     * Fallback templates for when database templates are not available
     */
    private function getConfirmationFallback(array $data): string
    {
        $userName = $data['user_name'] ?? 'User';
        $content = "
<div class=\"header\">
    <h1>✅ Access Request Submitted</h1>
    <p>Your request has been received</p>
</div>

<p>Dear {$userName},</p>

<p>Thank you for submitting your access request. We have received your request and it is now pending admin approval.</p>

<div style=\"background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 20px 0;\">
    <h3>📋 Request Details</h3>
    <ul>
        <li><strong>Request ID:</strong> #{{request_id}}</li>
        <li><strong>Request Type:</strong> {{request_type}}</li>
        <li><strong>Requested Role:</strong> {{requested_role}}</li>
        <li><strong>Priority:</strong> {{priority}}</li>
        <li><strong>Status:</strong> Pending Admin Approval</li>
        <li><strong>Submitted:</strong> {{submitted_at}}</li>
    </ul>
</div>

<div style=\"background: #f0fdf4; padding: 15px; border-radius: 6px; margin: 20px 0;\">
    <h4>🔄 What Happens Next?</h4>
    <ul>
        <li>Your request will be reviewed by a system administrator</li>
        <li>You will receive an email notification when a decision is made</li>
        <li>Processing typically takes 1-3 business days</li>
    </ul>
</div>

<p style=\"text-align: center; margin: 20px 0;\">
    <a href=\"{{tracking_url}}\" style=\"background: #0B5D4C; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;\">Track Request Status</a>
</p>

<p>If you have any questions, please contact our support team at {{support_email}}</p>

<p>Best regards,<br>{{system_name}} Team</p>
        ";
        
        return $this->convertToHtml($content);
    }

    private function getApprovalNeededFallback(array $data): string
    {
        $content = "
<div class=\"header\">
    <h1>🚨 New Access Request</h1>
    <p>Admin Approval Required</p>
</div>

<div style=\"background: #fef2f2; padding: 15px; border-radius: 6px; margin: 20px 0; text-align: center;\">
    <h4>⚠️ Action Required</h4>
    <p>A new access request has been submitted and requires your approval.</p>
    <a href=\"{{approval_url}}\" style=\"background: #dc2626; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;\">Review Request</a>
</div>

<div style=\"background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 20px 0;\">
    <h3>👤 Requestor Information</h3>
    <ul>
        <li><strong>Name:</strong> {{user_name}}</li>
        <li><strong>Email:</strong> {{user_email}}</li>
        <li><strong>Department:</strong> {{department}}</li>
        <li><strong>Position:</strong> {{position}}</li>
    </ul>
</div>

<div style=\"background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 20px 0;\">
    <h3>🔑 Request Details</h3>
    <ul>
        <li><strong>Request ID:</strong> #{{request_id}}</li>
        <li><strong>Request Type:</strong> {{request_type}}</li>
        <li><strong>Requested Role:</strong> {{requested_role}}</li>
        <li><strong>Priority:</strong> {{priority}}</li>
        <li><strong>Submitted:</strong> {{submitted_at}}</li>
    </ul>
</div>

<div style=\"background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 20px 0;\">
    <h3>📝 Business Justification</h3>
    <p>{{business_justification}}</p>
</div>

<p style=\"text-align: center; margin: 20px 0;\">
    <a href=\"{{approval_url}}\" style=\"background: #dc2626; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;\">Review & Process Request</a>
</p>

<p>{{system_name}} Admin System</p>
        ";
        
        return $this->convertToHtml($content);
    }

    private function getApprovedFallback(array $data): string
    {
        $content = "
<div class=\"header\">
    <h1>🎉 Access Request Approved</h1>
    <p>Welcome to {{system_name}}</p>
</div>

<div style=\"background: #dcfce7; padding: 15px; border-radius: 6px; margin: 20px 0; text-align: center;\">
    <p><strong>✅ Congratulations! Your access request has been approved and your account is ready.</strong></p>
</div>

<p>Dear {{user_name}},</p>

<div style=\"background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 20px 0;\">
    <h3>📋 Approval Details</h3>
    <ul>
        <li><strong>Request ID:</strong> #{{request_id}}</li>
        <li><strong>Approved On:</strong> {{processed_at}}</li>
        <li><strong>Approved By:</strong> {{processed_by}}</li>
        <li><strong>Assigned Role:</strong> {{requested_role}}</li>
    </ul>
    {{#admin_notes}}
    <p><strong>Approval Notes:</strong> {{admin_notes}}</p>
    {{/admin_notes}}
</div>

<p style=\"text-align: center; margin: 20px 0;\">
    <a href=\"{{login_url}}\" style=\"background: #16a34a; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;\">Login to System</a>
</p>

<p>If you have any questions, please contact our support team at {{support_email}}</p>

<p>Welcome to {{system_name}}!</p>

<p>Best regards,<br>{{system_name}} Team</p>
        ";
        
        return $this->convertToHtml($content);
    }

    private function getRejectedFallback(array $data): string
    {
        $content = "
<div class=\"header\">
    <h1>📋 Access Request Update</h1>
    <p>{{system_name}} - Request Status Notification</p>
</div>

<div style=\"background: #fee2e2; padding: 15px; border-radius: 6px; margin: 20px 0; text-align: center;\">
    <p><strong>❌ Your access request has been reviewed and requires additional information or modifications.</strong></p>
</div>

<p>Dear {{user_name}},</p>

<div style=\"background: #fef2f2; padding: 15px; border-radius: 6px; margin: 20px 0;\">
    <h3>📝 Review Comments</h3>
    <p>{{rejection_reason}}</p>
</div>

<div style=\"background: #f8f9fa; padding: 15px; border-radius: 6px; margin: 20px 0;\">
    <h3>📋 Request Details</h3>
    <ul>
        <li><strong>Request ID:</strong> #{{request_id}}</li>
        <li><strong>Reviewed On:</strong> {{processed_at}}</li>
        <li><strong>Reviewed By:</strong> {{processed_by}}</li>
        <li><strong>Requested Role:</strong> {{requested_role}}</li>
    </ul>
</div>

<div style=\"background: #eff6ff; padding: 15px; border-radius: 6px; margin: 20px 0;\">
    <h4>🔄 What You Can Do Next</h4>
    <ol>
        <li>Review the comments above to understand what needs to be addressed</li>
        <li>Gather any additional information or clarifications mentioned</li>
        <li>Submit a new request with the required information or corrections</li>
        <li>Contact support if you have questions about the review comments</li>
    </ol>
</div>

<p style=\"text-align: center; margin: 20px 0;\">
    <a href=\"{{resubmit_url}}\" style=\"background: #1d4ed8; color: white; padding: 12px 24px; text-decoration: none; border-radius: 6px;\">Submit New Request</a>
</p>

<p>If you need assistance, please contact our support team at {{contact_email}} and reference Request ID: #{{request_id}}</p>

<p>Best regards,<br>{{system_name}} Team</p>
        ";
        
        return $this->convertToHtml($content);
    }
}