<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Admin Request</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .email-container {
            background-color: #ffffff;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f5132;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #0f5132;
            margin: 0;
            font-size: 24px;
        }
        .header p {
            color: #6c757d;
            margin: 5px 0 0 0;
            font-size: 14px;
        }
        .urgency-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        .urgency-low { background-color: #d1e7dd; color: #0a3622; }
        .urgency-medium { background-color: #fff3cd; color: #664d03; }
        .urgency-high { background-color: #f8d7da; color: #721c24; }
        .urgency-critical { background-color: #f5c2c7; color: #58151c; }
        .info-section {
            background-color: #f8f9fa;
            border-left: 4px solid #0f5132;
            padding: 15px;
            margin: 20px 0;
        }
        .info-section h3 {
            margin: 0 0 10px 0;
            color: #0f5132;
            font-size: 16px;
        }
        .info-row {
            display: flex;
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: bold;
            min-width: 120px;
            color: #495057;
        }
        .info-value {
            color: #212529;
        }
        .message-section {
            background-color: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 20px;
            margin: 20px 0;
        }
        .message-section h3 {
            margin: 0 0 15px 0;
            color: #0f5132;
            font-size: 16px;
        }
        .message-content {
            white-space: pre-wrap;
            line-height: 1.6;
            color: #212529;
        }
        .footer {
            text-align: center;
            border-top: 1px solid #dee2e6;
            padding-top: 20px;
            margin-top: 30px;
            color: #6c757d;
            font-size: 12px;
        }
        .category-badge {
            display: inline-block;
            background-color: #e9ecef;
            color: #495057;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <h1>Contact Admin Request</h1>
            <p>Fleet Management System - Government of Kenya</p>
        </div>

        <div class="urgency-badge urgency-{{ $urgency }}">
            {{ strtoupper($urgency) }} PRIORITY
        </div>

        <div class="category-badge">
            Category: {{ ucwords(str_replace('_', ' ', $category)) }}
        </div>

        <div class="info-section">
            <h3>Contact Information</h3>
            <div class="info-row">
                <span class="info-label">Name:</span>
                <span class="info-value">{{ $name }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Email:</span>
                <span class="info-value">{{ $email }}</span>
            </div>
            @if($personal_number)
            <div class="info-row">
                <span class="info-label">Personal Number:</span>
                <span class="info-value">{{ $personal_number }}</span>
            </div>
            @endif
            <div class="info-row">
                <span class="info-label">Subject:</span>
                <span class="info-value">{{ $subject }}</span>
            </div>
        </div>

        <div class="message-section">
            <h3>Message</h3>
            <div class="message-content">{{ $message }}</div>
        </div>

        <div class="info-section">
            <h3>Technical Information</h3>
            <div class="info-row">
                <span class="info-label">Submitted:</span>
                <span class="info-value">{{ $submitted_at }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">IP Address:</span>
                <span class="info-value">{{ $ip_address }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">User Agent:</span>
                <span class="info-value">{{ $user_agent }}</span>
            </div>
        </div>

        <div class="footer">
            <p><strong>Response Guidelines:</strong></p>
            <ul style="text-align: left; display: inline-block;">
                <li><strong>Critical:</strong> Respond within 2 hours</li>
                <li><strong>High:</strong> Respond within 4 hours</li>
                <li><strong>Medium:</strong> Respond within 24 hours</li>
                <li><strong>Low:</strong> Respond within 48 hours</li>
            </ul>
            <p style="margin-top: 20px;">
                This email was automatically generated by the Fleet Management System.<br>
                Please reply directly to this email to respond to the user.
            </p>
        </div>
    </div>
</body>
</html>