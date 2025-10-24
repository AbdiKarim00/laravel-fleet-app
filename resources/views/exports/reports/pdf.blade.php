<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ ucfirst($reportType) }} Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #0066cc;
            padding-bottom: 15px;
        }
        
        .header h1 {
            color: #0066cc;
            margin: 0 0 10px 0;
            font-size: 24px;
        }
        
        .header .meta {
            color: #666;
            font-size: 11px;
        }
        
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        
        .section-title {
            background-color: #f8f9fa;
            padding: 8px 12px;
            border-left: 4px solid #0066cc;
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        .data-table th,
        .data-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        
        .data-table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        
        .data-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .metric-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .metric-card {
            border: 1px solid #ddd;
            padding: 12px;
            border-radius: 4px;
            background-color: #fff;
        }
        
        .metric-label {
            font-size: 11px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .metric-value {
            font-size: 18px;
            font-weight: bold;
            color: #0066cc;
        }
        
        .footer {
            position: fixed;
            bottom: 20px;
            left: 20px;
            right: 20px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        .no-data {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ ucfirst(str_replace('_', ' ', $reportType)) }} Report</h1>
        <div class="meta">
            Generated on {{ $generatedAt->format('F j, Y \a\t g:i A') }}
            @if(isset($options['date_range']))
                | Date Range: {{ ucfirst(str_replace('_', ' ', $options['date_range'])) }}
            @endif
        </div>
    </div>

    @if(empty($data))
        <div class="no-data">
            No data available for this report.
        </div>
    @else
        @foreach($data as $sectionKey => $sectionData)
            @if(is_array($sectionData) && !empty($sectionData) && $sectionKey !== 'last_updated')
                <div class="section">
                    <div class="section-title">
                        {{ ucfirst(str_replace('_', ' ', $sectionKey)) }}
                    </div>
                    
                    @if($sectionKey === 'user_activity' && isset($sectionData['active_today']))
                        <div class="metric-grid">
                            <div class="metric-card">
                                <div class="metric-label">Active Today</div>
                                <div class="metric-value">{{ $sectionData['active_today'] ?? 0 }}</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">Active This Week</div>
                                <div class="metric-value">{{ $sectionData['active_this_week'] ?? 0 }}</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">Active This Month</div>
                                <div class="metric-value">{{ $sectionData['active_this_month'] ?? 0 }}</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">Total Users</div>
                                <div class="metric-value">{{ $sectionData['total_users'] ?? 0 }}</div>
                            </div>
                        </div>
                        
                        @if(isset($sectionData['users_by_role']) && !empty($sectionData['users_by_role']))
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Role</th>
                                        <th>User Count</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sectionData['users_by_role'] as $role => $count)
                                        <tr>
                                            <td>{{ ucfirst(str_replace('_', ' ', $role)) }}</td>
                                            <td>{{ $count }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                        
                    @elseif($sectionKey === 'error_summary' && isset($sectionData['total_errors']))
                        <div class="metric-grid">
                            <div class="metric-card">
                                <div class="metric-label">Total Errors</div>
                                <div class="metric-value">{{ $sectionData['total_errors'] ?? 0 }}</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">Recent Errors</div>
                                <div class="metric-value">{{ $sectionData['recent_errors'] ?? 0 }}</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">Critical Errors</div>
                                <div class="metric-value">{{ $sectionData['critical_errors'] ?? 0 }}</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">Error Rate</div>
                                <div class="metric-value">{{ $sectionData['error_rate'] ?? 0 }}%</div>
                            </div>
                        </div>
                        
                    @elseif($sectionKey === 'response_times' && isset($sectionData['current']))
                        <div class="metric-grid">
                            <div class="metric-card">
                                <div class="metric-label">Database Response</div>
                                <div class="metric-value">{{ $sectionData['current']['database_ms'] ?? 0 }}ms</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">Cache Response</div>
                                <div class="metric-value">{{ $sectionData['current']['cache_ms'] ?? 0 }}ms</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">API Response</div>
                                <div class="metric-value">{{ $sectionData['current']['api_ms'] ?? 0 }}ms</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">Status</div>
                                <div class="metric-value">{{ ucfirst($sectionData['status'] ?? 'Unknown') }}</div>
                            </div>
                        </div>
                        
                    @else
                        {{-- Generic table format for other data --}}
                        @if(is_array($sectionData) && !empty($sectionData))
                            @php
                                $firstItem = reset($sectionData);
                                $isAssociative = is_array($firstItem);
                                
                                // Check if this is a mixed array with both scalar and array values
                                $hasScalarValues = false;
                                $hasArrayValues = false;
                                foreach($sectionData as $item) {
                                    if (is_array($item)) {
                                        $hasArrayValues = true;
                                    } else {
                                        $hasScalarValues = true;
                                    }
                                }
                            @endphp
                            
                            @if($isAssociative && !$hasScalarValues)
                                {{-- All items are arrays - show as table with columns --}}
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            @foreach(array_keys($firstItem) as $key)
                                                <th>{{ ucfirst(str_replace('_', ' ', $key)) }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($sectionData as $item)
                                            @if(is_array($item))
                                                <tr>
                                                    @foreach($item as $value)
                                                        <td>{{ is_array($value) ? json_encode($value) : $value }}</td>
                                                    @endforeach
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                {{-- Mixed data or simple key-value pairs - show as key-value table --}}
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>Value</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($sectionData as $key => $value)
                                            @if(!is_array($value) || (is_array($value) && !empty($value)))
                                                <tr>
                                                    <td>{{ ucfirst(str_replace('_', ' ', $key)) }}</td>
                                                    <td>
                                                        @if(is_array($value))
                                                            @if(empty($value))
                                                                No data
                                                            @elseif(count($value) <= 5 && !is_array(reset($value)))
                                                                {{-- Small simple array - show inline --}}
                                                                @php
                                                                    $formatted = [];
                                                                    foreach($value as $k => $v) {
                                                                        $formatted[] = is_string($k) ? "$k: $v" : $v;
                                                                    }
                                                                @endphp
                                                                {{ implode(', ', $formatted) }}
                                                            @else
                                                                {{-- Complex array - show as JSON --}}
                                                                {{ json_encode($value, JSON_PRETTY_PRINT) }}
                                                            @endif
                                                        @elseif(is_bool($value))
                                                            {{ $value ? 'Yes' : 'No' }}
                                                        @elseif(is_null($value))
                                                            N/A
                                                        @else
                                                            {{ $value }}
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        @endif
                    @endif
                </div>
            @endif
        @endforeach
    @endif

    <div class="footer">
        Fleet Management System - {{ ucfirst(str_replace('_', ' ', $reportType)) }} Report - Page <span class="pagenum"></span>
    </div>
</body>
</html>