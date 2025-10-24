@if(isset($data['user_activity']))
<div class="section">
    <h2 class="section-title">User Activity</h2>
    <div class="metrics-grid">
        <div class="metric-row">
            <div class="metric-label">Active Today</div>
            <div class="metric-value">{{ $data['user_activity']['active_today'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Active This Week</div>
            <div class="metric-value">{{ $data['user_activity']['active_this_week'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Active This Month</div>
            <div class="metric-value">{{ $data['user_activity']['active_this_month'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Total Users</div>
            <div class="metric-value">{{ $data['user_activity']['total_users'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Activity Rate</div>
            <div class="metric-value">{{ $data['user_activity']['activity_rate'] ?? 0 }}%</div>
        </div>
    </div>
</div>
@endif

@if(isset($data['session_analytics']))
<div class="section">
    <h2 class="section-title">Session Analytics</h2>
    <div class="metrics-grid">
        <div class="metric-row">
            <div class="metric-label">Active Sessions</div>
            <div class="metric-value">{{ $data['session_analytics']['active_sessions'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Sessions Today</div>
            <div class="metric-value">{{ $data['session_analytics']['sessions_today'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Average Session Duration</div>
            <div class="metric-value">{{ $data['session_analytics']['avg_session_duration'] ?? 0 }} minutes</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Peak Activity Hour</div>
            <div class="metric-value">{{ $data['session_analytics']['peak_hour'] ?? 0 }}:00</div>
        </div>
    </div>
</div>
@endif

@if(isset($data['feature_usage']))
<div class="section">
    <h2 class="section-title">Feature Usage</h2>
    <div class="metrics-grid">
        @foreach($data['feature_usage']['feature_usage'] ?? [] as $feature => $count)
        <div class="metric-row">
            <div class="metric-label">{{ ucfirst(str_replace('_', ' ', $feature)) }}</div>
            <div class="metric-value">{{ $count }}</div>
        </div>
        @endforeach
        <div class="metric-row">
            <div class="metric-label">Most Used Feature</div>
            <div class="metric-value">{{ ucfirst(str_replace('_', ' ', $data['feature_usage']['most_used_feature'] ?? 'N/A')) }}</div>
        </div>
    </div>
</div>
@endif