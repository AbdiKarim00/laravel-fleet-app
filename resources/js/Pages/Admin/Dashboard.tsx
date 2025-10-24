import React, { useState, useEffect } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import axios from 'axios';
import { SAPCard, SAPButton, SAPBadge, SAPAlert } from '@/components/sap';
import {
  Users,
  UserPlus,
  Shield,
  Activity,
  Server,
  Database,
  HardDrive,
  MemoryStick,
  AlertTriangle,
  CheckCircle,
  Settings,
  RefreshCw,
  Loader2,
  Eye,
  TrendingUp,
  Palette,
  BarChart3,
  Globe,
  Lock,
  Zap,
  Wallet,
} from 'lucide-react';

// Interactive Chart Components
const DonutChart = ({
  value,
  max,
  size = 120,
  strokeWidth = 12,
  color = 'var(--auth-primary)',
  backgroundColor = '#e5e7eb', // Default grey for no data
  label,
  centerText,
  onClick,
  hasData = true,
}: {
  value: number;
  max: number;
  size?: number;
  strokeWidth?: number;
  color?: string;
  backgroundColor?: string;
  label: string;
  centerText: string;
  onClick?: () => void;
  hasData?: boolean;
}) => {
  const [isHovered, setIsHovered] = useState(false);

  // Handle edge cases to prevent NaN
  const safeValue = isNaN(value) ? 0 : Math.max(0, value);
  const safeMax = isNaN(max) || max <= 0 ? 1 : max;
  const percentage = Math.min((safeValue / safeMax) * 100, 100);

  // Use grey color scheme when no data
  const displayColor = hasData && safeValue > 0 ? color : '#9ca3af';
  const displayBackgroundColor = hasData && safeValue > 0 ? backgroundColor : '#e5e7eb';

  const radius = (size - strokeWidth) / 2;
  const circumference = 2 * Math.PI * radius;
  const strokeDasharray = circumference;
  const strokeDashoffset = circumference - (percentage / 100) * circumference;

  return (
    <div
      style={{
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        cursor: onClick ? 'pointer' : 'default',
        transition: 'transform 0.2s ease',
        transform: isHovered ? 'scale(1.05)' : 'scale(1)',
      }}
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      onClick={onClick}
    >
      <div style={{ position: 'relative', marginBottom: 'var(--sap-space-sm)' }}>
        <svg width={size} height={size} style={{ transform: 'rotate(-90deg)' }}>
          <circle
            cx={size / 2}
            cy={size / 2}
            r={radius}
            fill='none'
            stroke={displayBackgroundColor}
            strokeWidth={strokeWidth}
          />
          <circle
            cx={size / 2}
            cy={size / 2}
            r={radius}
            fill='none'
            stroke={displayColor}
            strokeWidth={strokeWidth}
            strokeDasharray={strokeDasharray}
            strokeDashoffset={strokeDashoffset}
            strokeLinecap='round'
            style={{
              transition: 'stroke-dashoffset 0.5s ease-in-out',
              filter: isHovered ? 'drop-shadow(0 0 8px rgba(0,0,0,0.2))' : 'none',
            }}
          />
        </svg>
        <div
          style={{
            position: 'absolute',
            top: '50%',
            left: '50%',
            transform: 'translate(-50%, -50%)',
            textAlign: 'center',
          }}
        >
          <div
            style={{
              fontSize: 'var(--sap-font-header-3)',
              fontWeight: 'var(--auth-font-bold)',
              color: hasData && safeValue > 0 ? 'var(--auth-gray-900)' : '#6b7280',
            }}
          >
            {centerText || '0'}
          </div>
          <div
            style={{
              fontSize: 'var(--sap-font-caption)',
              color: hasData && safeValue > 0 ? 'var(--auth-gray-600)' : '#9ca3af',
            }}
          >
            {isNaN(percentage) ? '0' : percentage.toFixed(0)}%
          </div>
        </div>
      </div>
      <div
        style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: 'var(--auth-gray-900)',
          textAlign: 'center',
        }}
      >
        {label}
      </div>
    </div>
  );
};

const LineChart = ({
  data,
  width = 300,
  height = 120,
  color = 'var(--auth-primary)',
  label,
}: {
  data: number[];
  width?: number;
  height?: number;
  color?: string;
  label: string;
}) => {
  const [hoveredPoint, setHoveredPoint] = useState<number | null>(null);

  // Handle edge cases and filter out invalid data
  const safeData = data.filter(d => !isNaN(d) && isFinite(d));
  if (safeData.length === 0) {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
        <div
          style={{
            fontSize: 'var(--sap-font-body)',
            fontWeight: 'var(--auth-font-semibold)',
            color: 'var(--auth-gray-900)',
            marginBottom: 'var(--sap-space-sm)',
          }}
        >
          {label}
        </div>
        <div
          style={{
            width: width,
            height: height,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            backgroundColor: 'var(--sap-background-2)',
            borderRadius: 'var(--sap-border-radius)',
            color: 'var(--auth-gray-600)',
            fontSize: 'var(--sap-font-body)',
          }}
        >
          No data available
        </div>
      </div>
    );
  }

  const max = Math.max(...safeData);
  const min = Math.min(...safeData);
  const range = max - min || 1;

  const points = safeData.map((value, index) => {
    const x = (index / (safeData.length - 1)) * (width - 40) + 20;
    const y = height - 20 - ((value - min) / range) * (height - 40);
    return { x, y, value };
  });

  const pathData = points
    .map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x} ${point.y}`)
    .join(' ');

  return (
    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
      <div
        style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: 'var(--auth-gray-900)',
          marginBottom: 'var(--sap-space-sm)',
        }}
      >
        {label}
      </div>
      <svg
        width={width}
        height={height}
        style={{
          overflow: 'visible',
          backgroundColor: 'white',
          borderRadius: 'var(--sap-border-radius)',
        }}
      >
        <defs>
          <pattern id='grid' width='40' height='20' patternUnits='userSpaceOnUse'>
            <path
              d='M 40 0 L 0 0 0 20'
              fill='none'
              stroke='var(--sap-border-color)'
              strokeWidth='0.5'
              opacity='0.2'
            />
          </pattern>
        </defs>
        <rect width={width} height={height} fill='white' />
        <rect width={width} height={height} fill='url(#grid)' />

        <path
          d={`${pathData} L ${points[points.length - 1].x} ${height - 20} L 20 ${height - 20} Z`}
          fill={color}
          fillOpacity='0.1'
        />

        <path
          d={pathData}
          fill='none'
          stroke={color}
          strokeWidth='3'
          strokeLinecap='round'
          strokeLinejoin='round'
        />

        {points.map((point, index) => (
          <circle
            key={index}
            cx={point.x}
            cy={point.y}
            r={hoveredPoint === index ? 6 : 4}
            fill={color}
            stroke='white'
            strokeWidth='2'
            style={{ cursor: 'pointer', transition: 'r 0.2s ease' }}
            onMouseEnter={() => setHoveredPoint(index)}
            onMouseLeave={() => setHoveredPoint(null)}
          />
        ))}

        {hoveredPoint !== null && (
          <g>
            <rect
              x={points[hoveredPoint].x - 20}
              y={points[hoveredPoint].y - 35}
              width='40'
              height='25'
              fill='var(--auth-gray-900)'
              rx='4'
              opacity='0.9'
            />
            <text
              x={points[hoveredPoint].x}
              y={points[hoveredPoint].y - 18}
              textAnchor='middle'
              fill='white'
              fontSize='12'
              fontWeight='bold'
            >
              {points[hoveredPoint].value}
            </text>
          </g>
        )}
      </svg>
    </div>
  );
};

const BarChart = ({
  data,
  width = 300,
  height = 120,
  colors = ['var(--sap-success)', 'var(--sap-warning)', 'var(--sap-error)'],
  label,
}: {
  data: number[];
  width?: number;
  height?: number;
  colors?: string[];
  label: string;
}) => {
  const [hoveredBar, setHoveredBar] = useState<number | null>(null);

  // Handle edge cases and filter out invalid data
  const safeData = data.filter(d => !isNaN(d) && isFinite(d));
  if (safeData.length === 0) {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
        <div
          style={{
            fontSize: 'var(--sap-font-body)',
            fontWeight: 'var(--auth-font-semibold)',
            color: 'var(--auth-gray-900)',
            marginBottom: 'var(--sap-space-sm)',
          }}
        >
          {label}
        </div>
        <div
          style={{
            width: width,
            height: height,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            backgroundColor: 'var(--sap-background-2)',
            borderRadius: 'var(--sap-border-radius)',
            color: 'var(--auth-gray-600)',
            fontSize: 'var(--sap-font-body)',
          }}
        >
          No data available
        </div>
      </div>
    );
  }

  const max = Math.max(...safeData) || 1;
  const barWidth = (width - 40) / safeData.length - 4;

  return (
    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
      <div
        style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: 'var(--auth-gray-900)',
          marginBottom: 'var(--sap-space-sm)',
        }}
      >
        {label}
      </div>
      <svg
        width={width}
        height={height}
        style={{ backgroundColor: 'white', borderRadius: 'var(--sap-border-radius)' }}
      >
        <rect width={width} height={height} fill='white' />
        {safeData.map((value, index) => {
          const barHeight = (value / max) * (height - 40);
          const x = 20 + index * (barWidth + 4);
          const y = height - 20 - barHeight;
          const color = colors[index % colors.length];

          return (
            <g key={index}>
              <rect
                x={x}
                y={y}
                width={barWidth}
                height={barHeight}
                fill={color}
                rx='2'
                style={{
                  cursor: 'pointer',
                  opacity: hoveredBar === index ? 0.8 : 1,
                  transition: 'opacity 0.2s ease',
                }}
                onMouseEnter={() => setHoveredBar(index)}
                onMouseLeave={() => setHoveredBar(null)}
              />
              {hoveredBar === index && (
                <>
                  <rect
                    x={x + barWidth / 2 - 15}
                    y={y - 25}
                    width='30'
                    height='20'
                    fill='var(--auth-gray-900)'
                    rx='4'
                    opacity='0.9'
                  />
                  <text
                    x={x + barWidth / 2}
                    y={y - 10}
                    textAnchor='middle'
                    fill='white'
                    fontSize='12'
                    fontWeight='bold'
                  >
                    {value}
                  </text>
                </>
              )}
            </g>
          );
        })}
      </svg>
    </div>
  );
};

const StatusTile = ({
  status,
  label,
  icon,
  onClick,
}: {
  status: 'healthy' | 'warning' | 'error';
  label: string;
  icon: React.ReactNode;
  onClick?: () => void;
}) => {
  const [isHovered, setIsHovered] = useState(false);

  const getColor = () => {
    switch (status) {
      case 'healthy':
        return '#0d7c47'; // Deep forest green - trust, stability, growth
      case 'warning':
        return '#b45309'; // Deep amber - caution, attention, energy
      case 'error':
        return '#b91c1c'; // Deep crimson - urgency, importance, action
    }
  };

  const getBackgroundColor = () => {
    switch (status) {
      case 'healthy':
        return '#f0fdf4'; // Light green background - calm, reassuring
      case 'warning':
        return '#fef3c7'; // Light amber background - alerting but not alarming
      case 'error':
        return '#fef2f2'; // Light red background - urgent but not overwhelming
    }
  };

  const getTextColor = () => {
    switch (status) {
      case 'healthy':
        return '#064e3b'; // Very dark green - professional, confident
      case 'warning':
        return '#92400e'; // Dark amber - serious attention needed
      case 'error':
        return '#7f1d1d'; // Dark red - critical, immediate action
    }
  };

  const getIconColor = () => {
    // Use white for all icons on colored backgrounds for maximum contrast
    return 'white';
  };

  return (
    <div
      className='status-tile'
      style={{
        padding: 'var(--sap-space-lg)',
        backgroundColor: getBackgroundColor(),
        border: `2px solid ${getColor()}`,
        borderRadius: 'var(--sap-border-radius)',
        cursor: onClick ? 'pointer' : 'default',
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        textAlign: 'center',
        minHeight: '100px',
      }}
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      onClick={onClick}
      role={onClick ? 'button' : 'status'}
      tabIndex={onClick ? 0 : -1}
      aria-label={`${label} status: ${status}`}
      onKeyDown={e => {
        if (onClick && (e.key === 'Enter' || e.key === ' ')) {
          e.preventDefault();
          onClick();
        }
      }}
    >
      <div
        className='status-icon'
        style={{
          width: '48px',
          height: '48px',
          backgroundColor: getColor(),
          borderRadius: '50%',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          marginBottom: 'var(--sap-space-sm)',
          color: getIconColor(),
          boxShadow: '0 2px 4px rgba(0,0,0,0.1)',
        }}
        aria-hidden='true'
      >
        {icon}
      </div>
      <div
        style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: getTextColor(),
          marginBottom: '2px',
        }}
      >
        {label}
      </div>
      <div
        style={{
          fontSize: 'var(--sap-font-caption)',
          color: 'var(--accessible-gray)', // High contrast gray for accessibility
          textTransform: 'capitalize',
          fontWeight: '500',
        }}
      >
        {status}
      </div>
    </div>
  );
};

// Interfaces
interface SystemMetrics {
  total_users: number;
  active_users: number;
  inactive_users: number;
  new_users_today: number;
  new_users_week: number;
}

interface SystemHealth {
  database_status: string;
  cache_status: string;
  storage_usage: number;
  memory_usage: number;
}

interface RecentActivity {
  recent_logins: Array<{
    id: number;
    name: string;
    email: string;
    last_login_at: string;
  }>;
  recent_registrations: Array<{
    id: number;
    name: string;
    email: string;
    created_at: string;
  }>;
}

interface SecurityAlerts {
  failed_login_attempts: number;
  suspicious_activities: number;
  security_events_today: number;
  active_sessions: number;
}

interface ConfigurationStatus {
  maintenance_mode: boolean;
  debug_mode: boolean;
  environment: string;
  app_version: string;
}

interface BrandingStatus {
  status: string;
  completeness: number;
  missing_items: string[];
  message: string;
}

interface BudgetTracking {
  monthly_maintenance_costs: number;
  budget_utilization: number;
  fuel_consumption_trends: number[];
  cost_analysis_trends: number[];
  vehicle_depreciation_data: number[];
  budget_variance_alerts: string[];
}

interface AssetsSummary {
  total_assets: number;
  total_size: number;
  by_type: Record<string, { count: number; size: number }>;
  recent_uploads: Array<{
    id: number;
    name: string;
    purpose: string;
    formatted_size: string;
    created_at: string;
  }>;
}

interface BrandingData {
  tenant: {
    id: number;
    name: string;
    domain: string;
  };
  branding: {
    primary_logo_url?: string;
    colors: {
      primary: string;
      secondary: string;
      accent: string;
    };
  };
}

interface AdminDashboardProps extends PageProps {
  systemMetrics: SystemMetrics;
  systemHealth: SystemHealth;
  recentActivity: RecentActivity;
  securityAlerts: SecurityAlerts;
  configurationStatus: ConfigurationStatus;
  brandingStatus: BrandingStatus;
  assetsSummary: AssetsSummary;
  brandingData: BrandingData;
  budgetTracking: BudgetTracking;
  error?: string;
}

export default function AdminDashboard({
  auth,
  systemMetrics,
  systemHealth,
  recentActivity,
  securityAlerts,
  configurationStatus,
  brandingStatus,
  assetsSummary,
  brandingData,
  budgetTracking,
  error,
}: AdminDashboardProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [autoRefresh, setAutoRefresh] = useState(false);

  // State for dynamic chart data
  const [userGrowthData, setUserGrowthData] = useState<number[]>([]);
  const [securityEventsChartData, setSecurityEventsChartData] = useState<number[]>([]);
  const [memoryUsageChartData, setMemoryUsageChartData] = useState<number[]>([]);

  const fetchChartData = async () => {
    try {
      // Use axios with proper CSRF token handling
      const [userGrowthRes, securityEventsRes, memoryUsageRes, budgetTrackingRes] =
        await Promise.all([
          axios.get('/admin/reports/charts/user-growth?days=7'),
          axios.get('/admin/reports/charts/security-events?days=7'),
          axios.get('/admin/reports/charts/memory-usage?days=7'),
        ]);

      if (userGrowthRes.data.success) {
        setUserGrowthData(userGrowthRes.data.data.map((item: { value: number }) => item.value));
      }
      if (securityEventsRes.data.success) {
        setSecurityEventsChartData(
          securityEventsRes.data.data.map((item: { value: number }) => item.value)
        );
      }
      if (memoryUsageRes.data.success) {
        setMemoryUsageChartData(
          memoryUsageRes.data.data.map((item: { value: number }) => item.value)
        );
      }
      // No setter for budgetTracking data as it's passed as prop initially
    } catch (err) {
      console.error('Failed to fetch chart data:', err);
      // Handle error, maybe set default or empty data
    }
  };

  useEffect(() => {
    fetchChartData(); // Initial fetch

    let interval: NodeJS.Timeout;
    if (autoRefresh) {
      interval = setInterval(() => {
        router.reload({
          only: ['systemMetrics', 'systemHealth', 'recentActivity', 'securityAlerts'],
        });
        fetchChartData(); // Refresh chart data on auto-refresh
      }, 30000);
    }
    return () => {
      if (interval) clearInterval(interval);
    };
  }, [autoRefresh]);

  const handleRefresh = () => {
    setIsRefreshing(true);
    fetchChartData(); // Refresh chart data on manual refresh
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      },
    });
  };

  // Overview Tab Content (Visual Dashboard)
  function renderOverviewTab() {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Top Row - Color-Coded System Metrics */}
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(4, 1fr)',
            gap: 'var(--sap-space-lg)',
          }}
        >
          {/* Active Users - Success Theme */}
          <SAPCard
            className='active-users-card'
            style={{
              backgroundColor: (systemMetrics?.active_users || 0) > 0 ? '#f0fdf4' : '#f9fafb',
              border: `2px solid ${(systemMetrics?.active_users || 0) > 0 ? '#0d7c47' : '#e5e7eb'}`,
              cursor: 'pointer',
              transition: 'all 0.2s ease',
            }}
            onClick={() => router.visit('/admin/users')}
            onMouseEnter={e => {
              e.currentTarget.style.transform = 'translateY(-2px)';
              e.currentTarget.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
            }}
            onMouseLeave={e => {
              e.currentTarget.style.transform = 'translateY(0)';
              e.currentTarget.style.boxShadow = 'none';
            }}
          >
            <DonutChart
              value={systemMetrics?.active_users || 0}
              max={systemMetrics?.total_users || 1}
              color='#0d7c47'
              backgroundColor='#f0fdf4'
              label='Active Users'
              centerText={(systemMetrics?.active_users || 0).toString()}
              hasData={(systemMetrics?.active_users || 0) > 0}
            />
          </SAPCard>

          {/* Security Status - Dynamic Color */}
          <SAPCard
            style={{
              backgroundColor:
                (securityAlerts?.failed_login_attempts || 0) > 5
                  ? '#fef2f2'
                  : (securityAlerts?.failed_login_attempts || 0) > 0
                    ? '#f0fdf4'
                    : '#f9fafb',
              border: `2px solid ${(securityAlerts?.failed_login_attempts || 0) > 5 ? '#b91c1c' : (securityAlerts?.failed_login_attempts || 0) > 0 ? '#0d7c47' : '#e5e7eb'}`,
              cursor: 'pointer',
              transition: 'all 0.2s ease',
            }}
            onClick={() => router.visit('/admin/security/dashboard')}
            onMouseEnter={e => {
              e.currentTarget.style.transform = 'translateY(-2px)';
              e.currentTarget.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
            }}
            onMouseLeave={e => {
              e.currentTarget.style.transform = 'translateY(0)';
              e.currentTarget.style.boxShadow = 'none';
            }}
          >
            <DonutChart
              value={securityAlerts?.failed_login_attempts || 0}
              max={20}
              color={(securityAlerts?.failed_login_attempts || 0) > 5 ? '#b91c1c' : '#0d7c47'}
              backgroundColor={
                (securityAlerts?.failed_login_attempts || 0) > 5 ? '#fef2f2' : '#f0fdf4'
              }
              label='Security Status'
              centerText={(securityAlerts?.failed_login_attempts || 0).toString()}
              hasData={(securityAlerts?.failed_login_attempts || 0) >= 0}
            />
          </SAPCard>

          {/* Storage Usage - Dynamic Color */}
          <SAPCard
            style={{
              backgroundColor:
                (systemHealth?.storage_usage || 0) > 90
                  ? '#fef2f2'
                  : (systemHealth?.storage_usage || 0) > 75
                    ? '#fef3c7'
                    : (systemHealth?.storage_usage || 0) > 0
                      ? '#f0fdf4'
                      : '#f9fafb',
              border: `2px solid ${(systemHealth?.storage_usage || 0) > 90 ? '#b91c1c' : (systemHealth?.storage_usage || 0) > 75 ? '#b45309' : (systemHealth?.storage_usage || 0) > 0 ? '#0d7c47' : '#e5e7eb'}`,
              cursor: 'pointer',
              transition: 'all 0.2s ease',
            }}
            onClick={() => router.visit('/admin/system/health')}
            onMouseEnter={e => {
              e.currentTarget.style.transform = 'translateY(-2px)';
              e.currentTarget.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
            }}
            onMouseLeave={e => {
              e.currentTarget.style.transform = 'translateY(0)';
              e.currentTarget.style.boxShadow = 'none';
            }}
          >
            <DonutChart
              value={systemHealth?.storage_usage || 0}
              max={100}
              color={
                (systemHealth?.storage_usage || 0) > 90
                  ? '#b91c1c'
                  : (systemHealth?.storage_usage || 0) > 75
                    ? '#b45309'
                    : '#0d7c47'
              }
              backgroundColor={
                (systemHealth?.storage_usage || 0) > 90
                  ? '#fef2f2'
                  : (systemHealth?.storage_usage || 0) > 75
                    ? '#fef3c7'
                    : '#f0fdf4'
              }
              label='Storage Usage'
              centerText={`${systemHealth?.storage_usage || 0}%`}
              hasData={(systemHealth?.storage_usage || 0) >= 0}
            />
          </SAPCard>

          {/* Branding Setup - Dynamic Color */}
          <SAPCard
            style={{
              backgroundColor:
                (brandingStatus?.completeness || 0) === 100
                  ? '#f0fdf4'
                  : (brandingStatus?.completeness || 0) > 75
                    ? '#fef3c7'
                    : (brandingStatus?.completeness || 0) > 0
                      ? '#fef2f2'
                      : '#f9fafb',
              border: `2px solid ${(brandingStatus?.completeness || 0) === 100 ? '#0d7c47' : (brandingStatus?.completeness || 0) > 75 ? '#b45309' : (brandingStatus?.completeness || 0) > 0 ? '#b91c1c' : '#e5e7eb'}`,
              cursor: 'pointer',
              transition: 'all 0.2s ease',
            }}
            onClick={() => router.visit('/admin/config/branding')}
            onMouseEnter={e => {
              e.currentTarget.style.transform = 'translateY(-2px)';
              e.currentTarget.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
            }}
            onMouseLeave={e => {
              e.currentTarget.style.transform = 'translateY(0)';
              e.currentTarget.style.boxShadow = 'none';
            }}
          >
            <DonutChart
              value={brandingStatus?.completeness || 0}
              max={100}
              color={
                (brandingStatus?.completeness || 0) === 100
                  ? '#0d7c47'
                  : (brandingStatus?.completeness || 0) > 75
                    ? '#b45309'
                    : '#b91c1c'
              }
              backgroundColor={
                (brandingStatus?.completeness || 0) === 100
                  ? '#f0fdf4'
                  : (brandingStatus?.completeness || 0) > 75
                    ? '#fef3c7'
                    : '#fef2f2'
              }
              label='Branding Setup'
              centerText={`${brandingStatus?.completeness || 0}%`}
              hasData={(brandingStatus?.completeness || 0) >= 0}
            />
          </SAPCard>
        </div>

        {/* Middle Row - Color-Coded Trend Visualizations */}
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: '1fr 1fr 1fr',
            gap: 'var(--sap-space-lg)',
          }}
        >
          {/* User Growth - Primary Theme */}
          <SAPCard
            style={{
              backgroundColor: 'var(--sap-primary-background)',
              border: '2px solid var(--auth-primary)',
            }}
          >
            <LineChart
              data={userGrowthData.length > 0 ? userGrowthData : []}
              color='var(--auth-primary)'
              label='User Growth (7 Days)'
            />
          </SAPCard>

          {/* Security Events - Warning/Error Theme */}
          <SAPCard
            style={{
              backgroundColor:
                (securityAlerts?.security_events_today || 0) > 3
                  ? 'var(--sap-error-background)'
                  : 'var(--sap-success-background)',
              border: `2px solid ${(securityAlerts?.security_events_today || 0) > 3 ? 'var(--sap-error)' : 'var(--sap-success)'}`,
            }}
          >
            <BarChart
              data={securityEventsChartData.length > 0 ? securityEventsChartData : []}
              colors={['var(--sap-success)', 'var(--sap-warning)', 'var(--sap-error)']}
              label='Security Events (7 Days)'
            />
          </SAPCard>

          {/* Memory Usage - Warning Theme */}
          <SAPCard
            style={{
              backgroundColor:
                (systemHealth?.memory_usage || 0) > 90
                  ? 'var(--sap-error-background)'
                  : (systemHealth?.memory_usage || 0) > 75
                    ? 'var(--sap-warning-background)'
                    : 'var(--sap-success-background)',
              border: `2px solid ${(systemHealth?.memory_usage || 0) > 90 ? 'var(--sap-error)' : (systemHealth?.memory_usage || 0) > 75 ? 'var(--sap-warning)' : 'var(--sap-success)'}`,
            }}
          >
            <LineChart
              data={memoryUsageChartData.length > 0 ? memoryUsageChartData : []}
              color={
                (systemHealth?.memory_usage || 0) > 90
                  ? 'var(--sap-error)'
                  : (systemHealth?.memory_usage || 0) > 75
                    ? 'var(--sap-warning)'
                    : 'var(--sap-success)'
              }
              label='Memory Usage (7 Days)'
            />
          </SAPCard>
        </div>

        {/* Financial Tracking Row */}

        {/* Another Financial Tracking Row */}

        {/* Bottom Row - System Status Grid */}
        <SAPCard title='System Status' subtitle='Infrastructure health monitoring'>
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(6, 1fr)',
              gap: 'var(--sap-space-md)',
            }}
          >
            <StatusTile
              status={systemHealth?.database_status === 'connected' ? 'healthy' : 'error'}
              label='Database'
              icon={<Database size={24} />}
              onClick={() => router.visit('/admin/system/health')}
            />
            <StatusTile
              status={systemHealth?.cache_status === 'working' ? 'healthy' : 'error'}
              label='Cache'
              icon={<Server size={24} />}
              onClick={() => router.visit('/admin/system/health')}
            />
            <StatusTile
              status={(securityAlerts?.failed_login_attempts || 0) > 5 ? 'warning' : 'healthy'}
              label='Security'
              icon={<Shield size={24} />}
              onClick={() => router.visit('/admin/security/dashboard')}
            />
            <StatusTile
              status={configurationStatus?.environment === 'production' ? 'healthy' : 'warning'}
              label='Environment'
              icon={<Globe size={24} />}
              onClick={() => router.visit('/admin/config/application')}
            />
            <StatusTile
              status={
                (systemHealth?.storage_usage || 0) > 90
                  ? 'error'
                  : (systemHealth?.storage_usage || 0) > 75
                    ? 'warning'
                    : 'healthy'
              }
              label='Storage'
              icon={<HardDrive size={24} />}
              onClick={() => router.visit('/admin/system/health')}
            />
            <StatusTile
              status={
                (systemHealth?.memory_usage || 0) > 90
                  ? 'error'
                  : (systemHealth?.memory_usage || 0) > 75
                    ? 'warning'
                    : 'healthy'
              }
              label='Memory'
              icon={<MemoryStick size={24} />}
              onClick={() => router.visit('/admin/system/health')}
            />
          </div>
        </SAPCard>

        {/* Live Activity Feed */}
        <SAPCard title='Recent System Activity' subtitle='Real-time system events'>
          <div
            style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}
          >
            {/* Recent Logins */}
            <div>
              <div
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-sm)',
                  marginBottom: 'var(--sap-space-md)',
                }}
              >
                <Users size={20} style={{ color: 'var(--auth-primary)' }} />
                <span
                  style={{
                    fontSize: 'var(--sap-font-body)',
                    fontWeight: 'var(--auth-font-semibold)',
                  }}
                >
                  Recent Logins
                </span>
              </div>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                {(recentActivity?.recent_logins || [])
                  .slice(0, 3)
                  .map((login: any, index: number) => (
                    <div
                      key={index}
                      style={{
                        display: 'flex',
                        alignItems: 'center',
                        gap: 'var(--sap-space-sm)',
                        padding: 'var(--sap-space-sm)',
                        backgroundColor: 'var(--sap-success-background)',
                        borderRadius: 'var(--sap-border-radius)',
                        border: '1px solid var(--sap-success-color)',
                      }}
                    >
                      <div
                        style={{
                          width: '32px',
                          height: '32px',
                          backgroundColor: 'var(--sap-success)',
                          borderRadius: '50%',
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'center',
                          color: 'white',
                          fontSize: 'var(--sap-font-body)',
                          fontWeight: 'var(--auth-font-bold)',
                        }}
                      >
                        {login.name.charAt(0)}
                      </div>
                      <div style={{ flex: 1 }}>
                        <div
                          style={{
                            fontSize: 'var(--sap-font-body)',
                            fontWeight: 'var(--auth-font-semibold)',
                          }}
                        >
                          {login.name}
                        </div>
                        <div
                          style={{
                            fontSize: 'var(--sap-font-caption)',
                            color: 'var(--auth-gray-800)',
                          }}
                        >
                          {new Date(login.last_login_at).toLocaleTimeString()}
                        </div>
                      </div>
                      <CheckCircle size={16} style={{ color: 'var(--sap-success)' }} />
                    </div>
                  ))}
              </div>
            </div>

            {/* New Registrations */}
            <div>
              <div
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-sm)',
                  marginBottom: 'var(--sap-space-md)',
                }}
              >
                <UserPlus size={20} style={{ color: 'var(--sap-success)' }} />
                <span
                  style={{
                    fontSize: 'var(--sap-font-body)',
                    fontWeight: 'var(--auth-font-semibold)',
                  }}
                >
                  New Registrations
                </span>
              </div>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                {(recentActivity?.recent_registrations || [])
                  .slice(0, 3)
                  .map((registration: any, index: number) => (
                    <div
                      key={index}
                      style={{
                        display: 'flex',
                        alignItems: 'center',
                        gap: 'var(--sap-space-sm)',
                        padding: 'var(--sap-space-sm)',
                        backgroundColor: 'var(--sap-primary-background)',
                        borderRadius: 'var(--sap-border-radius)',
                        border: '1px solid var(--auth-primary)',
                      }}
                    >
                      <div
                        style={{
                          width: '32px',
                          height: '32px',
                          backgroundColor: 'var(--auth-primary)',
                          borderRadius: '50%',
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'center',
                          color: 'white',
                          fontSize: 'var(--sap-font-body)',
                          fontWeight: 'var(--auth-font-bold)',
                        }}
                      >
                        {registration.name.charAt(0)}
                      </div>
                      <div style={{ flex: 1 }}>
                        <div
                          style={{
                            fontSize: 'var(--sap-font-body)',
                            fontWeight: 'var(--auth-font-semibold)',
                          }}
                        >
                          {registration.name}
                        </div>
                        <div
                          style={{
                            fontSize: 'var(--sap-font-caption)',
                            color: 'var(--auth-gray-800)',
                          }}
                        >
                          {new Date(registration.created_at).toLocaleTimeString()}
                        </div>
                      </div>
                      <SAPBadge variant='info'>New</SAPBadge>
                    </div>
                  ))}
              </div>
            </div>
          </div>
        </SAPCard>
      </div>
    );
  }

  return (
    <DashboardLayout
      title='System Administration'
      subtitle='System overview and administrative controls'
      actions={
        <>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            <label
              style={{
                fontSize: 'var(--sap-font-body)',
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-xs)',
              }}
            >
              <input
                type='checkbox'
                checked={autoRefresh}
                onChange={e => setAutoRefresh(e.target.checked)}
                style={{
                  width: '16px',
                  height: '16px',
                  accentColor: 'var(--auth-primary)',
                }}
              />
              Auto-refresh
            </label>
          </div>

          <SAPButton
            variant='secondary'
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={
              isRefreshing ? (
                <Loader2 size={16} className='animate-spin' />
              ) : (
                <RefreshCw size={16} />
              )
            }
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>
        </>
      }
    >
      <Head title='System Administration Dashboard' />

      {/* Error Alert */}
      {error && (
        <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
          <SAPAlert variant='error' icon={<AlertTriangle size={20} />}>
            <strong>Dashboard Error:</strong> {error}
          </SAPAlert>
        </div>
      )}

      {/* System Configuration Alerts */}
      {(configurationStatus.maintenance_mode ||
        configurationStatus.debug_mode ||
        configurationStatus.environment !== 'production') && (
        <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
          <SAPAlert variant='warning' icon={<AlertTriangle size={20} />}>
            <strong>System Configuration Notice:</strong>
            {configurationStatus.maintenance_mode && ' Maintenance mode is enabled.'}
            {configurationStatus.debug_mode && ' Debug mode is enabled.'}
            {configurationStatus.environment !== 'production' &&
              ` Running in ${configurationStatus.environment} environment.`}
          </SAPAlert>
        </div>
      )}

      {/* Visual Dashboard Content */}
      {renderOverviewTab()}
    </DashboardLayout>
  );
}
