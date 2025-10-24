@if(isset($data['response_times']))
<div class="section">
    <h2 class="section-title">Response Times</h2>
    <div class="two-column">
        <div class="column">
            <h4>Current Response Times</h4>
            <div class="metrics-grid">
                <div class="metric-row">
                    <div class="metric-label">Database</div>
                    <div class="metric-value">
                        {{ $data['response_times']['current']['database_ms'] ?? 0 }}ms
                        <span class="status-badge {{ ($data['response_times']['current']['database_ms'] ?? 0) < 100 ? 'status-success' : 'status-warning' }}">
                            {{ ($data['response_times']['current']['database_ms'] ?? 0) < 100 ? 'Good' : 'Slow' }}
                        </span>
                    </div>
                </div>
                <div class="metric-row">
                    <div class="metric-label">Cache</div>
                    <div class="metric-value">{{ $data['response_times']['current']['cache_ms'] ?? 0 }}ms</div>
                </div>
                <div class="metric-row">
                    <div class="metric-label">API</div>
                    <div class="metric-value">{{ $data['response_times']['current']['api_ms'] ?? 0 }}ms</div>
                </div>
            </div>
        </div>
        <div class="column">
            <h4>24-Hour Averages</h4>
            <div class="metrics-grid">
                <div class="metric-row">
                    <div class="metric-label">Database</div>
                    <div class="metric-value">{{ $data['response_times']['averages']['database_24h'] ?? 0 }}ms</div>
                </div>
                <div class="metric-row">
                    <div class="metric-label">Cache</div>
                    <div class="metric-value">{{ $data['response_times']['averages']['cache_24h'] ?? 0 }}ms</div>
                </div>
                <div class="metric-row">
                    <div class="metric-label">API</div>
                    <div class="metric-value">{{ $data['response_times']['averages']['api_24h'] ?? 0 }}ms</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@if(isset($data['database_performance']))
<div class="section">
    <h2 class="section-title">Database Performance</h2>
    <div class="metrics-grid">
        <div class="metric-row">
            <div class="metric-label">Performance Score</div>
            <div class="metric-value">
                {{ $data['database_performance']['performance_score'] ?? 0 }}/100
                <span class="status-badge {{ ($data['database_performance']['performance_score'] ?? 0) > 80 ? 'status-success' : 'status-warning' }}">
                    {{ ($data['database_performance']['performance_score'] ?? 0) > 80 ? 'Excellent' : 'Needs Attention' }}
                </span>
            </div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Active Connections</div>
            <div class="metric-value">{{ $data['database_performance']['connection_pool']['current'] ?? 0 }} / {{ $data['database_performance']['connection_pool']['max'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Connection Usage</div>
            <div class="metric-value">{{ $data['database_performance']['connection_pool']['usage_percent'] ?? 0 }}%</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Database Size</div>
            <div class="metric-value">{{ $data['database_performance']['database_size']['total_mb'] ?? 0 }} MB</div>
        </div>
    </div>

    @if(isset($data['database_performance']['recommendations']) && count($data['database_performance']['recommendations']) > 0)
    <div class="recommendations">
        <h4>Database Recommendations</h4>
        <ul>
            @foreach($data['database_performance']['recommendations'] as $recommendation)
            <li>{{ $recommendation }}</li>
            @endforeach
        </ul>
    </div>
    @endif
</div>
@endif

@if(isset($data['memory_usage']))
<div class="section">
    <h2 class="section-title">Memory Usage</h2>
    <div class="metrics-grid">
        <div class="metric-row">
            <div class="metric-label">Used Memory</div>
            <div class="metric-value">{{ round(($data['memory_usage']['current']['used_bytes'] ?? 0) / (1024 * 1024), 2) }} MB</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Memory Limit</div>
            <div class="metric-value">{{ round(($data['memory_usage']['current']['limit_bytes'] ?? 0) / (1024 * 1024), 2) }} MB</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Usage Percentage</div>
            <div class="metric-value">
                {{ $data['memory_usage']['current']['usage_percent'] ?? 0 }}%
                <span class="status-badge {{ ($data['memory_usage']['current']['usage_percent'] ?? 0) < 80 ? 'status-success' : 'status-warning' }}">
                    {{ ($data['memory_usage']['current']['usage_percent'] ?? 0) < 80 ? 'Normal' : 'High' }}
                </span>
            </div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Peak Memory</div>
            <div class="metric-value">{{ round(($data['memory_usage']['current']['peak_bytes'] ?? 0) / (1024 * 1024), 2) }} MB</div>
        </div>
    </div>

    @if(isset($data['memory_usage']['recommendations']) && count($data['memory_usage']['recommendations']) > 0)
    <div class="recommendations">
        <h4>Memory Recommendations</h4>
        <ul>
            @foreach($data['memory_usage']['recommendations'] as $recommendation)
            <li>{{ $recommendation }}</li>
            @endforeach
        </ul>
    </div>
    @endif
</div>
@endif

@if(isset($data['cpu_utilization']))
<div class="section">
    <h2 class="section-title">CPU Utilization</h2>
    <div class="metrics-grid">
        <div class="metric-row">
            <div class="metric-label">CPU Usage</div>
            <div class="metric-value">
                {{ $data['cpu_utilization']['current']['usage_percent'] ?? 0 }}%
                <span class="status-badge {{ ($data['cpu_utilization']['current']['usage_percent'] ?? 0) < 70 ? 'status-success' : 'status-warning' }}">
                    {{ $data['cpu_utilization']['status'] ?? 'Unknown' }}
                </span>
            </div>
        </div>
        <div class="metric-row">
            <div class="metric-label">CPU Cores</div>
            <div class="metric-value">{{ $data['cpu_utilization']['current']['cores'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Load Average (1min)</div>
            <div class="metric-value">{{ $data['cpu_utilization']['current']['load_average']['1min'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Load Average (5min)</div>
            <div class="metric-value">{{ $data['cpu_utilization']['current']['load_average']['5min'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Load Average (15min)</div>
            <div class="metric-value">{{ $data['cpu_utilization']['current']['load_average']['15min'] ?? 0 }}</div>
        </div>
    </div>

    @if(isset($data['cpu_utilization']['recommendations']) && count($data['cpu_utilization']['recommendations']) > 0)
    <div class="recommendations">
        <h4>CPU Recommendations</h4>
        <ul>
            @foreach($data['cpu_utilization']['recommendations'] as $recommendation)
            <li>{{ $recommendation }}</li>
            @endforeach
        </ul>
    </div>
    @endif
</div>
@endif