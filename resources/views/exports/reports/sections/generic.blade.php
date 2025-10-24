<div class="section">
    <h2 class="section-title">{{ ucfirst($reportType) }} Report Data</h2>
    <div class="metrics-grid">
        @foreach($data as $key => $value)
        <div class="metric-row">
            <div class="metric-label">{{ ucfirst(str_replace('_', ' ', $key)) }}</div>
            <div class="metric-value">
                @if(is_array($value))
                    {{ count($value) }} items
                @elseif(is_bool($value))
                    {{ $value ? 'Yes' : 'No' }}
                @elseif(is_numeric($value))
                    {{ number_format($value, 2) }}
                @else
                    {{ $value }}
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>