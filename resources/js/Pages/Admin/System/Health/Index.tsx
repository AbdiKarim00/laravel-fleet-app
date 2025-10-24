import React, { useState, useEffect } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import {
  SAPCard,
  SAPMetricTile,
  SAPButton,
  SAPBadge,
  SAPAlert,
  SAPTable
} from '@/components/sap';
import ExportButton from '@/components/common/ExportButton';
import { 
    Activity, 
    Database, 
    HardDrive, 
    MemoryStick, 
    Cpu, 
    Shield, 
    Clock, 
    AlertTriangle, 
    CheckCircle, 
    XCircle,
    RefreshCw,
    Download,
    TrendingUp,
    Server,
    Zap,
    Loader2,
    Users
} from 'lucide-react';

interface HealthData {
    overall_status: {
        status: 'healthy' | 'warning' | 'critical';
        checks_passed: number;
        total_checks: number;
        uptime: string;
    };
    database: {
        status: 'healthy' | 'warning' | 'critical';
        response_time_ms: number;
        connections: {
            current: number;
            max: number;
            usage_percent: number;
        };
        size_mb: number;
        last_check: string;
    };
    storage: {
        status: 'healthy' | 'warning' | 'critical';
        disks: Record<string, {
            status: 'healthy' | 'warning' | 'critical';
            total_gb: number;
            used_gb: number;
            free_gb: number;
            usage_percent: number;
        }>;
        last_check: string;
    };
    memory: {
        status: 'healthy' | 'warning' | 'critical';
        limit_mb: number;
        current_mb: number;
        peak_mb: number;
        usage_percent: number;
        last_check: string;
    };
    cache: {
        status: 'healthy' | 'warning' | 'critical';
        response_time_ms: number;
        driver: string;
        working: boolean;
        last_check: string;
    };
    queue: {
        status: 'healthy' | 'warning' | 'critical';
        driver: string;
        pending_jobs: number;
        failed_jobs: number;
        last_check: string;
    };
    services: Record<string, {
        status: 'healthy' | 'warning' | 'critical';
        name?: string;
        version?: string;
        php_version?: string;
        environment?: string;
    }>;
    security: Record<string, {
        status: 'healthy' | 'warning' | 'critical';
        enabled?: boolean;
        secure_cookies?: boolean;
        http_only?: boolean;
        recent_count?: number;
        timeframe?: string;
    }>;
    performance: {
        average_response_time: number;
        requests_per_minute: number;
        error_rate: number;
        active_sessions: number;
    };
    last_updated: string;
}

interface Props {
    healthData: HealthData;
    pageTitle: string;
    breadcrumbs: Array<{ label: string; href: string }>;
}

const StatusIcon = ({ status }: { status: 'healthy' | 'warning' | 'critical' }) => {
    switch (status) {
        case 'healthy':
            return <CheckCircle className="h-5 w-5 text-green-500" />;
        case 'warning':
            return <AlertTriangle className="h-5 w-5 text-yellow-500" />;
        case 'critical':
            return <XCircle className="h-5 w-5 text-red-500" />;
        default:
            return <Activity className="h-5 w-5 text-gray-500" />;
    }
};

const StatusBadge = ({ status }: { status: 'healthy' | 'warning' | 'critical' }) => {
    const getVariant = (status: string) => {
        switch (status) {
            case 'healthy': return 'success';
            case 'warning': return 'warning';
            case 'critical': return 'error';
            default: return 'neutral';
        }
    };

    const getIcon = (status: string) => {
        switch (status) {
            case 'healthy': return <CheckCircle size={12} />;
            case 'warning': return <AlertTriangle size={12} />;
            case 'critical': return <XCircle size={12} />;
            default: return <Activity size={12} />;
        }
    };

    return (
        <SAPBadge variant={getVariant(status)} icon={getIcon(status)}>
            {status.charAt(0).toUpperCase() + status.slice(1)}
        </SAPBadge>
    );
};

export default function SystemHealthIndex({ healthData: initialHealthData, pageTitle, breadcrumbs }: Props) {
    const [healthData, setHealthData] = useState<HealthData>(initialHealthData);
    const [isRefreshing, setIsRefreshing] = useState(false);
    const [autoRefresh, setAutoRefresh] = useState(true);

    // Auto-refresh every 30 seconds
    useEffect(() => {
        if (!autoRefresh) return;

        const interval = setInterval(async () => {
            try {
                const response = await fetch('/admin/system/health/api');
                const data = await response.json();
                if (data.success) {
                    setHealthData(data.data);
                }
            } catch (error) {
                console.error('Failed to refresh health data:', error);
            }
        }, 30000);

        return () => clearInterval(interval);
    }, [autoRefresh]);

    const refreshHealthData = async () => {
        setIsRefreshing(true);
        try {
            const response = await fetch('/admin/system/health/api');
            const data = await response.json();
            if (data.success) {
                setHealthData(data.data);
            }
        } catch (error) {
            console.error('Failed to refresh health data:', error);
        } finally {
            setIsRefreshing(false);
        }
    };



    return (
        <DashboardLayout
            title="System Health Monitor"
            subtitle="Monitor system performance and health metrics"
            breadcrumbs={[
                { label: 'Admin', href: '/admin' },
                { label: 'System', href: '/admin/system' },
                { label: 'Health Monitor' }
            ]}
            actions={
                <>
                    <SAPButton
                        variant={autoRefresh ? "primary" : "secondary"}
                        onClick={() => setAutoRefresh(!autoRefresh)}
                        icon={<Activity size={16} />}
                    >
                        Auto Refresh {autoRefresh ? 'On' : 'Off'}
                    </SAPButton>
                    <SAPButton
                        variant="secondary"
                        onClick={refreshHealthData}
                        disabled={isRefreshing}
                        icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
                    >
                        {isRefreshing ? 'Refreshing...' : 'Refresh'}
                    </SAPButton>
                    <ExportButton
                        reportType="System Health"
                        exportEndpoint="/admin/system/health/export"
                        availableSections={[
                            {
                                key: 'system_status',
                                label: 'System Overview',
                                description: 'Overall system status and health checks'
                            },
                            {
                                key: 'database',
                                label: 'Database Health',
                                description: 'Database connections, response times, and metrics'
                            },
                            {
                                key: 'memory',
                                label: 'Memory Usage',
                                description: 'Memory consumption and utilization statistics'
                            },
                            {
                                key: 'cache',
                                label: 'Cache Status',
                                description: 'Cache system performance and status'
                            },
                            {
                                key: 'storage',
                                label: 'Storage Information',
                                description: 'Disk usage and storage metrics'
                            },
                            {
                                key: 'performance',
                                label: 'Performance Metrics',
                                description: 'Response times and performance statistics'
                            }
                        ]}
                        availableFilters={[
                            {
                                key: 'include_diagnostics',
                                label: 'Include Diagnostics',
                                options: [
                                    { value: 'true', label: 'Yes' },
                                    { value: 'false', label: 'No' }
                                ]
                            }
                        ]}
                        variant="secondary"
                    >
                        Export Report
                    </ExportButton>
                </>
            }
        >
            <Head title={pageTitle} />

            {/* System Health Overview Metrics */}
            <div className="sap-metrics-grid">
                <SAPMetricTile
                    title="System Status"
                    value={healthData.overall_status.status.charAt(0).toUpperCase() + healthData.overall_status.status.slice(1)}
                    icon={healthData.overall_status.status === 'healthy' ? <CheckCircle size={16} /> : 
                          healthData.overall_status.status === 'warning' ? <AlertTriangle size={16} /> : <XCircle size={16} />}
                    variant={healthData.overall_status.status === 'healthy' ? 'success' : 
                            healthData.overall_status.status === 'warning' ? 'warning' : 'error'}
                />
                
                <SAPMetricTile
                    title="Health Checks"
                    value={`${healthData.overall_status.checks_passed}/${healthData.overall_status.total_checks}`}
                    icon={<Shield size={16} />}
                    variant={healthData.overall_status.checks_passed === healthData.overall_status.total_checks ? 'success' : 'warning'}
                    change={{
                        value: `${Math.round((healthData.overall_status.checks_passed / healthData.overall_status.total_checks) * 100)}% passed`,
                        trend: 'neutral'
                    }}
                />
                
                <SAPMetricTile
                    title="System Uptime"
                    value={healthData.overall_status.uptime}
                    icon={<Clock size={16} />}
                    variant="info"
                />
                
                <SAPMetricTile
                    title="Active Sessions"
                    value={healthData.performance.active_sessions}
                    icon={<Users size={16} />}
                    variant="accent"
                />
            </div>

            {/* System Status Alert */}
            {healthData.overall_status.status !== 'healthy' && (
                <SAPAlert
                    variant={healthData.overall_status.status === 'warning' ? 'warning' : 'error'}
                    title={`System Status: ${healthData.overall_status.status.charAt(0).toUpperCase() + healthData.overall_status.status.slice(1)}`}
                    icon={healthData.overall_status.status === 'warning' ? <AlertTriangle size={16} /> : <XCircle size={16} />}
                >
                    {healthData.overall_status.status === 'warning' 
                        ? 'Some system components require attention. Please review the details below.'
                        : 'Critical system issues detected. Immediate action required.'}
                </SAPAlert>
            )}

            {/* System Components Health */}
            <div className="sap-metrics-grid">
                {/* Database Health */}
                <SAPCard
                    title="Database Health"
                    subtitle={`Response time: ${healthData.database.response_time_ms}ms`}
                >
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 'var(--sap-space-md)' }}>
                        <StatusBadge status={healthData.database.status} />
                        <Database size={24} style={{ color: 'var(--auth-primary)' }} />
                    </div>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                        {healthData.database.connections && (
                            <>
                                <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)' }}>
                                    <span>Connections:</span>
                                    <span style={{ fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)' }}>
                                        {healthData.database.connections.current}/{healthData.database.connections.max}
                                    </span>
                                </div>
                                <div style={{ 
                                    height: '8px', 
                                    backgroundColor: 'var(--auth-gray-200)', 
                                    borderRadius: '4px',
                                    overflow: 'hidden'
                                }}>
                                    <div style={{ 
                                        height: '100%', 
                                        width: `${healthData.database.connections.usage_percent}%`,
                                        backgroundColor: healthData.database.connections.usage_percent > 80 ? 'var(--auth-error)' : 'var(--auth-success)',
                                        transition: 'width 0.3s ease'
                                    }} />
                                </div>
                            </>
                        )}
                        <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)' }}>
                            <span>Size:</span>
                            <span style={{ fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)' }}>
                                {healthData.database.size_mb || 'N/A'} MB
                            </span>
                        </div>
                    </div>
                </SAPCard>

                {/* Memory Health */}
                <SAPCard
                    title="Memory Usage"
                    subtitle={`${healthData.memory.usage_percent.toFixed(1)}% utilized`}
                >
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 'var(--sap-space-md)' }}>
                        <StatusBadge status={healthData.memory.status} />
                        <MemoryStick size={24} style={{ color: 'var(--auth-primary)' }} />
                    </div>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)' }}>
                            <span>Current:</span>
                            <span style={{ fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)' }}>
                                {healthData.memory.current_mb} MB
                            </span>
                        </div>
                        <div style={{ 
                            height: '8px', 
                            backgroundColor: 'var(--auth-gray-200)', 
                            borderRadius: '4px',
                            overflow: 'hidden'
                        }}>
                            <div style={{ 
                                height: '100%', 
                                width: `${healthData.memory.usage_percent}%`,
                                backgroundColor: healthData.memory.usage_percent > 80 ? 'var(--auth-error)' : 
                                               healthData.memory.usage_percent > 60 ? 'var(--auth-warning)' : 'var(--auth-success)',
                                transition: 'width 0.3s ease'
                            }} />
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)' }}>
                            <span>Limit:</span>
                            <span style={{ fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)' }}>
                                {healthData.memory.limit_mb} MB
                            </span>
                        </div>
                    </div>
                </SAPCard>

                {/* Cache Health */}
                <SAPCard
                    title="Cache System"
                    subtitle={`${healthData.cache.driver} - ${healthData.cache.response_time_ms}ms`}
                >
                    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 'var(--sap-space-md)' }}>
                        <StatusBadge status={healthData.cache.status} />
                        <Zap size={24} style={{ color: 'var(--auth-primary)' }} />
                    </div>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)' }}>
                            <span>Driver:</span>
                            <span style={{ fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)' }}>
                                {healthData.cache.driver}
                            </span>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)' }}>
                            <span>Status:</span>
                            <SAPBadge variant={healthData.cache.working ? 'success' : 'error'}>
                                {healthData.cache.working ? 'Working' : 'Failed'}
                            </SAPBadge>
                        </div>
                    </div>
                </SAPCard>
            </div>

            {/* System Information */}
            <SAPCard
                title="System Information"
                subtitle={`Last updated: ${new Date(healthData.last_updated).toLocaleString()}`}
            >
                <div style={{ 
                    display: 'grid', 
                    gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
                    gap: 'var(--sap-space-lg)',
                    fontSize: 'var(--sap-font-body)',
                    color: 'var(--auth-gray-700)'
                }}>
                    <div>
                        <div style={{ fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)', marginBottom: 'var(--sap-space-xs)' }}>
                            Performance
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 'var(--sap-space-xs)' }}>
                            <span>Response Time:</span>
                            <span style={{ fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)' }}>
                                {healthData.performance.response_time_ms}ms
                            </span>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 'var(--sap-space-xs)' }}>
                            <span>Error Rate:</span>
                            <span style={{ fontWeight: 'var(--auth-font-medium)', color: healthData.performance.error_rate > 5 ? 'var(--auth-error)' : 'var(--auth-gray-900)' }}>
                                {healthData.performance.error_rate}%
                            </span>
                        </div>
                    </div>
                    
                    <div>
                        <div style={{ fontWeight: 'var(--auth-font-semibold)', color: 'var(--auth-gray-900)', marginBottom: 'var(--sap-space-xs)' }}>
                            Storage
                        </div>
                        {healthData.storage.disks && Object.entries(healthData.storage.disks).map(([disk, data]: [string, any]) => (
                            <div key={disk} style={{ marginBottom: 'var(--sap-space-sm)' }}>
                                <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 'var(--sap-space-xs)' }}>
                                    <span>{disk}:</span>
                                    <span style={{ fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-900)' }}>
                                        {data.used_gb}GB / {data.total_gb}GB
                                    </span>
                                </div>
                                <div style={{ 
                                    height: '6px', 
                                    backgroundColor: 'var(--auth-gray-200)', 
                                    borderRadius: '3px',
                                    overflow: 'hidden'
                                }}>
                                    <div style={{ 
                                        height: '100%', 
                                        width: `${data.usage_percent}%`,
                                        backgroundColor: data.usage_percent > 80 ? 'var(--auth-error)' : 
                                                       data.usage_percent > 60 ? 'var(--auth-warning)' : 'var(--auth-success)',
                                        transition: 'width 0.3s ease'
                                    }} />
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </SAPCard>
        </DashboardLayout>
    );
}
                            {/* Storage Health */}
