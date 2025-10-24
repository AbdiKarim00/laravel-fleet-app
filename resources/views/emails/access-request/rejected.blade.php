<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Request Rejected</title>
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
            <h1>📋 Access Request Rejected</h1>
            <p>Fleet Management System</p>
        </div>

        <div class="rejection-badge">
            ❌ Your access request has been rejected.
        </div>

        <div class="reason-box">
            <h4>📝 Rejection Reason</h4>
            <div class="reason-text">{{ $requestDetails['rejection_reason'] ?? 'No specific reason provided.' }}</div>
        </div>

        <div class="section">
            <h3>📋 Request Details</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Request ID</div>
                    <div class="info-value">#{{ $request->id }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Rejected On</div>
                    <div class="info-value">{{ $requestDetails['rejected_at'] ?? now()->format('M j, Y g:i A') }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Rejected By</div>
                    <div class="info-value">{{ $requestDetails['rejected_by'] ?? 'System Administrator' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Requested Role</div>
                    <div class="info-value">{{ $requestDetails['requested_role'] }}</div>
                </div>
            </div>
        </div>

        <div class="section">
            <h3>👤 Your Information</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Full Name</div>
                    <div class="info-value">{{ $requestDetails['name'] }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email Address</div>
                    <div class="info-value">{{ $requestDetails['email'] ?? $request->email }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Department</div>
                    <div class="info-value">{{ $requestDetails['department'] ?? $request->department }}</div>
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
                <li><strong>Review the Reason:</strong> Carefully read the rejection reason above</li>
                <li><strong>Address Issues:</strong> Resolve any concerns mentioned in the rejection</li>
                <li><strong>Submit New Request:</strong> You may submit a new request if circumstances change</li>
                <li><strong>Contact Support:</strong> Reach out if you have questions about the rejection</li>
            </ol>
            <div style="text-align: center; margin-top: 15px;">
                <a href="{{ $contactUrl }}" class="resubmit-button">Contact Administrator</a>
            </div>
        </div>

        <div class="contact-info">
            <h4>📞 Need Help or Have Questions?</h4>
            <p style="margin: 0; color: #6b7280;">
                If you need clarification about the rejection or assistance with a new request, please contact our support team at 
                <strong>support@transport.go.ke</strong> and reference your Request ID: <strong>#{{ $request->id }}</strong>
            </p>
        </div>

        <div class="footer">
            <p><strong>Fleet Management System</strong><br>
            Government of Kenya - Ministry of Transportation<br>
            This is an automated rejection notification.</p>
        </div>
    </div>
</body>
</html>