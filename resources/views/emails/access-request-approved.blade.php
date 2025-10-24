<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Request Approved - Welcome</title>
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
        .credentials-box {
            background-color: #fef3c7;
            border: 2px solid #fcd34d;
            border-radius: 8px;
            padding: 20px;
            margin: 25px 0;
        }
        .credentials-box h4 {
            color: #d97706;
            margin: 0 0 15px 0;
            font-size: 18px;
            text-align: center;
        }
        .credential-item {
            background-color: white;
            padding: 15px;
            border-radius: 4px;
            margin: 10px 0;
            border: 1px solid #e5e7eb;
        }
        .credential-label {
            font-weight: 600;
            color: #374151;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        .credential-value {
            font-family: 'Courier New', monospace;
            font-size: 16px;
            color: #111827;
            background-color: #f9fafb;
            padding: 8px 12px;
            border-radius: 4px;
            border: 1px solid #d1d5db;
            word-break: break-all;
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
        .security-warning {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 6px;
            padding: 15px;
            margin: 20px 0;
        }
        .security-warning h4 {
            color: #dc2626;
            margin: 0 0 10px 0;
            font-size: 14px;
        }
        .password-requirements {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 15px;
            margin: 15px 0;
        }
        .password-requirements h4 {
            color: #1d4ed8;
            margin: 0 0 10px 0;
            font-size: 14px;
        }
        .password-requirements ul {
            margin: 0;
            padding-left: 20px;
            color: #1e40af;
        }
        .password-requirements li {
            margin-bottom: 5px;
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
            <p>Welcome to {{ $system_name }}</p>
        </div>

        <div class="approval-badge">
            ✅ Congratulations! Your access request has been approved and your account is ready.
        </div>

        <div class="credentials-box">
            <h4>🔐 Your Login Credentials</h4>
            <div class="credential-item">
                <div class="credential-label">Email / Username</div>
                <div class="credential-value">{{ $email }}</div>
            </div>
            <div class="credential-item">
                <div class="credential-label">Temporary Password</div>
                <div class="credential-value">{{ $temporary_password }}</div>
            </div>
            <div style="text-align: center; margin-top: 15px;">
                <a href="{{ $login_url }}" class="login-button">Login to System</a>
            </div>
        </div>

        <div class="security-warning">
            <h4>🔒 Important Security Notice</h4>
            <p><strong>You must change your password on first login.</strong> The temporary password above is only valid for your initial login and must be changed immediately for security purposes.</p>
        </div>

        <div class="password-requirements">
            <h4>📋 Password Requirements</h4>
            <p>When creating your new password, please ensure it meets the following requirements:</p>
            <ul>
                <li>At least {{ $password_requirements['minimum_length'] }} characters long</li>
                @if($password_requirements['require_uppercase'])
                <li>Contains at least one uppercase letter (A-Z)</li>
                @endif
                @if($password_requirements['require_lowercase'])
                <li>Contains at least one lowercase letter (a-z)</li>
                @endif
                @if($password_requirements['require_numbers'])
                <li>Contains at least one number (0-9)</li>
                @endif
                @if($password_requirements['require_special_characters'])
                <li>Contains at least one special character (!@#$%^&*)</li>
                @endif
            </ul>
        </div>

        <div class="next-steps">
            <h4>🚀 Getting Started</h4>
            <ol>
                <li><strong>Login:</strong> Click the "Login to System" button above or visit {{ $login_url }}</li>
                <li><strong>Change Password:</strong> You will be prompted to change your password immediately</li>
                <li><strong>Explore:</strong> Familiarize yourself with the system features and your assigned role</li>
                <li><strong>Get Help:</strong> Contact support if you need assistance or have questions</li>
            </ol>
        </div>

        <div class="section">
            <h3>📋 Approval Details</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Request ID</div>
                    <div class="info-value">#{{ $request->id }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Approved On</div>
                    <div class="info-value">{{ $approved_at }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Approved By</div>
                    <div class="info-value">{{ $approved_by }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Assigned Role</div>
                    <div class="info-value">{{ $request->requested_role }}</div>
                </div>
            </div>
            @if($approval_notes)
            <div class="info-item">
                <div class="info-label">Approval Notes</div>
                <div class="info-value">{{ $approval_notes }}</div>
            </div>
            @endif
        </div>

        <div class="section">
            <h3>👤 Account Information</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Full Name</div>
                    <div class="info-value">{{ $user_name }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email Address</div>
                    <div class="info-value">{{ $email }}</div>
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

        @if($request->is_temporary && $request->requested_end_date)
        <div class="security-warning">
            <h4>⏰ Temporary Access Notice</h4>
            <p><strong>Your access is temporary and will expire on {{ $request->requested_end_date->format('F j, Y') }}.</strong> Please ensure you complete your work within this timeframe. Contact your administrator if you need an extension.</p>
        </div>
        @endif

        <div class="section">
            <h3>📞 Support & Contact</h3>
            <p>If you encounter any issues logging in or need assistance with the system, please contact our support team:</p>
            <div class="info-item">
                <div class="info-label">Support Email</div>
                <div class="info-value">{{ $support_email }}</div>
            </div>
            <p style="margin-top: 10px; color: #6b7280; font-size: 14px;">
                When contacting support, please reference your Request ID: <strong>#{{ $request->id }}</strong>
            </p>
        </div>

        <div class="footer">
            <p><strong>{{ $system_name }}</strong><br>
            Government of Kenya - Ministry of Transportation<br>
            This is an automated approval notification.</p>
            
            <p style="margin-top: 15px; font-size: 11px; color: #9ca3af;">
                For security reasons, please do not share your login credentials with anyone.<br>
                Account created via {{ $system_name }} Access Request System.
            </p>
        </div>
    </div>
</body>
</html>