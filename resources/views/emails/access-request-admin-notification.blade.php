<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Access Request - Admin Notification</title>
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
        .response-time {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 12px;
            margin: 15px 0;
            text-align: center;
        }
        .response-time strong {
            color: #1d4ed8;
        }
        .security-info {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            border-radius: 6px;
            padding: 15px;
            margin: 20px 0;
        }
        .security-info h4 {
            color: #d97706;
            margin: 0 0 10px 0;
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
            <h1>🚨 New Access Request</h1>
            <p>{{ $system_name }} - Administrative Review Required</p>
        </div>

        <div class="action-required">
            <h4>⚠️ Administrative Action Required</h4>
            <p>A new access request has been submitted and requires your immediate review and approval.</p>
            <a href="{{ $review_url }}" class="action-button">Review Request Now</a>
            <div class="priority-badge priority-{{ $request->priority }}">
                {{ strtoupper($request->priority) }} PRIORITY
            </div>
        </div>

        <div class="section">
            <h3>👤 Requestor Information</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Full Name</div>
                    <div class="info-value">{{ $request->name }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email Address</div>
                    <div class="info-value">{{ $request->email }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Personal Number</div>
                    <div class="info-value">{{ $request->personal_number }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Phone Number</div>
                    <div class="info-value">{{ $request->phone }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Job Group</div>
                    <div class="info-value">{{ $request->job_group }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Position</div>
                    <div class="info-value">{{ $request->position }}</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-label">Department</div>
                <div class="info-value">{{ $request->department }}</div>
            </div>
        </div>

        <div class="section">
            <h3>🔑 Access Request Details</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Request Type</div>
                    <div class="info-value">{{ $request->request_type_name }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Priority Level</div>
                    <div class="info-value">
                        {{ $request->priority_name }}
                        <span class="priority-badge priority-{{ $request->priority }}">{{ strtoupper($request->priority) }}</span>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-label">Requested Role</div>
                    <div class="info-value">{{ $request->requested_role }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Security Clearance</div>
                    <div class="info-value">{{ $request->security_clearance_name }}</div>
                </div>
            </div>
        </div>

        <div class="section">
            <h3>📅 Access Timeline</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Start Date</div>
                    <div class="info-value">{{ $request->requested_start_date ? $request->requested_start_date->format('F j, Y') : 'Immediate' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">End Date</div>
                    <div class="info-value">
                        @if($request->is_temporary && $request->requested_end_date)
                            {{ $request->requested_end_date->format('F j, Y') }}
                            <small>(Temporary Access)</small>
                        @else
                            Permanent Access
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="section">
            <h3>📝 Business Justification</h3>
            <div class="message-box">{{ $request->business_justification }}</div>
        </div>

        @if($request->technical_requirements)
        <div class="section">
            <h3>⚙️ Technical Requirements</h3>
            <div class="message-box">{{ $request->technical_requirements }}</div>
        </div>
        @endif

        <div class="section">
            <h3>✅ Approval Requirements</h3>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Manager Approval</div>
                    <div class="info-value">{{ $request->manager_approval_required ? '✅ Required' : '❌ Not Required' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Security Team Approval</div>
                    <div class="info-value">{{ $request->security_team_approval_required ? '✅ Required' : '❌ Not Required' }}</div>
                </div>
            </div>
        </div>

        <div class="response-time">
            <strong>Expected Response Time:</strong>
            @switch($request->priority)
                @case('urgent')
                    Within 2-4 hours
                    @break
                @case('high')
                    Within 4-8 hours
                    @break
                @case('medium')
                    Within 24-48 hours
                    @break
                @case('low')
                    Within 2-3 business days
                    @break
                @default
                    Within 24-48 hours
            @endswitch
        </div>

        <div class="security-info">
            <h4>🔒 Security Information</h4>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Request ID</div>
                    <div class="info-value">#{{ $request->id }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Submitted At</div>
                    <div class="info-value">{{ $submitted_at }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">IP Address</div>
                    <div class="info-value">{{ $ip_address }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">User Agent</div>
                    <div class="info-value" style="font-size: 11px; word-break: break-all;">{{ $user_agent }}</div>
                </div>
            </div>
        </div>

        <div class="action-required">
            <h4>🎯 Quick Actions</h4>
            <p>Click the button below to review this request in the admin panel:</p>
            <a href="{{ $review_url }}" class="action-button">Review & Process Request</a>
        </div>

        <div class="footer">
            <p><strong>{{ $system_name }}</strong><br>
            Government of Kenya - Ministry of Transportation<br>
            This is an automated administrative notification.</p>
            
            <p style="margin-top: 15px; font-size: 11px; color: #9ca3af;">
                This notification was sent to system administrators for access request #{{ $request->id }}<br>
                Generated by {{ $system_name }} Access Request Management System.
            </p>
        </div>
    </div>
</body>
</html>