@if(isset($data['security_events']) && count($data['security_events']) > 0)
<div class="section">
    <h2 class="section-title">Security Events</h2>
    <div class="metrics-grid">
        @foreach($data['security_events'] as $event)
        <div class="metric-row">
            <div class="metric-label">{{ ucfirst(str_replace('_', ' ', $event['event_type'] ?? 'Unknown')) }}</div>
            <div class="metric-value">
                {{ $event['count'] ?? 0 }} events
                @if(isset($event['severity']))
                <span class="status-badge status-{{ $event['severity'] === 'high' ? 'error' : ($event['severity'] === 'medium' ? 'warning' : 'success') }}">
                    {{ ucfirst($event['severity']) }}
                </span>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

@if(isset($data['failed_logins']))
<div class="section">
    <h2 class="section-title">Failed Login Analysis</h2>
    <div class="metrics-grid">
        <div class="metric-row">
            <div class="metric-label">Total Failed Logins</div>
            <div class="metric-value">{{ $data['failed_logins']['total'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Unique IP Addresses</div>
            <div class="metric-value">{{ $data['failed_logins']['unique_ips'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Blocked IPs</div>
            <div class="metric-value">{{ $data['failed_logins']['blocked_ips'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Success Rate</div>
            <div class="metric-value">
                {{ $data['failed_logins']['success_rate'] ?? 0 }}%
                <span class="status-badge {{ ($data['failed_logins']['success_rate'] ?? 0) > 90 ? 'status-success' : 'status-warning' }}">
                    {{ ($data['failed_logins']['success_rate'] ?? 0) > 90 ? 'Good' : 'Needs Attention' }}
                </span>
            </div>
        </div>
    </div>
</div>
@endif

@if(isset($data['compliance_status']))
<div class="section">
    <h2 class="section-title">Compliance Status</h2>
    <div class="metrics-grid">
        @foreach($data['compliance_status'] as $check => $status)
        <div class="metric-row">
            <div class="metric-label">{{ ucfirst(str_replace('_', ' ', $check)) }}</div>
            <div class="metric-value">
                <span class="status-badge status-{{ $status === 'compliant' ? 'success' : 'error' }}">
                    {{ ucfirst($status) }}
                </span>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif