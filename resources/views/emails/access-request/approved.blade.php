<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Request Approved</title>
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
            background: linear-gradient(135deg, #16a34a 0%, #22c55e 100%);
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
        .approval-badge {
            background-color: #dcfce7;
            color: #16a34a;
            padding: 15px 25px;
            border-radius: 6px;
            text-align: center;
            margin: 20px 0;
            font-weight: 600;
            font-size: 16px;
        }
        .login-button {
            display: inline-block;
            background-color: #16a34a;
            color: white;
            padding: 15px 30px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 16px;
            text-align: center;
            margin: 20px 0;
        }
        .section {
            margin-bottom: 25px;
            padding: 20px;
            background-color: #f8fafc;
            border-radius: 6px;
            border-left: 4px solid #22c55e;
        }
        .section h3 {
            margin: 0 0 15px 0;
            color: #16a34a;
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
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 6px;
            padding: 20px;
            margin: 20px 0;
        }
        .next-steps h4 {
            color: #16a34a;
            margin: 0 0 15px 0;
            font-size: 16px;
        }
        .next-steps ol {
            margin: 0;
            padding-left: 20px;
            color: #15803d;
        }
        .next-steps li {
            margin-bottom: 8px;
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
            <h1>🎉 Access Request Approved</h1>
            <p>Welcome to Fleet Management System</p>
        </div>

        <div class="approval-badge">
            ✅ Congratulations! Your access request has been approved.
        </div>

        <div class="next-steps">
            <h4>🚀 Getting Started</h4>
            <ol>
                <li><strong>Login:</strong> Use your credentials to access the system</li>
                <li><strong>Explore:</strong> Familiarize yourself with your assigned role and permissions</li>
                <li><strong>Get Help:</strong> Contact support if you need assistance</li>
            </ol>
            <div style="text-align: center; margin-top: 15px;">
                <a href="{{ $loginUrl }}" class="login-button">Login to System</a>
            </div>
        </div>

        <div class="section">
            <h3>📋 Approval Details</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Request ID</div>
                    <div class="info-value">#{{ $requestDetails['request_id'] ?? $request->id }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Approved On</div>
                    <div class="info-value">{{ $requestDetails['approved_at'] ?? now()->format('M j, Y g:i A') }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Approved By</div>
                    <div class="info-value">{{ $requestDetails['approved_by'] ?? 'System Administrator' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Assigned Role</div>
                    <div class="info-value">{{ $requestDetails['requested_role'] }}</div>
                </div>
            </div>
        </div>

        <div class="section">
            <h3>👤 Account Information</h3>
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

        <div class="section">
            <h3>📞 Support & Contact</h3>
            <p>If you need assistance with the system, please contact our support team:</p>
            <div class="info-item">
                <div class="info-label">Support Email</div>
                <div class="info-value">support@transport.go.ke</div>
            </div>
            <p style="margin-top: 10px; color: #6b7280; font-size: 14px;">
                When contacting support, please reference your Request ID: <strong>#{{ $request->id }}</strong>
            </p>
        </div>

        <div class="footer">
            <p><strong>Fleet Management System</strong><br>
            Government of Kenya - Ministry of Transportation<br>
            This is an automated approval notification.</p>
        </div>
    </div>
</body>
</html>