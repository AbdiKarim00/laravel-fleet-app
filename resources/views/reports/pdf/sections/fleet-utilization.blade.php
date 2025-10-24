<div class="section">
    <h2>Fleet Utilization Analysis</h2>
    
    @if(isset($data['daily_data']) && count($data['daily_data']) > 0)
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Utilization Rate (%)</th>
                <th>Vehicles Used</th>
                <th>Total Assignments</th>
                <th>Available Vehicles</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['daily_data'] as $day)
            <tr>
                <td>{{ $day['date'] }}</td>
                <td>{{ number_format($day['utilization_rate'], 1) }}%</td>
                <td>{{ $day['vehicles_used'] }}</td>
                <td>{{ $day['total_assignments'] }}</td>
                <td>{{ $day['available_vehicles'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <div class="chart-placeholder">
        Fleet Utilization Chart
        <br><small>(Chart visualization would be rendered here in production)</small>
    </div>
</div>