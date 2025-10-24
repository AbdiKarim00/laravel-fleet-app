<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Service Providers Export</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #0070F3;
            padding-bottom: 20px;
        }
        
        .header h1 {
            color: #0070F3;
            margin: 0;
            font-size: 24px;
        }
        
        .header .subtitle {
            color: #666;
            margin: 5px 0;
            font-size: 14px;
        }
        
        .header .meta {
            color: #999;
            font-size: 11px;
            margin-top: 10px;
        }
        
        .summary {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #0070F3;
        }
        
        .summary h3 {
            margin: 0 0 10px 0;
            color: #0070F3;
            font-size: 16px;
        }
        
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }
        
        .summary-item {
            text-align: center;
        }
        
        .summary-value {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            display: block;
        }
        
        .summary-label {
            font-size: 11px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table-container {
            margin-top: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 10px;
        }
        
        th {
            background-color: #0070F3;
            color: white;
            padding: 8px 6px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #0070F3;
        }
        
        td {
            padding: 6px;
            border: 1px solid #ddd;
            vertical-align: top;
        }
        
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        tr:hover {
            background-color: #e3f2fd;
        }
        
        .status-active {
            color: #28a745;
            font-weight: bold;
        }
        
        .status-inactive {
            color: #dc3545;
            font-weight: bold;
        }
        
        .rating {
            color: #ffc107;
            font-weight: bold;
        }
        
        .currency {
            text-align: right;
            font-weight: bold;
            color: #28a745;
        }
        
        .number {
            text-align: center;
            font-weight: bold;
        }
        
        .services {
            font-size: 9px;
            line-height: 1.2;
        }
        
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            color: #666;
            font-size: 10px;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        @media print {
            body {
                margin: 0;
                padding: 15px;
            }
            
            .header {
                margin-bottom: 20px;
            }
            
            table {
                font-size: 9px;
            }
            
            th, td {
                padding: 4px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1>Service Providers Export</h1>
        <div class="subtitle">Fleet Management System</div>
        <div class="meta">
            Generated on {{ $generatedAt->format('F j, Y \a\t g:i A') }}
            @if($export->user)
                by {{ $export->user->name }}
            @endif
        </div>
    </div>

    <!-- Summary Statistics -->
    <div class="summary">
        <h3>Export Summary</h3>
        <div class="summary-grid">
            <div class="summary-item">
                <span class="summary-value">{{ $providers->count() }}</span>
                <span class="summary-label">Total Providers</span>
            </div>
            <div class="summary-item">
                <span class="summary-value">{{ $providers->where('status', 'active')->count() }}</span>
                <span class="summary-label">Active Providers</span>
            </div>
            <div class="summary-item">
                <span class="summary-value">{{ $providers->sum('total_jobs') }}</span>
                <span class="summary-label">Total Jobs</span>
            </div>
            <div class="summary-item">
                <span class="summary-value">KES {{ number_format($providers->sum('total_spent'), 0) }}</span>
                <span class="summary-label">Total Spending</span>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    @foreach($columns as $key => $label)
                        <th>{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($providers as $index => $provider)
                    <tr>
                        @foreach($columns as $key => $label)
                            <td class="{{ $this->getCellClass($key, $provider) }}">
                                {{ $this->getProviderFieldValue($provider, $key) }}
                            </td>
                        @endforeach
                    </tr>
                    
                    {{-- Page break every 25 rows --}}
                    @if(($index + 1) % 25 === 0 && !$loop->last)
                        </tbody>
                        </table>
                        <div class="page-break"></div>
                        <table>
                            <thead>
                                <tr>
                                    @foreach($columns as $key => $label)
                                        <th>{{ $label }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>
            This report contains {{ $providers->count() }} service provider records.
            <br>
            Generated by Fleet Management System on {{ $generatedAt->format('Y-m-d H:i:s') }}
        </p>
    </div>

    @php
        function getProviderFieldValue($provider, $field) {
            switch ($field) {
                case 'name':
                    return $provider->name ?? '';
                case 'contact_person':
                    return $provider->contact_person ?? '';
                case 'phone':
                    return $provider->phone ?? '';
                case 'email':
                    return $provider->email ?? '';
                case 'location':
                    return $provider->location ?? '';
                case 'address':
                    return $provider->address ?? '';
                case 'status':
                    return $provider->status_label ?? '';
                case 'services_offered':
                    return implode(', ', $provider->services_offered_labels ?? []);
                case 'average_rating':
                    return $provider->average_rating ? number_format($provider->average_rating, 1) . ' ⭐' : 'N/A';
                case 'total_jobs':
                    return (string) ($provider->total_jobs ?? 0);
                case 'total_spent':
                    return 'KES ' . number_format($provider->total_spent ?? 0, 0);
                case 'active_work_orders':
                    return (string) $provider->activeWorkOrders()->count();
                case 'completed_work_orders':
                    return (string) $provider->completedWorkOrders()->count();
                case 'documents_count':
                    return (string) $provider->documents()->count();
                case 'created_by':
                    return $provider->createdBy->name ?? 'N/A';
                case 'created_at':
                    return $provider->created_at->format('Y-m-d');
                case 'updated_at':
                    return $provider->updated_at->format('Y-m-d');
                case 'monthly_spending':
                    return 'KES ' . number_format($provider->getMonthlySpending(), 0);
                case 'needs_review':
                    return $provider->needsPerformanceReview() ? 'Yes' : 'No';
                default:
                    return '';
            }
        }

        function getCellClass($field, $provider) {
            switch ($field) {
                case 'status':
                    return $provider->status === 'active' ? 'status-active' : 'status-inactive';
                case 'average_rating':
                    return 'rating';
                case 'total_spent':
                case 'monthly_spending':
                    return 'currency';
                case 'total_jobs':
                case 'active_work_orders':
                case 'completed_work_orders':
                case 'documents_count':
                    return 'number';
                case 'services_offered':
                    return 'services';
                default:
                    return '';
            }
        }
    @endphp
</body>
</html>