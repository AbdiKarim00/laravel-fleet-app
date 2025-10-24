<div class="section">
    <h2>Cost Analysis</h2>
    
    @if(isset($data['cost_breakdown']) && count($data['cost_breakdown']) > 0)
    <table>
        <thead>
            <tr>
                <th>Vehicle Type</th>
                <th>Count</th>
                <th>Total Cost</th>
                <th>Average Cost</th>
                <th>Total Depreciation</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['cost_breakdown'] as $item)
            <tr>
                <td>{{ $item['type'] }}</td>
                <td>{{ $item['count'] }}</td>
                <td>${{ number_format($item['total_cost'], 2) }}</td>
                <td>${{ number_format($item['average_cost'], 2) }}</td>
                <td>${{ number_format($item['total_depreciation'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if(isset($data['depreciation_trends']) && count($data['depreciation_trends']) > 0)
    <div class="page-break"></div>
    <h3>Depreciation Trends</h3>
    <table>
        <thead>
            <tr>
                <th>Month</th>
                <th>Original Value</th>
                <th>Current Value</th>
                <th>Total Depreciation</th>
                <th>Depreciation Rate (%)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['depreciation_trends'] as $trend)
            <tr>
                <td>{{ $trend['month'] }}</td>
                <td>${{ number_format($trend['original_value'], 2) }}</td>
                <td>${{ number_format($trend['current_value'], 2) }}</td>
                <td>${{ number_format($trend['total_depreciation'], 2) }}</td>
                <td>{{ number_format($trend['depreciation_rate'], 1) }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="chart-placeholder">
        Cost Analysis Charts
        <br><small>(Cost breakdown and depreciation charts would be rendered here)</small>
    </div>
</div>