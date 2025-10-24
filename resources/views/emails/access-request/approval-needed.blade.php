<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Request - Admin Approval Required</title>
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
        .priority-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin: 10px 0;
        }
        .priority-urgent { background-color: #fee2e2; color: #dc2626; }
        .priority-high { background-color: #fed7aa; color: #ea580c; }
        .priority-medium { background-color: #fef3c7; color: #d97706; }
        .priority-low { background-color: #dcfce7; color: #16a34a; }
        .action-required {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 6px;
            padding: 15px;
            margin: 20px 0;
            text-align: center;
        }
        .action-required h4 {
            color: #dc2626;
            margin: 0 0 10px 0;
            font-size: 16px;
        }
        .action-button {
            display: inline-block;
            background-color: #dc2626;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            margin: 10px 0;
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
        .message-box {
            background-color: white;
            padding: 15px;
            border-radius: 4px;
            border: 1px solid #e5e7eb;
            white-space: pre-wrap;
            font-family: inherit;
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
            <h1>🚨 New Access Request</h1>
            <p>Admin Approval Required</p>
        </div>

        <div class="action-required">
            <h4>⚠️ Action Required</h4>
            <p>A new access request has been submitted and requires your approval.</p>
            <a href="{{ $approvalUrl }}" class="action-button">Review Request</a>
            <div class="priority-badge priority-{{ $requestDetails['priority'] }}">
                {{ strtoupper($requestDetails['priority']) }} PRIORITY
            </div>
        </div>

        <div class="section">
            <h3>👤 Requestor Information</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Full Name</div>
                    <div class="info-value">{{ $requestDetails['name'] }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email Address</div>
                    <div class="info-value">{{ $requestDetails['email'] }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Department</div>
                    <div class="info-value">{{ $requestDetails['department'] }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Position</div>
                    <div class="info-value">{{ $requestDetails['position'] }}</div>
                </div>
            </div>
        </div>

        <div class="section">
            <h3>🔑 Access Request Details</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Request Type</div>
                    <div class="info-value">{{ $requestDetails['request_type'] }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Requested Role</div>
                    <div class="info-value">{{ $requestDetails['requested_role'] }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Priority Level</div>
                    <div class="info-value">{{ $requestDetails['priority'] }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Submitted At</div>
                    <div class="info-value">{{ $requestDetails['submitted_at'] }}</div>
                </div>
            </div>
        </div>

        <div class="section">
            <h3>📝 Business Justification</h3>
            <div class="message-box">{{ $requestDetails['business_justification'] }}</div>
        </div>

        <div class="action-required">
            <h4>🎯 Next Steps</h4>
            <p>Please review this request and either approve or reject it in the admin panel.</p>
            <a href="{{ $approvalUrl }}" class="action-button">Review & Process Request</a>
        </div>

        <div class="footer">
            <p><strong>Fleet Management System</strong><br>
            Government of Kenya - Ministry of Transportation<br>
            This is an automated notification for Request #{{ $request->id }}</p>
        </div>
    </div>
</body>
</html>