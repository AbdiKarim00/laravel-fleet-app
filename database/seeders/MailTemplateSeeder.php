<?php

namespace Database\Seeders;

use App\Models\MailTemplate;
use Illuminate\Database\Seeder;

class MailTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $templates = [
            [
                'name' => 'access_request_confirmation',
                'display_name' => 'Access Request Confirmation',
                'subject' => 'Access Request Submitted - Pending Admin Approval',
                'content' => $this->getConfirmationTemplate(),
                'variables' => [
                    ['name' => 'user_name', 'description' => 'Name of the user who submitted the request', 'required' => true],
                    ['name' => 'user_email', 'description' => 'Email of the user', 'required' => true],
                    ['name' => 'department', 'description' => 'User department', 'required' => false],
                    ['name' => 'position', 'description' => 'User position', 'required' => false],
                    ['name' => 'requested_role', 'description' => 'Requested role/access level', 'required' => true],
                    ['name' => 'business_justification', 'description' => 'Business justification for the request', 'required' => false],
                    ['name' => 'submitted_at', 'description' => 'Request submission date and time', 'required' => true],
                    ['name' => 'tracking_url', 'description' => 'URL to track request status', 'required' => true],
                ],
                'description' => 'Sent to users when they submit an access request',
                'category' => 'access_request',
            ],
            [
                'name' => 'access_request_approval_needed',
                'display_name' => 'Access Request Approval Needed',
                'subject' => 'New Access Request - Admin Approval Required',
                'content' => $this->getApprovalNeededTemplate(),
                'variables' => [
                    ['name' => 'user_name', 'description' => 'Name of the user who submitted the request', 'required' => true],
                    ['name' => 'user_email', 'description' => 'Email of the user', 'required' => true],
                    ['name' => 'department', 'description' => 'User department', 'required' => false],
                    ['name' => 'position', 'description' => 'User position', 'required' => false],
                    ['name' => 'requested_role', 'description' => 'Requested role/access level', 'required' => true],
                    ['name' => 'business_justification', 'description' => 'Business justification for the request', 'required' => false],
                    ['name' => 'submitted_at', 'description' => 'Request submission date and time', 'required' => true],
                    ['name' => 'approval_url', 'description' => 'URL to review and approve the request', 'required' => true],
                ],
                'description' => 'Sent to administrators when a new access request needs approval',
                'category' => 'access_request',
            ],
            [
                'name' => 'access_request_approved',
                'display_name' => 'Access Request Approved',
                'subject' => 'Access Request Approved - Welcome to Fleet Management System',
                'content' => $this->getApprovedTemplate(),
                'variables' => [
                    ['name' => 'user_name', 'description' => 'Name of the user', 'required' => true],
                    ['name' => 'user_email', 'description' => 'Email of the user', 'required' => true],
                    ['name' => 'requested_role', 'description' => 'Approved role/access level', 'required' => true],
                    ['name' => 'department', 'description' => 'User department', 'required' => false],
                    ['name' => 'approved_at', 'description' => 'Approval date and time', 'required' => true],
                    ['name' => 'approved_by', 'description' => 'Name of the approving administrator', 'required' => false],
                    ['name' => 'login_url', 'description' => 'URL to login to the system', 'required' => true],
                ],
                'description' => 'Sent to users when their access request is approved',
                'category' => 'access_request',
            ],
            [
                'name' => 'access_request_rejected',
                'display_name' => 'Access Request Rejected',
                'subject' => 'Access Request Rejected - Fleet Management System',
                'content' => $this->getRejectedTemplate(),
                'variables' => [
                    ['name' => 'user_name', 'description' => 'Name of the user', 'required' => true],
                    ['name' => 'user_email', 'description' => 'Email of the user', 'required' => true],
                    ['name' => 'requested_role', 'description' => 'Requested role/access level', 'required' => true],
                    ['name' => 'department', 'description' => 'User department', 'required' => false],
                    ['name' => 'rejected_at', 'description' => 'Rejection date and time', 'required' => true],
                    ['name' => 'rejected_by', 'description' => 'Name of the rejecting administrator', 'required' => false],
                    ['name' => 'rejection_reason', 'description' => 'Reason for rejection', 'required' => false],
                    ['name' => 'contact_url', 'description' => 'URL to contact administrator', 'required' => false],
                ],
                'description' => 'Sent to users when their access request is rejected',
                'category' => 'access_request',
            ],
        ];

        foreach ($templates as $template) {
            MailTemplate::updateOrCreate(
                ['name' => $template['name']],
                $template
            );
        }
    }

    private function getConfirmationTemplate(): string
    {
        return '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access Request Confirmation</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #0f172a; color: white; padding: 20px; text-align: center; }
        .content { padding: 30px; background: #f8fafc; }
        .footer { padding: 20px; text-align: center; color: #666; font-size: 14px; }
        .button { display: inline-block; padding: 12px 24px; background: #3b82f6; color: white; text-decoration: none; border-radius: 6px; }
        .details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Access Request Submitted</h1>
        </div>
        
        <div class="content">
            <p>Dear {{user_name}},</p>
            
            <p>Thank you for submitting your access request to the Fleet Management System. Your request has been received and is now pending admin approval.</p>
            
            <div class="details">
                <h3>Request Details:</h3>
                <p><strong>Name:</strong> {{user_name}}</p>
                <p><strong>Email:</strong> {{user_email}}</p>
                <p><strong>Department:</strong> {{department}}</p>
                <p><strong>Position:</strong> {{position}}</p>
                <p><strong>Requested Role:</strong> {{requested_role}}</p>
                <p><strong>Submitted:</strong> {{submitted_at}}</p>
                {{#business_justification}}
                <p><strong>Business Justification:</strong> {{business_justification}}</p>
                {{/business_justification}}
            </div>
            
            <p>You can track the status of your request using the link below:</p>
            
            <p style="text-align: center;">
                <a href="{{tracking_url}}" class="button">Track Request Status</a>
            </p>
            
            <p>We will notify you via email once your request has been reviewed by our administrators.</p>
        </div>
        
        <div class="footer">
            <p>Fleet Management System<br>
            This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>';
    }

    private function getApprovalNeededTemplate(): string
    {
        return '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access Request Approval Needed</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #dc2626; color: white; padding: 20px; text-align: center; }
        .content { padding: 30px; background: #f8fafc; }
        .footer { padding: 20px; text-align: center; color: #666; font-size: 14px; }
        .button { display: inline-block; padding: 12px 24px; background: #dc2626; color: white; text-decoration: none; border-radius: 6px; }
        .details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .urgent { background: #fef2f2; border-left: 4px solid #dc2626; padding: 15px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚨 New Access Request</h1>
        </div>
        
        <div class="content">
            <div class="urgent">
                <strong>Action Required:</strong> A new access request requires your approval.
            </div>
            
            <p>Hello Administrator,</p>
            
            <p>A new access request has been submitted and requires your review and approval.</p>
            
            <div class="details">
                <h3>Request Details:</h3>
                <p><strong>Applicant:</strong> {{user_name}}</p>
                <p><strong>Email:</strong> {{user_email}}</p>
                <p><strong>Department:</strong> {{department}}</p>
                <p><strong>Position:</strong> {{position}}</p>
                <p><strong>Requested Role:</strong> {{requested_role}}</p>
                <p><strong>Submitted:</strong> {{submitted_at}}</p>
                {{#business_justification}}
                <p><strong>Business Justification:</strong></p>
                <p>{{business_justification}}</p>
                {{/business_justification}}
            </div>
            
            <p style="text-align: center;">
                <a href="{{approval_url}}" class="button">Review & Approve Request</a>
            </p>
            
            <p>Please review this request promptly to ensure timely access provisioning.</p>
        </div>
        
        <div class="footer">
            <p>Fleet Management System - Admin Notifications<br>
            This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>';
    }

    private function getApprovedTemplate(): string
    {
        return '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access Request Approved</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #16a34a; color: white; padding: 20px; text-align: center; }
        .content { padding: 30px; background: #f8fafc; }
        .footer { padding: 20px; text-align: center; color: #666; font-size: 14px; }
        .button { display: inline-block; padding: 12px 24px; background: #16a34a; color: white; text-decoration: none; border-radius: 6px; }
        .details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .success { background: #f0fdf4; border-left: 4px solid #16a34a; padding: 15px; margin: 20px 0; }
        .next-steps { background: #eff6ff; padding: 20px; border-radius: 8px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>✅ Access Request Approved</h1>
        </div>
        
        <div class="content">
            <div class="success">
                <strong>Congratulations!</strong> Your access request has been approved.
            </div>
            
            <p>Dear {{user_name}},</p>
            
            <p>Great news! Your access request to the Fleet Management System has been approved.</p>
            
            <div class="details">
                <h3>Approval Details:</h3>
                <p><strong>Approved Role:</strong> {{requested_role}}</p>
                <p><strong>Department:</strong> {{department}}</p>
                <p><strong>Approved On:</strong> {{approved_at}}</p>
                {{#approved_by}}
                <p><strong>Approved By:</strong> {{approved_by}}</p>
                {{/approved_by}}
            </div>
            
            <div class="next-steps">
                <h3>Next Steps:</h3>
                <ul>
                    <li>You will receive login credentials in a separate email</li>
                    <li>Please change your password on first login</li>
                    <li>Contact IT support if you need assistance</li>
                </ul>
            </div>
            
            <p style="text-align: center;">
                <a href="{{login_url}}" class="button">Access System</a>
            </p>
            
            <p>Welcome to the Fleet Management System! We look forward to working with you.</p>
        </div>
        
        <div class="footer">
            <p>Fleet Management System<br>
            This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>';
    }

    private function getRejectedTemplate(): string
    {
        return '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access Request Rejected</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #dc2626; color: white; padding: 20px; text-align: center; }
        .content { padding: 30px; background: #f8fafc; }
        .footer { padding: 20px; text-align: center; color: #666; font-size: 14px; }
        .button { display: inline-block; padding: 12px 24px; background: #3b82f6; color: white; text-decoration: none; border-radius: 6px; }
        .details { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .rejection { background: #fef2f2; border-left: 4px solid #dc2626; padding: 15px; margin: 20px 0; }
        .next-steps { background: #eff6ff; padding: 20px; border-radius: 8px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Access Request Status Update</h1>
        </div>
        
        <div class="content">
            <div class="rejection">
                <strong>Request Status:</strong> Unfortunately, your access request has been rejected.
            </div>
            
            <p>Dear {{user_name}},</p>
            
            <p>Thank you for your interest in accessing the Fleet Management System. After careful review, we are unable to approve your access request at this time.</p>
            
            <div class="details">
                <h3>Request Details:</h3>
                <p><strong>Requested Role:</strong> {{requested_role}}</p>
                <p><strong>Department:</strong> {{department}}</p>
                <p><strong>Rejected On:</strong> {{rejected_at}}</p>
                {{#rejected_by}}
                <p><strong>Reviewed By:</strong> {{rejected_by}}</p>
                {{/rejected_by}}
                {{#rejection_reason}}
                <p><strong>Reason:</strong> {{rejection_reason}}</p>
                {{/rejection_reason}}
            </div>
            
            <div class="next-steps">
                <h3>What You Can Do:</h3>
                <ul>
                    <li>Review the rejection reason provided above</li>
                    <li>Address any issues mentioned in the feedback</li>
                    <li>You may submit a new request if circumstances change</li>
                    <li>Contact the administrator if you have questions</li>
                </ul>
            </div>
            
            {{#contact_url}}
            <p style="text-align: center;">
                <a href="{{contact_url}}" class="button">Contact Administrator</a>
            </p>
            {{/contact_url}}
            
            <p>If you believe this decision was made in error or if your circumstances have changed, please feel free to reach out to our administrators.</p>
        </div>
        
        <div class="footer">
            <p>Fleet Management System<br>
            This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>';
    }
}