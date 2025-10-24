<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Request Update</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .container {
            background-color: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
            color: white;
            padding: 25px;
            border-radius: 8px 8px 0 0;
            margin: -30px -30px 30px -30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        .header p {
            margin: 5px 0 0 0;
            opacity: 0.9;
            font-size: 14px;
        }
        .rejection-badge {
            background-color: #fee2e2;
            color: #dc2626;
            padding: 15px 25px;
            border-radius: 6px;
            text-align: center;
            margin: 20px 0;
            font-weight: 600;
            font-size: 16px;
        }
        .reason-box {
            background-color: #fef2f2;
            border: 2px solid #fecaca;
            border-radius: 8px;
            padding: 20px;
            margin: 25px 0;
        }
        .reason-box h4 {
            color: #dc2626;
            margin: 0 0 15px 0;
            font-size: 18px;
        }
        .reason-text {
            background-color: white;
            padding: 15px;
            border-radius: 4px;
            border: 1px solid #e5e7eb;
            white-space: pre-wrap;
            font-family: inherit;
            color: #374151;
        }
        .section {
            margin-bottom: 25px;
            padding: 20px;
            background-color: #f8fafc;
            border-radius: 6px;
            border-left: 4px solid #ef4444;
        }
        .section h3 {
            margin: 0 0 15px 0;
            color: #dc2626;
            font-size: 16px;
            font-weight: 600;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        .info-item {
            background-color: white;
            padding: 12px;
            border-radius: 4px;
            border: 1px solid #e5e7eb;
        }
        .info-label {
            font-weight: 600;
            color: #374151;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .info-value {
            color: #111827;
            font-size: 14px;
        }
        .next-steps {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 20px;
            margin: 20px 0;
        }
        .next-steps h4 {
            color: #1d4ed8;
            margin: 0 0 15px 0;
            font-size: 16px;
        }
        .next-steps ol {
            margin: 0;
            padding-left: 20px;
            color: #1e40af;
        }
        .next-steps li {
            margin-bottom: 8px;
        }
        .resubmit-button {
            display: inline-block;
            background-color: #1d4ed8;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            margin: 15px 0;
        }
        .contact-info {
            background-color: #f3f4f6;
            border-radius: 6px;
            padding: 15px;
            margin: 20px 0;
        }
        .contact-info h4 {
            margin: 0 0 10px 0;
            color: #374151;
            font-size: 14px;
        }
        .helpful-tips {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            border-radius: 6px;
            padding: 15px;
            margin: 20px 0;
        }
        .helpful-tips h4 {
            color: #d97706;
            margin: 0 0 10px 0;
            font-size: 14px;
        }
        .helpful-tips ul {
            margin: 0;
            padding-left: 20px;
            color: #92400e;
        }
        .helpful-tips li {
            margin-bottom: 5px;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            color: #6b7280;
            font-size: 12px;
        }
        @media (max-width: 600px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 Access Request Update</h1>
            <p>{{ $system_name }} - Request Status Notification</p>
        </div>

        <div class="rejection-badge">
            ❌ Your access request has been reviewed and requires additional information or modifications.
        </div>

        <div class="reason-box">
            <h4>📝 Review Comments</h4>
            <div class="reason-text">{{ $rejection_reason }}</div>
        </div>

        <div class="section">
            <h3>📋 Request Details</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Request ID</div>
                    <div class="info-value">#{{ $request->id }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Reviewed On</div>
                    <div class="info-value">{{ $rejected_at }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Reviewed By</div>
                    <div class="info-value">{{ $rejected_by }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Requested Role</div>
                    <div class="info-value">{{ $request->requested_role }}</div>
                </div>
            </div>
        </div>

        <div class="section">
            <h3>👤 Your Information</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Full Name</div>
                    <div class="info-value">{{ $user_name }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email Address</div>
                    <div class="info-value">{{ $request->email }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Department</div>
                    <div class="info-value">{{ $request->department }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Position</div>
                    <div class="info-value">{{ $request->position }}</div>
                </div>
            </div>
        </div>

        <div class="next-steps">
            <h4>🔄 What You Can Do Next</h4>
            <ol>
                <li><strong>Review the Comments:</strong> Carefully read the review comments above to understand what needs to be addressed.</li>
                <li><strong>Gather Additional Information:</strong> Collect any missing documentation or clarifications mentioned in the review.</li>
                <li><strong>Submit a New Request:</strong> You can submit a new access request with the required information or corrections.</li>
                <li><strong>Contact Support:</strong> If you have questions about the review comments, contact our support team for clarification.</li>
            </ol>
            <div style="text-align: center; margin-top: 15px;">
                <a href="{{ $resubmit_url }}" class="resubmit-button">Submit New Request</a>
            </div>
        </div>

        <div class="helpful-tips">
            <h4>💡 Tips for Your Next Request</h4>
            <ul>
                <li>Provide detailed business justification for the requested access</li>
                <li>Include specific technical requirements if applicable</li>
                <li>Ensure all contact information is accurate and up-to-date</li>
                <li>Attach any supporting documentation that validates your need for access</li>
                <li>Be specific about the scope and duration of access required</li>
            </ul>
        </div>

        @if($request->business_justification)
        <div class="section">
            <h3>📝 Your Original Business Justification</h3>
            <div style="background-color: white; padding: 15px; border-radius: 4px; border: 1px solid #e5e7eb; white-space: pre-wrap;">{{ $request->business_justification }}</div>
        </div>
        @endif

        <div class="contact-info">
            <h4>📞 Need Help or Have Questions?</h4>
            <p style="margin: 0; color: #6b7280;">
                If you need clarification about the review comments or assistance with your next request, please contact our support team at 
                <strong>{{ $contact_email }}</strong> and reference your Request ID: <strong>#{{ $request->id }}</strong>
            </p>
        </div>

        <div class="section">
            <h3>🔍 Request History</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Original Submission</div>
                    <div class="info-value">{{ $request->created_at->format('F j, Y \a\t g:i A') }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Request Type</div>
                    <div class="info-value">{{ $request->request_type_name }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Priority Level</div>
                    <div class="info-value">{{ $request->priority_name }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Status</div>
                    <div class="info-value">Requires Revision</div>
                </div>
            </div>
        </div>

        <div class="footer">
            <p><strong>{{ $system_name }}</strong><br>
            Government of Kenya - Ministry of Transportation<br>
            This is an automated status notification.</p>
            
            <p style="margin-top: 15px; font-size: 11px; color: #9ca3af;">
                For support or questions, contact {{ $contact_email }}<br>
                Request review completed via {{ $system_name }} Access Request Management System.
            </p>
        </div>
    </div>
</body>
</html>