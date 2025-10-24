@if(isset($data['error_summary']))
<div class="section">
    <h2 class="section-title">Error Summary</h2>
    <div class="metrics-grid">
        <div class="metric-row">
            <div class="metric-label">Total Errors</div>
            <div class="metric-value">{{ $data['error_summary']['total_errors'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Recent Errors (7 days)</div>
            <div class="metric-value">
                {{ $data['error_summary']['recent_errors'] ?? 0 }}
                <span class="status-badge {{ ($data['error_summary']['recent_errors'] ?? 0) > 10 ? 'status-error' : 'status-success' }}">
                    {{ ($data['error_summary']['recent_errors'] ?? 0) > 10 ? 'High' : 'Normal' }}
                </span>
            </div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Security Events</div>
            <div class="metric-value">{{ $data['error_summary']['security_events'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Critical Errors</div>
            <div class="metric-value">{{ $data['error_summary']['critical_errors'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Error Rate</div>
            <div class="metric-value">{{ $data['error_summary']['error_rate'] ?? 0 }}%</div>
        </div>
    </div>
</div>
@endif

@if(isset($data['recent_errors']) && count($data['recent_errors']) > 0)
<div class="section">
    <h2 class="section-title">Recent Errors</h2>
    <div class="metrics-grid">
        @foreach(array_slice($data['recent_errors'], 0, 10) as $error)
        <div class="metric-row">
            <div class="metric-label">{{ $error['created_at'] ?? 'Unknown' }}</div>
            <div class="metric-value">
                {{ $error['type'] ?? 'Unknown Error' }}
                @if(isset($error['severity']))
                <span class="status-badge status-{{ $error['severity'] === 'critical' ? 'error' : 'warning' }}">
                    {{ ucfirst($error['severity']) }}
                </span>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif