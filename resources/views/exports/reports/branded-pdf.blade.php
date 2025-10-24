<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ ucfirst($reportType) }} Report</title>
    <style>
        @php
            $colors = $brandingColors ?: [
                'primary' => '#0066cc',
                'secondary' => '#666666',
                'accent' => '#0099ff',
                'success' => '#28a745',
                'warning' => '#ffc107',
                'error' => '#dc3545',
                'neutral' => '#6c757d',
                'background' => '#ffffff',
                'text' => '#000000',
                'border' => '#cccccc',
                'header' => '#f8f9fa',
                'footer' => '#f8f9fa',
            ];
            
            $fonts = $brandingFonts ?: [
                'primary_font' => 'Arial',
                'heading_font' => 'Arial Bold',
                'base_font_size' => 12,
                'heading_font_size' => 16,
                'small_font_size' => 10,
                'line_height' => 1.4,
            ];
        @endphp
        
        body {
            font-family: '{{ $fonts['primary_font'] }}', Arial, sans-serif;
            font-size: {{ $fonts['base_font_size'] }}px;
            line-height: {{ $fonts['line_height'] }};
            color: {{ $colors['text'] }};
            margin: 0;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid {{ $colors['primary'] }};
            padding-bottom: 15px;
        }
        
        .header h1 {
            color: {{ $colors['primary'] }};
            margin: 0 0 10px 0;
            font-size: {{ $fonts['heading_font_size'] }}px;
            font-family: '{{ $fonts['heading_font'] }}', Arial, sans-serif;
        }
        
        .header .meta {
            color: {{ $colors['neutral'] }};
            font-size: {{ $fonts['small_font_size'] }}px;
        }
        
        .header .company-info {
            margin-top: 10px;
            font-size: {{ $fonts['small_font_size'] }}px;
            color: {{ $colors['secondary'] }};
        }
        
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        
        .section-title {
            background-color: {{ $colors['header'] }};
            padding: 8px 12px;
            border-left: 4px solid {{ $colors['primary'] }};
            font-weight: bold;
            font-size: {{ $fonts['base_font_size'] + 2 }}px;
            font-family: '{{ $fonts['heading_font'] }}', Arial, sans-serif;
            margin-bottom: 15px;
            color: {{ $colors['text'] }};
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        .data-table th,
        .data-table td {
            border: 1px solid {{ $colors['border'] }};
            padding: 8px;
            text-align: left;
        }
        
        .data-table th {
            background-color: {{ $colors['header'] }};
            font-weight: bold;
            font-family: '{{ $fonts['heading_font'] }}', Arial, sans-serif;
            color: {{ $colors['text'] }};
        }
        
        .data-table tr:nth-child(even) {
            background-color: {{ $colors['background'] }};
        }
        
        .metric-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .metric-card {
            border: 1px solid {{ $colors['border'] }};
            padding: 12px;
            border-radius: 4px;
            background-color: {{ $colors['background'] }};
        }
        
        .metric-label {
            font-size: {{ $fonts['small_font_size'] }}px;
            color: {{ $colors['neutral'] }};
            margin-bottom: 5px;
        }
        
        .metric-value {
            font-size: {{ $fonts['heading_font_size'] + 2 }}px;
            font-weight: bold;
            font-family: '{{ $fonts['heading_font'] }}', Arial, sans-serif;
            color: {{ $colors['primary'] }};
        }
        
        .footer {
            position: fixed;
            bottom: 20px;
            left: 20px;
            right: 20px;
            text-align: center;
            font-size: {{ $fonts['small_font_size'] }}px;
            color: {{ $colors['neutral'] }};
            border-top: 1px solid {{ $colors['border'] }};
            padding-top: 10px;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        .no-data {
            text-align: center;
            color: {{ $colors['neutral'] }};
            font-style: italic;
            padding: 20px;
        }
        
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(45deg);
            font-size: 48px;
            color: {{ $colors['border'] }};
            opacity: 0.1;
            z-index: -1;
            font-family: '{{ $fonts['heading_font'] }}', Arial, sans-serif;
        }
        
        .success { color: {{ $colors['success'] }}; }
        .warning { color: {{ $colors['warning'] }}; }
        .error { color: {{ $colors['error'] }}; }
        .accent { color: {{ $colors['accent'] }}; }
    </style>
</head>
<body>
    @if($brandingOptions && $brandingOptions->includeWatermark)
        <div class="watermark">
            @if($brandingOptions->headerText)
                {{ $brandingOptions->headerText }}
            @else
                CONFIDENTIAL
            @endif
        </div>
    @endif

    <div class="header">
        @if($brandingOptions && $brandingOptions->includeLetterhead && $brandingOptions->headerText)
            <div class="company-info">
                {{ $brandingOptions->headerText }}
            </div>
        @endif
        
        <h1>{{ ucfirst(str_replace('_', ' ', $reportType)) }} Report</h1>
        
        <div class="meta">
            Generated on {{ $generatedAt->format('F j, Y \a\t g:i A') }}
            @if(isset($options['date_range']))
                | Date Range: {{ ucfirst(str_replace('_', ' ', $options['date_range'])) }}
            @endif
        </div>
        
        @if($brandingOptions && $brandingOptions->footerText)
            <div class="company-info">
                {{ $brandingOptions->footerText }}
            </div>
        @endif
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
                                <div class="metric-value error">{{ $sectionData['total_errors'] ?? 0 }}</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">Recent Errors</div>
                                <div class="metric-value warning">{{ $sectionData['recent_errors'] ?? 0 }}</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">Critical Errors</div>
                                <div class="metric-value error">{{ $sectionData['critical_errors'] ?? 0 }}</div>
                            </div>
                            <div class="metric-card">
                                <div class="metric-label">Error Rate</div>
                                <div class="metric-value {{ ($sectionData['error_rate'] ?? 0) > 5 ? 'error' : 'success' }}">
                                    {{ $sectionData['error_rate'] ?? 0 }}%
                                </div>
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
                                <div class="metric-value {{ strtolower($sectionData['status'] ?? 'unknown') === 'healthy' ? 'success' : 'warning' }}">
                                    {{ ucfirst($sectionData['status'] ?? 'Unknown') }}
                                </div>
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
                                                            <span class="{{ $value ? 'success' : 'error' }}">
                                                                {{ $value ? 'Yes' : 'No' }}
                                                            </span>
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
        @if($brandingOptions && $brandingOptions->headerText)
            {{ $brandingOptions->headerText }} - 
        @else
            Fleet Management System - 
        @endif
        {{ ucfirst(str_replace('_', ' ', $reportType)) }} Report - Page <span class="pagenum"></span>
    </div>
</body>
</html>