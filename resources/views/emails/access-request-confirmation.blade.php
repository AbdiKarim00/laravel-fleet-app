<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Request Confirmation</title>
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
            background: linear-gradient(135deg, #0B5D4C 0%, #16a34a 100%);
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
        .status-badge {
            background-color: #FEF3C7;
            color: #92400E;
            padding: 15px 25px;
            border-radius: 6px;
            text-align: center;
            margin: 20px 0;
            font-weight: 600;
            font-size: 16px;
        }
        .section {
            margin-bottom: 25px;
            padding: 20px;
            background-color: #f8fafc;
            border-radius: 6px;
            border-left: 4px solid #0B5D4C;
        }
        .section h3 {
            margin: 0 0 15px 0;
            color: #0B5D4C;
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
        .next-steps ul {
            margin: 0;
            padding-left: 20px;
            color: #15803d;
        }
        .next-steps li {
            margin-bottom: 8px;
        }
        .track-button {
            display: inline-block;
            background-color: #0B5D4C;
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
            <h1>✅ Access Request Submitted</h1>
            <p>Your request has been received</p>
        </div>

        <div class="status-badge">
            ⏳ Pending Admin Approval
        </div>

        <p>Dear {{ $request->name }},</p>

        <p>Thank you for submitting your access request. We have received your request and it is now pending admin approval.</p>

        <div class="section">
            <h3>📋 Request Summary</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Request ID</div>
                    <div class="info-value">#{{ $request->id }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Request Type</div>
                    <div class="info-value">{{ $request->getFormattedRequestType() }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Requested Role</div>
                    <div class="info-value">{{ ucfirst(str_replace('_', ' ', $request->requested_role)) }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Priority</div>
                    <div class="info-value">{{ $request->getFormattedPriority() }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Status</div>
                    <div class="info-value">Pending Admin Approval</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Submitted</div>
                    <div class="info-value">{{ $request->created_at->format('M j, Y \a\t g:i A') }}</div>
                </div>
            </div>
        </div>

        <div class="next-steps">
            <h4>🔄 What Happens Next?</h4>
            <ul>
                <li>Your request will be reviewed by a system administrator</li>
                <li>You will receive an email notification when a decision is made</li>
                <li>Processing typically takes 1-3 business days</li>
                @if($request->priority === 'urgent')
                <li><strong>Urgent requests</strong> are prioritized for faster processing</li>
                @endif
            </ul>
        </div>

        <div style="text-align: center; margin: 20px 0;">
            <a href="{{ $trackingUrl }}" class="track-button">Track Request Status</a>
        </div>

        <div class="contact-info">
            <h4>📞 Need Help or Have Questions?</h4>
            <p style="margin: 0; color: #6b7280;">
                If you have any questions about your request, please contact our support team:
            </p>
            <ul style="margin: 10px 0 0 0; color: #6b7280;">
                <li>Email: support@transport.go.ke</li>
                <li>Phone: +254-20-2729200</li>
                <li>Hours: Monday - Friday, 8:00 AM - 5:00 PM</li>
            </ul>
            <p style="margin: 10px 0 0 0; color: #6b7280; font-size: 12px;">
                Please reference your Request ID: <strong>#{{ $request->id }}</strong> when contacting support.
            </p>
        </div>

        <div class="footer">
            <p><strong>Fleet Management System</strong><br>
            Government of Kenya - Ministry of Transportation<br>
            This is an automated confirmation message.</p>
        </div>
    </div>
</body>
</html>