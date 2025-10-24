<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;

class ReportExport implements WithMultipleSheets
{
    protected array $data;
    protected string $reportType;
    protected array $options;

    public function __construct(array $data, string $reportType, array $options = [])
    {
        $this->data = $data;
        $this->reportType = $reportType;
        $this->options = $options;
    }

    public function sheets(): array
    {
        $sheets = [];

        switch ($this->reportType) {
            case 'performance':
                $sheets[] = new PerformanceReportSheet($this->data, $this->options);
                break;
            case 'usage':
                $sheets[] = new UsageReportSheet($this->data, $this->options);
                break;
            case 'errors':
                $sheets[] = new ErrorReportSheet($this->data, $this->options);
                break;
            case 'security':
                $sheets[] = new SecurityReportSheet($this->data, $this->options);
                break;
            default:
                $sheets[] = new GenericReportSheet($this->data, $this->reportType, $this->options);
        }

        return $sheets;
    }
}

class PerformanceReportSheet implements FromArray, WithHeadings, WithStyles, WithTitle
{
    protected array $data;
    protected array $options;

    public function __construct(array $data, array $options = [])
    {
        $this->data = $data;
        $this->options = $options;
    }

    public function array(): array
    {
        $rows = [];

        // Response Times Section
        if (isset($this->data['response_times'])) {
            $rows[] = ['Response Times', '', '', ''];
            $rows[] = ['Metric', 'Current (ms)', '24h Average (ms)', 'Status'];
            $rows[] = [
                'Database',
                $this->data['response_times']['current']['database_ms'] ?? 0,
                $this->data['response_times']['averages']['database_24h'] ?? 0,
                $this->data['response_times']['status'] ?? 'Unknown'
            ];
            $rows[] = [
                'Cache',
                $this->data['response_times']['current']['cache_ms'] ?? 0,
                $this->data['response_times']['averages']['cache_24h'] ?? 0,
                ''
            ];
            $rows[] = [
                'API',
                $this->data['response_times']['current']['api_ms'] ?? 0,
                $this->data['response_times']['averages']['api_24h'] ?? 0,
                ''
            ];
            $rows[] = ['', '', '', ''];
        }

        // Database Performance Section
        if (isset($this->data['database_performance'])) {
            $db = $this->data['database_performance'];
            $rows[] = ['Database Performance', '', '', ''];
            $rows[] = ['Metric', 'Value', 'Unit', 'Status'];
            $rows[] = ['Performance Score', $db['performance_score'] ?? 0, 'Points', ''];
            $rows[] = ['Current Connections', $db['connection_pool']['current'] ?? 0, 'Connections', ''];
            $rows[] = ['Max Connections', $db['connection_pool']['max'] ?? 0, 'Connections', ''];
            $rows[] = ['Connection Usage', $db['connection_pool']['usage_percent'] ?? 0, '%', ''];
            $rows[] = ['Database Size', $db['database_size']['total_mb'] ?? 0, 'MB', ''];
            $rows[] = ['', '', '', ''];
        }

        // Memory Usage Section
        if (isset($this->data['memory_usage'])) {
            $mem = $this->data['memory_usage'];
            $rows[] = ['Memory Usage', '', '', ''];
            $rows[] = ['Metric', 'Value', 'Unit', 'Status'];
            $rows[] = ['Used Memory', round(($mem['current']['used_bytes'] ?? 0) / (1024 * 1024), 2), 'MB', $mem['status'] ?? ''];
            $rows[] = ['Memory Limit', round(($mem['current']['limit_bytes'] ?? 0) / (1024 * 1024), 2), 'MB', ''];
            $rows[] = ['Usage Percentage', $mem['current']['usage_percent'] ?? 0, '%', ''];
            $rows[] = ['Peak Memory', round(($mem['current']['peak_bytes'] ?? 0) / (1024 * 1024), 2), 'MB', ''];
            $rows[] = ['', '', '', ''];
        }

        // CPU Utilization Section
        if (isset($this->data['cpu_utilization'])) {
            $cpu = $this->data['cpu_utilization'];
            $rows[] = ['CPU Utilization', '', '', ''];
            $rows[] = ['Metric', 'Value', 'Unit', 'Status'];
            $rows[] = ['CPU Usage', $cpu['current']['usage_percent'] ?? 0, '%', $cpu['status'] ?? ''];
            $rows[] = ['CPU Cores', $cpu['current']['cores'] ?? 0, 'Cores', ''];
            $rows[] = ['Load Average (1min)', $cpu['current']['load_average']['1min'] ?? 0, '', ''];
            $rows[] = ['Load Average (5min)', $cpu['current']['load_average']['5min'] ?? 0, '', ''];
            $rows[] = ['Load Average (15min)', $cpu['current']['load_average']['15min'] ?? 0, '', ''];
        }

        return $rows;
    }

    public function headings(): array
    {
        return ['Performance Report - ' . now()->format('Y-m-d H:i:s')];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E8F5E8']],
            ],
            'A:D' => [
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
            ],
        ];
    }

    public function title(): string
    {
        return 'Performance Report';
    }
}

class UsageReportSheet implements FromArray, WithHeadings, WithStyles, WithTitle
{
    protected array $data;
    protected array $options;

    public function __construct(array $data, array $options = [])
    {
        $this->data = $data;
        $this->options = $options;
    }

    public function array(): array
    {
        $rows = [];

        // User Activity Section
        if (isset($this->data['user_activity'])) {
            $activity = $this->data['user_activity'];
            $rows[] = ['User Activity', '', '', ''];
            $rows[] = ['Metric', 'Count', 'Percentage', 'Period'];
            $rows[] = ['Active Today', $activity['active_today'] ?? 0, '', 'Today'];
            $rows[] = ['Active This Week', $activity['active_this_week'] ?? 0, '', 'This Week'];
            $rows[] = ['Active This Month', $activity['active_this_month'] ?? 0, '', 'This Month'];
            $rows[] = ['Total Users', $activity['total_users'] ?? 0, '', 'All Time'];
            $rows[] = ['Activity Rate', '', $activity['activity_rate'] ?? 0 . '%', 'Today'];
            $rows[] = ['', '', '', ''];
        }

        // Session Analytics Section
        if (isset($this->data['session_analytics'])) {
            $sessions = $this->data['session_analytics'];
            $rows[] = ['Session Analytics', '', '', ''];
            $rows[] = ['Metric', 'Count', 'Duration', 'Peak Hour'];
            $rows[] = ['Active Sessions', $sessions['active_sessions'] ?? 0, '', ''];
            $rows[] = ['Sessions Today', $sessions['sessions_today'] ?? 0, '', ''];
            $rows[] = ['Avg Session Duration', '', $sessions['avg_session_duration'] ?? 0 . ' min', ''];
            $rows[] = ['Peak Activity Hour', '', '', $sessions['peak_hour'] ?? 0 . ':00'];
            $rows[] = ['', '', '', ''];
        }

        // Feature Usage Section
        if (isset($this->data['feature_usage'])) {
            $features = $this->data['feature_usage'];
            $rows[] = ['Feature Usage', '', '', ''];
            $rows[] = ['Feature', 'Usage Count', 'Percentage', 'Status'];
            
            $totalInteractions = $features['total_feature_interactions'] ?? 1;
            foreach ($features['feature_usage'] ?? [] as $feature => $count) {
                $percentage = round(($count / $totalInteractions) * 100, 2);
                $rows[] = [ucfirst(str_replace('_', ' ', $feature)), $count, $percentage . '%', ''];
            }
            
            $rows[] = ['Most Used Feature', $features['most_used_feature'] ?? 'N/A', '', ''];
        }

        return $rows;
    }

    public function headings(): array
    {
        return ['Usage Analytics Report - ' . now()->format('Y-m-d H:i:s')];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E8F5E8']],
            ],
        ];
    }

    public function title(): string
    {
        return 'Usage Analytics';
    }
}

class ErrorReportSheet implements FromArray, WithHeadings, WithStyles, WithTitle
{
    protected array $data;
    protected array $options;

    public function __construct(array $data, array $options = [])
    {
        $this->data = $data;
        $this->options = $options;
    }

    public function array(): array
    {
        $rows = [];

        // Error Summary Section
        if (isset($this->data['error_summary'])) {
            $summary = $this->data['error_summary'];
            $rows[] = ['Error Summary', '', '', ''];
            $rows[] = ['Metric', 'Count', 'Rate', 'Period'];
            $rows[] = ['Total Errors', $summary['total_errors'] ?? 0, '', 'All Time'];
            $rows[] = ['Recent Errors', $summary['recent_errors'] ?? 0, '', 'Last 7 Days'];
            $rows[] = ['Security Events', $summary['security_events'] ?? 0, '', 'Last 7 Days'];
            $rows[] = ['Critical Errors', $summary['critical_errors'] ?? 0, '', 'Last 7 Days'];
            $rows[] = ['Error Rate', '', $summary['error_rate'] ?? 0 . '%', 'Last 7 Days'];
            $rows[] = ['', '', '', ''];
        }

        // Recent Errors Section
        if (isset($this->data['recent_errors'])) {
            $rows[] = ['Recent Errors', '', '', ''];
            $rows[] = ['Timestamp', 'Error Type', 'Message', 'Severity'];
            
            foreach ($this->data['recent_errors'] as $error) {
                $rows[] = [
                    $error['created_at'] ?? '',
                    $error['type'] ?? '',
                    substr($error['message'] ?? '', 0, 100) . '...',
                    $error['severity'] ?? ''
                ];
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return ['Error Report - ' . now()->format('Y-m-d H:i:s')];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFE8E8']],
            ],
        ];
    }

    public function title(): string
    {
        return 'Error Report';
    }
}

class SecurityReportSheet implements FromArray, WithHeadings, WithStyles, WithTitle
{
    protected array $data;
    protected array $options;

    public function __construct(array $data, array $options = [])
    {
        $this->data = $data;
        $this->options = $options;
    }

    public function array(): array
    {
        $rows = [];

        // Security Events Section
        if (isset($this->data['security_events'])) {
            $rows[] = ['Security Events', '', '', ''];
            $rows[] = ['Event Type', 'Count', 'Last Occurrence', 'Severity'];
            
            foreach ($this->data['security_events'] as $event) {
                $rows[] = [
                    $event['event_type'] ?? '',
                    $event['count'] ?? 0,
                    $event['last_occurrence'] ?? '',
                    $event['severity'] ?? ''
                ];
            }
            $rows[] = ['', '', '', ''];
        }

        // Failed Logins Section
        if (isset($this->data['failed_logins'])) {
            $logins = $this->data['failed_logins'];
            $rows[] = ['Failed Login Analysis', '', '', ''];
            $rows[] = ['Metric', 'Count', 'Rate', 'Period'];
            $rows[] = ['Total Failed Logins', $logins['total'] ?? 0, '', 'Last 30 Days'];
            $rows[] = ['Unique IP Addresses', $logins['unique_ips'] ?? 0, '', 'Last 30 Days'];
            $rows[] = ['Blocked IPs', $logins['blocked_ips'] ?? 0, '', 'Currently'];
            $rows[] = ['Success Rate', '', $logins['success_rate'] ?? 0 . '%', 'Last 30 Days'];
        }

        return $rows;
    }

    public function headings(): array
    {
        return ['Security Report - ' . now()->format('Y-m-d H:i:s')];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFF3E0']],
            ],
        ];
    }

    public function title(): string
    {
        return 'Security Report';
    }
}

class GenericReportSheet implements FromArray, WithHeadings, WithStyles, WithTitle
{
    protected array $data;
    protected string $reportType;
    protected array $options;

    public function __construct(array $data, string $reportType, array $options = [])
    {
        $this->data = $data;
        $this->reportType = $reportType;
        $this->options = $options;
    }

    public function array(): array
    {
        return $this->flattenArray($this->data);
    }

    private function flattenArray(array $array, string $prefix = ''): array
    {
        $result = [];
        
        foreach ($array as $key => $value) {
            $newKey = $prefix ? $prefix . '.' . $key : $key;
            
            if (is_array($value)) {
                $result = array_merge($result, $this->flattenArray($value, $newKey));
            } else {
                $result[] = [$newKey, $value];
            }
        }
        
        return $result;
    }

    public function headings(): array
    {
        return ['Key', 'Value'];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F0F0F0']],
            ],
        ];
    }

    public function title(): string
    {
        return ucfirst($this->reportType) . ' Report';
    }
}