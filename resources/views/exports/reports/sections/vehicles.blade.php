@if(isset($data['summary']))
<div class="section">
    <h2 class="section-title">Vehicle Summary</h2>
    <div class="metrics-grid">
        <div class="metric-row">
            <div class="metric-label">Total Vehicles</div>
            <div class="metric-value">{{ $data['summary']['total_vehicles'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Assigned Vehicles</div>
            <div class="metric-value">{{ $data['summary']['assigned_vehicles'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Unassigned Vehicles</div>
            <div class="metric-value">{{ $data['summary']['unassigned_vehicles'] ?? 0 }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Total Value</div>
            <div class="metric-value">${{ number_format($data['summary']['total_value'] ?? 0, 2) }}</div>
        </div>
        <div class="metric-row">
            <div class="metric-label">Net Book Value</div>
            <div class="metric-value">${{ number_format($data['summary']['total_net_book_value'] ?? 0, 2) }}</div>
        </div>
    </div>
</div>
@endif

@if(isset($data['vehicles']) && count($data['vehicles']) > 0)
<div class="section">
    <h2 class="section-title">Vehicle Details</h2>
    <div class="metrics-grid">
        @foreach(array_slice($data['vehicles'], 0, 20) as $vehicle)
        <div class="metric-row">
            <div class="metric-label">{{ $vehicle['registration_number'] ?? 'Unknown' }}</div>
            <div class="metric-value">
                {{ $vehicle['make_model'] ?? 'Unknown' }}
                @if(isset($vehicle['condition']))
                <span class="status-badge status-{{ strtolower($vehicle['condition']) === 'excellent' ? 'success' : (strtolower($vehicle['condition']) === 'good' ? 'success' : 'warning') }}">
                    {{ $vehicle['condition'] }}
                </span>
                @endif
            </div>
        </div>
        @endforeach
        
        @if(count($data['vehicles']) > 20)
        <div class="metric-row">
            <div class="metric-label">Additional Vehicles</div>
            <div class="metric-value">{{ count($data['vehicles']) - 20 }} more vehicles...</div>
        </div>
        @endif
    </div>
</div>
@endif