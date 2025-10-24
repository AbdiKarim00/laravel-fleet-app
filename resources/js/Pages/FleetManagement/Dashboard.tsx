import React, { useState, useEffect, useRef } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { Head, router, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';
import axios from 'axios';
import { SAPCard, SAPButton, SAPAlert, SAPBadge } from '@/components/sap';
import {
  RefreshCw,
  Loader2,
  Truck,
  UserCheck,
  Wrench,
  Shield,
  Fuel,
  ClipboardList,
  TrendingUp,
  BarChart3,
  Activity,
  Calendar,
  MapPin,
  Clock,
  Plus,
  FileText,
  Settings,
  AlertTriangle,
  CheckCircle,
  Users,
  Car,
  Bell,
  Download,
  Archive,
  Filter,
  Search,
  Eye,
  EyeOff,
  ChevronDown,
  ChevronUp,
  Zap,
  AlertCircle,
  Info,
  Check,
  X,
} from 'lucide-react';
import { format, startOfWeek, endOfWeek, eachDayOfInterval, isSameDay, addDays } from 'date-fns';
import BookingsList from '@/components/Bookings/BookingsList';
import CreateBookingModal from '@/components/Bookings/CreateBookingModal';
import AlertPanel from '@/components/Alerts/AlertPanel';
import DrillDownModal from '@/components/Dashboard/DrillDownModal';
import ComplianceDashboard from '@/components/Dashboard/ComplianceDashboard';

// Creative Chart Components for Fleet Dashboard
const DonutChart = ({
  value,
  max,
  size = 120,
  strokeWidth = 12,
  color = '#059669',
  backgroundColor = '#e5e7eb',
  label,
  centerText,
  onClick,
  hasData = true,
  subtitle,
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
  subtitle?: string;
}) => {
  const [isHovered, setIsHovered] = useState(false);

  const safeValue = isNaN(value) ? 0 : Math.max(0, value);
  const safeMax = isNaN(max) || max <= 0 ? 1 : max;
  const percentage = Math.min((safeValue / safeMax) * 100, 100);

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
              color: hasData && safeValue > 0 ? 'var(--theme-text-primary)' : '#6b7280',
            }}
          >
            {centerText || '0'}
          </div>
          <div
            style={{
              fontSize: 'var(--sap-font-caption)',
              color: hasData && safeValue > 0 ? 'var(--theme-text-secondary)' : '#9ca3af',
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
          color: 'var(--theme-text-primary)',
          textAlign: 'center',
        }}
      >
        {label}
      </div>
      {subtitle && (
        <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', textAlign: 'center' }}>
          {subtitle}
        </div>
      )}
    </div>
  );
};

// Real-time Activity Feed Component
const RealTimeActivityFeed = ({ activities }: { activities: any[] }) => {
  const [isVisible, setIsVisible] = useState(true);

  return (
    <SAPCard
      title="Real-time Activity"
      subtitle="Live system activities and notifications"
      actions={
        <SAPButton
          variant="ghost"
          size="sm"
          onClick={() => setIsVisible(!isVisible)}
          icon={isVisible ? <EyeOff size={16} /> : <Eye size={16} />}
        >
          {isVisible ? 'Hide' : 'Show'}
        </SAPButton>
      }
    >
      {isVisible && (
        <div style={{ maxHeight: '400px', overflowY: 'auto' }}>
          {activities.length > 0 ? (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
              {activities.map((activity, index) => (
                <div
                  key={activity.id}
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-sm)',
                    padding: 'var(--sap-space-sm)',
                    backgroundColor: 'var(--theme-bg-secondary)',
                    borderRadius: 'var(--sap-border-radius)',
                    border: '1px solid var(--theme-border-secondary)',
                  }}
                >
                  <div
                    style={{
                      width: '32px',
                      height: '32px',
                      backgroundColor: activity.badge_color === 'green' ? '#10b981' : activity.badge_color === 'yellow' ? '#f59e0b' : '#ef4444',
                      borderRadius: '50%',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                      color: 'white',
                    }}
                  >
                    {React.createElement(
                      activity.icon === 'document-plus' ? FileText :
                      activity.icon === 'check-circle' ? CheckCircle :
                      activity.icon === 'x-circle' ? X :
                      activity.icon === 'truck' ? Truck :
                      activity.icon === 'check-badge' ? CheckCircle :
                      activity.icon === 'user' ? Users :
                      activity.icon === 'user-group' ? Users :
                      activity.icon === 'wrench-screwdriver' ? Wrench :
                      activity.icon === 'arrow-right-on-rectangle' ? Users :
                      activity.icon === 'arrow-left-on-rectangle' ? Users :
                      activity.icon === 'shield-check' ? Shield :
                      activity.icon === 'cog-6-tooth' ? Settings :
                      activity.icon === 'document-chart-bar' ? BarChart3 :
                      activity.icon === 'arrow-down-tray' ? Download :
                      activity.icon === 'shield-exclamation' ? AlertTriangle :
                      activity.icon === 'clipboard-document-check' ? ClipboardList :
                      Info,
                      { size: 16 }
                    )}
                  </div>
                  <div style={{ flex: 1 }}>
                    <div style={{ fontSize: 'var(--sap-font-body)', fontWeight: '500', color: 'var(--theme-text-primary)' }}>
                      {activity.description}
                    </div>
                    <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)' }}>
                      {activity.user} • {format(new Date(activity.timestamp), 'MMM d, HH:mm')}
                    </div>
                  </div>
                  <SAPBadge
                    variant={activity.severity === 'high' ? 'error' : activity.severity === 'medium' ? 'warning' : 'success'}
                    size="sm"
                  >
                    {activity.severity}
                  </SAPBadge>
                </div>
              ))}
            </div>
          ) : (
            <div style={{
              textAlign: 'center',
              padding: 'var(--sap-space-lg)',
              color: 'var(--theme-text-secondary)',
              fontStyle: 'italic'
            }}>
              No recent activities
            </div>
          )}
        </div>
      )}
    </SAPCard>
  );
};

// Calendar Integration Component
const FleetCalendar = ({
  bookings,
  onEventClick,
  onDateRangeChange
}: {
  bookings: any[];
  onEventClick?: (booking: any) => void;
  onDateRangeChange?: (start: Date, end: Date) => void;
}) => {
  const [currentWeek, setCurrentWeek] = useState(new Date());
  const [viewMode, setViewMode] = useState<'week' | 'month'>('week');

  const weekStart = startOfWeek(currentWeek, { weekStartsOn: 1 }); // Monday start
  const weekEnd = endOfWeek(currentWeek, { weekStartsOn: 1 });
  const weekDays = eachDayOfInterval({ start: weekStart, end: weekEnd });

  const getBookingsForDate = (date: Date) => {
    return bookings.filter(booking => {
      const bookingStart = new Date(booking.start);
      const bookingEnd = new Date(booking.end);
      return (bookingStart <= date && bookingEnd >= date) ||
             isSameDay(bookingStart, date) ||
             isSameDay(bookingEnd, date);
    });
  };

  const getEventColor = (status: string) => {
    switch (status) {
      case 'pending': return '#fbbf24';
      case 'approved': return '#3b82f6';
      case 'dispatched': return '#10b981';
      case 'completed': return '#059669';
      default: return '#6b7280';
    }
  };

  return (
    <SAPCard
      title="Fleet Calendar"
      subtitle="Vehicle bookings and availability"
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant={viewMode === 'week' ? 'primary' : 'ghost'}
            size="sm"
            onClick={() => setViewMode('week')}
          >
            Week
          </SAPButton>
          <SAPButton
            variant={viewMode === 'month' ? 'primary' : 'ghost'}
            size="sm"
            onClick={() => setViewMode('month')}
          >
            Month
          </SAPButton>
        </div>
      }
    >
      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
        <SAPButton
          variant="ghost"
          size="sm"
          onClick={() => setCurrentWeek(addDays(currentWeek, -7))}
          icon={<ChevronUp size={16} />}
        />
        <div style={{ fontSize: 'var(--sap-font-body)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
          {format(weekStart, 'MMM d')} - {format(weekEnd, 'MMM d, yyyy')}
        </div>
        <SAPButton
          variant="ghost"
          size="sm"
          onClick={() => setCurrentWeek(addDays(currentWeek, 7))}
          icon={<ChevronDown size={16} />}
        />
      </div>

      <div style={{
        display: 'grid',
        gridTemplateColumns: 'repeat(7, 1fr)',
        gap: '1px',
        backgroundColor: 'var(--theme-border-primary)',
        borderRadius: 'var(--sap-border-radius)',
        overflow: 'hidden',
      }}>
        {/* Header */}
        {['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((day, index) => (
          <div
            key={day}
            style={{
              backgroundColor: 'var(--theme-bg-secondary)',
              padding: 'var(--sap-space-sm)',
              textAlign: 'center',
              fontSize: 'var(--sap-font-caption)',
              fontWeight: '600',
              color: 'var(--theme-text-primary)',
              borderRight: index < 6 ? '1px solid var(--theme-border-primary)' : 'none',
            }}
          >
            {day}
          </div>
        ))}

        {/* Calendar Days */}
        {weekDays.map((date, index) => {
          const dayBookings = getBookingsForDate(date);
          return (
            <div
              key={date.toISOString()}
              style={{
                backgroundColor: 'var(--theme-bg-primary)',
                minHeight: '120px',
                padding: 'var(--sap-space-sm)',
                borderRight: index < 6 ? '1px solid var(--theme-border-primary)' : 'none',
                borderTop: '1px solid var(--theme-border-primary)',
              }}
            >
              <div style={{
                fontSize: 'var(--sap-font-caption)',
                fontWeight: '600',
                color: 'var(--theme-text-primary)',
                marginBottom: 'var(--sap-space-xs)',
              }}>
                {format(date, 'd')}
              </div>

              {dayBookings.slice(0, 3).map((booking) => (
                <div
                  key={booking.id}
                  onClick={() => onEventClick?.(booking)}
                  style={{
                    backgroundColor: booking.backgroundColor,
                    color: booking.textColor,
                    padding: '2px 4px',
                    borderRadius: '4px',
                    fontSize: '0.75rem',
                    marginBottom: '2px',
                    cursor: 'pointer',
                    overflow: 'hidden',
                    textOverflow: 'ellipsis',
                    whiteSpace: 'nowrap',
                  }}
                  title={`${booking.extendedProps?.booking_number} - ${booking.extendedProps?.vehicle}`}
                >
                  {booking.extendedProps?.booking_number}
                </div>
              ))}

              {dayBookings.length > 3 && (
                <div style={{
                  fontSize: '0.75rem',
                  color: 'var(--theme-text-secondary)',
                  fontStyle: 'italic',
                }}>
                  +{dayBookings.length - 3} more
                </div>
              )}
            </div>
          );
        })}
      </div>

      <div style={{ marginTop: 'var(--sap-space-sm)', fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)' }}>
        Click on bookings to view details • Colors indicate status
      </div>
    </SAPCard>
  );
};

// Real-time Status Indicators
const RealTimeStatusIndicators = ({
  bookingStats,
  vehicleStats,
  driverStats,
  pendingApprovals,
  overdueBookings,
  vehiclesNeedingMaintenance,
}: {
  bookingStats: any;
  vehicleStats: any;
  driverStats: any;
  pendingApprovals: number;
  overdueBookings: number;
  vehiclesNeedingMaintenance: number;
}) => {
  const [isRealTime, setIsRealTime] = useState(true);
  const [lastUpdate, setLastUpdate] = useState(new Date());

  const statusIndicators = [
    {
      label: 'Pending Approvals',
      value: pendingApprovals,
      status: pendingApprovals > 5 ? 'warning' : pendingApprovals > 0 ? 'info' : 'success',
      icon: <ClipboardList size={20} />,
      action: () => router.visit('/fleet-management/approvals'),
    },
    {
      label: 'Overdue Bookings',
      value: overdueBookings,
      status: overdueBookings > 0 ? 'error' : 'success',
      icon: <Clock size={20} />,
      action: () => handleMetricClick('overdue_bookings', { count: overdueBookings }),
    },
    {
      label: 'Maintenance Due',
      value: vehiclesNeedingMaintenance,
      status: vehiclesNeedingMaintenance > 5 ? 'warning' : vehiclesNeedingMaintenance > 0 ? 'info' : 'success',
      icon: <Wrench size={20} />,
      action: () => router.visit('/fleet-management/vehicles?maintenance_due=true'),
    },
    {
      label: 'Fleet Utilization',
      value: `${vehicleStats.utilization_rate}%`,
      status: vehicleStats.utilization_rate > 80 ? 'success' : vehicleStats.utilization_rate > 60 ? 'info' : 'warning',
      icon: <TrendingUp size={20} />,
      action: () => router.visit('/fleet-management/analytics'),
    },
  ];

  return (
    <SAPCard
      title="Real-time Status"
      subtitle={`Last updated: ${format(lastUpdate, 'HH:mm:ss')}`}
      actions={
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
            <span style={{ fontSize: '0.875rem', color: 'var(--theme-text-secondary)' }}>Live</span>
            <label style={{ position: 'relative', display: 'inline-block', width: '44px', height: '24px' }}>
              <input
                type="checkbox"
                checked={isRealTime}
                onChange={(e) => setIsRealTime(e.target.checked)}
                style={{ opacity: 0, width: 0, height: 0 }}
              />
              <span
                style={{
                  position: 'absolute',
                  cursor: 'pointer',
                  top: 0,
                  left: 0,
                  right: 0,
                  bottom: 0,
                  backgroundColor: isRealTime ? 'var(--theme-success)' : 'var(--theme-border-primary)',
                  transition: '0.4s',
                  borderRadius: '24px',
                }}
              >
                <span
                  style={{
                    position: 'absolute',
                    content: '',
                    height: '18px',
                    width: '18px',
                    left: isRealTime ? '23px' : '3px',
                    bottom: '3px',
                    backgroundColor: 'white',
                    transition: '0.4s',
                    borderRadius: '50%',
                  }}
                />
              </span>
            </label>
          </div>
          <SAPButton
            variant="ghost"
            size="sm"
            icon={<RefreshCw size={16} />}
            onClick={() => setLastUpdate(new Date())}
          >
            Refresh
          </SAPButton>
        </div>
      }
    >
      <div style={{
        display: 'grid',
        gridTemplateColumns: 'repeat(4, 1fr)',
        gap: 'var(--sap-space-md)',
      }}>
        {statusIndicators.map((indicator, index) => (
          <div
            key={index}
            onClick={indicator.action}
            style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--theme-bg-secondary)',
              borderRadius: 'var(--sap-border-radius)',
              border: `1px solid var(--theme-border-secondary)`,
              cursor: 'pointer',
              transition: 'all 0.2s ease',
            }}
            onMouseEnter={(e) => {
              e.currentTarget.style.backgroundColor = 'var(--theme-bg-hover)';
              e.currentTarget.style.transform = 'translateY(-2px)';
            }}
            onMouseLeave={(e) => {
              e.currentTarget.style.backgroundColor = 'var(--theme-bg-secondary)';
              e.currentTarget.style.transform = 'translateY(0)';
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-xs)' }}>
              <div
                style={{
                  color: indicator.status === 'success' ? 'var(--theme-success)' :
                         indicator.status === 'warning' ? 'var(--theme-warning)' :
                         indicator.status === 'error' ? 'var(--theme-error)' : 'var(--theme-info)',
                }}
              >
                {indicator.icon}
              </div>
              <div>
                <div style={{ fontSize: 'var(--sap-font-body)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
                  {indicator.value}
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)' }}>
                  {indicator.label}
                </div>
              </div>
            </div>
            <SAPBadge
              variant={indicator.status}
              size="sm"
            >
              {indicator.status}
            </SAPBadge>
          </div>
        ))}
      </div>
    </SAPCard>
  );
};

// Notification Panel Component
const NotificationPanel = ({
  notifications,
  unreadCount,
  onMarkAsRead,
  onViewAll,
}: {
  notifications: any[];
  unreadCount: number;
  onMarkAsRead: (ids: number[]) => void;
  onViewAll: () => void;
}) => {
  const [isOpen, setIsOpen] = useState(false);

  return (
    <div style={{ position: 'relative' }}>
      <SAPButton
        variant="ghost"
        size="sm"
        onClick={() => setIsOpen(!isOpen)}
        icon={<Bell size={16} />}
        style={{ position: 'relative' }}
      >
        {unreadCount > 0 && (
          <span style={{
            position: 'absolute',
            top: '-8px',
            right: '-8px',
            backgroundColor: 'var(--theme-error)',
            color: 'white',
            borderRadius: '50%',
            width: '18px',
            height: '18px',
            fontSize: '0.75rem',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            fontWeight: '600',
          }}>
            {unreadCount}
          </span>
        )}
      </SAPButton>

      {isOpen && (
        <div style={{
          position: 'absolute',
          top: '100%',
          right: 0,
          width: '400px',
          maxHeight: '500px',
          backgroundColor: 'var(--theme-bg-primary)',
          border: '1px solid var(--theme-border-primary)',
          borderRadius: 'var(--sap-border-radius)',
          boxShadow: 'var(--theme-shadow-lg)',
          zIndex: 1000,
          marginTop: 'var(--sap-space-sm)',
        }}>
          <div style={{
            padding: 'var(--sap-space-md)',
            borderBottom: '1px solid var(--theme-border-secondary)',
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
          }}>
            <div style={{ fontSize: 'var(--sap-font-body)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
              Notifications ({unreadCount} unread)
            </div>
            <SAPButton
              variant="ghost"
              size="sm"
              onClick={onViewAll}
            >
              View All
            </SAPButton>
          </div>

          <div style={{ maxHeight: '400px', overflowY: 'auto' }}>
            {notifications.length > 0 ? (
              notifications.map((notification) => (
                <div
                  key={notification.id}
                  style={{
                    padding: 'var(--sap-space-sm)',
                    borderBottom: '1px solid var(--theme-border-tertiary)',
                    backgroundColor: notification.is_read ? 'transparent' : 'var(--theme-bg-selected)',
                    cursor: 'pointer',
                  }}
                  onClick={() => notification.action_url && router.visit(notification.action_url)}
                >
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <div
                      style={{
                        width: '32px',
                        height: '32px',
                        backgroundColor: notification.badge_color === 'green' ? 'var(--theme-success)' :
                                       notification.badge_color === 'yellow' ? 'var(--theme-warning)' :
                                       notification.badge_color === 'red' ? 'var(--theme-error)' : 'var(--theme-info)',
                        borderRadius: '50%',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        color: 'white',
                      }}
                    >
                      {React.createElement(
                        notification.icon === 'document-plus' ? FileText :
                        notification.icon === 'check-circle' ? CheckCircle :
                        notification.icon === 'x-circle' ? X :
                        notification.icon === 'truck' ? Truck :
                        notification.icon === 'check-badge' ? CheckCircle :
                        notification.icon === 'user' ? Users :
                        notification.icon === 'user-group' ? Users :
                        notification.icon === 'wrench-screwdriver' ? Wrench :
                        notification.icon === 'arrow-right-on-rectangle' ? Users :
                        notification.icon === 'arrow-left-on-rectangle' ? Users :
                        notification.icon === 'shield-check' ? Shield :
                        notification.icon === 'cog-6-tooth' ? Settings :
                        notification.icon === 'document-chart-bar' ? BarChart3 :
                        notification.icon === 'arrow-down-tray' ? Download :
                        notification.icon === 'shield-exclamation' ? AlertTriangle :
                        notification.icon === 'clipboard-document-check' ? ClipboardList :
                        Bell,
                        { size: 16 }
                      )}
                    </div>
                    <div style={{ flex: 1 }}>
                      <div style={{ fontSize: 'var(--sap-font-caption)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
                        {notification.title}
                      </div>
                      <div style={{ fontSize: '0.75rem', color: 'var(--theme-text-secondary)' }}>
                        {notification.message}
                      </div>
                      <div style={{ fontSize: '0.75rem', color: 'var(--theme-text-tertiary)' }}>
                        {format(new Date(notification.created_at), 'MMM d, HH:mm')}
                      </div>
                    </div>
                  </div>
                </div>
              ))
            ) : (
              <div style={{
                padding: 'var(--sap-space-lg)',
                textAlign: 'center',
                color: 'var(--theme-text-secondary)',
                fontStyle: 'italic',
              }}>
                No notifications
              </div>
            )}
          </div>

          {notifications.length > 0 && (
            <div style={{
              padding: 'var(--sap-space-sm)',
              borderTop: '1px solid var(--theme-border-secondary)',
              backgroundColor: 'var(--theme-bg-secondary)',
            }}>
              <SAPButton
                variant="ghost"
                size="sm"
                onClick={() => onMarkAsRead(notifications.map(n => n.id))}
                style={{ width: '100%' }}
              >
                Mark All as Read
              </SAPButton>
            </div>
          )}
        </div>
      )}
    </div>
  );
};

// Main Dashboard Component
interface FleetManagementDashboardProps extends PageProps {
  bookingStats: any;
  vehicleStats: any;
  driverStats: any;
  activityStats: any;
  recentActivities: any[];
  pendingApprovals: number;
  overdueBookings: number;
  vehiclesNeedingMaintenance: number;
  dateRange: {
    from: string;
    to: string;
  };
  filters: any;
  recentBookings?: any[];
  pools?: any[];
  drivers?: any[];
  departments?: any[];
  alerts?: any[];
}

export default function FleetManagementDashboard({
  auth,
  bookingStats,
  vehicleStats,
  driverStats,
  activityStats,
  recentActivities,
  pendingApprovals,
  overdueBookings,
  vehiclesNeedingMaintenance,
  dateRange,
  filters,
  recentBookings = [],
  pools = [],
  drivers = [],
  departments = [],
  alerts = [],
}: FleetManagementDashboardProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [realTimeData, setRealTimeData] = useState<any>(null);
  const [notifications, setNotifications] = useState<any[]>([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [calendarEvents, setCalendarEvents] = useState<any[]>([]);
  const [showCreateBookingModal, setShowCreateBookingModal] = useState(false);
  const [showDrillDownModal, setShowDrillDownModal] = useState(false);
  const [drillDownData, setDrillDownData] = useState<any>(null);

  // Real-time data polling
  useEffect(() => {
    const fetchRealTimeData = async () => {
      try {
        const response = await axios.get('/fleet-management/realtime-data');
        setRealTimeData(response.data);
      } catch (error) {
        console.error('Failed to fetch real-time data:', error);
      }
    };

    fetchRealTimeData();
    const interval = setInterval(fetchRealTimeData, 30000); // Update every 30 seconds

    return () => clearInterval(interval);
  }, []);

  // Fetch notifications
  useEffect(() => {
    const fetchNotifications = async () => {
      try {
        // This would typically fetch from your notifications API
        // For now, we'll use mock data
        setNotifications([
          {
            id: 1,
            type: 'booking_created',
            title: 'New Booking Request',
            message: 'Booking BK20250120001 requires approval',
            created_at: new Date().toISOString(),
            is_read: false,
            icon: 'document-plus',
            badge_color: 'blue',
            action_url: '/fleet-management/bookings/1',
          },
          {
            id: 2,
            type: 'vehicle_maintenance',
            title: 'Vehicle Maintenance Due',
            message: 'Vehicle KCA 123D requires service',
            created_at: new Date(Date.now() - 3600000).toISOString(),
            is_read: true,
            icon: 'wrench-screwdriver',
            badge_color: 'yellow',
            action_url: '/fleet-management/vehicles/1',
          },
        ]);
        setUnreadCount(1);
      } catch (error) {
        console.error('Failed to fetch notifications:', error);
      }
    };

    fetchNotifications();
  }, []);

  // Fetch calendar data
  useEffect(() => {
    const fetchCalendarData = async () => {
      try {
        const response = await axios.get('/fleet-management/calendar-data', {
          params: {
            start: new Date().toISOString(),
            end: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString(),
          },
        });
        setCalendarEvents(response.data);
      } catch (error) {
        console.error('Failed to fetch calendar data:', error);
      }
    };

    fetchCalendarData();
  }, []);

  const handleRefresh = async () => {
    setIsRefreshing(true);
    try {
      await router.reload();
    } catch (error) {
      console.error('Failed to refresh dashboard:', error);
    } finally {
      setTimeout(() => setIsRefreshing(false), 500);
    }
  };

  const handleMarkNotificationsAsRead = async (ids: number[]) => {
    try {
      await axios.post('/notifications/mark-as-read', { ids });
      setNotifications(prev =>
        prev.map(n => ids.includes(n.id) ? { ...n, is_read: true } : n)
      );
      setUnreadCount(prev => Math.max(0, prev - ids.length));
    } catch (error) {
      console.error('Failed to mark notifications as read:', error);
    }
  };

  const handleEventClick = (booking: any) => {
    router.visit(`/fleet-management/bookings/${booking.id}`);
  };

  const handleDateRangeChange = (start: Date, end: Date) => {
    // Update calendar view range
    console.log('Date range changed:', start, end);
  };

  // Booking handlers
  const handleCreateBooking = () => {
    setShowCreateBookingModal(true);
  };

  const handleViewBooking = (booking: any) => {
    router.visit(`/fleet-management/bookings/${booking.id}`);
  };

  const handleEditBooking = (booking: any) => {
    router.visit(`/fleet-management/bookings/${booking.id}/edit`);
  };

  const handleCancelBooking = (booking: any) => {
    if (confirm('Are you sure you want to cancel this booking?')) {
      router.post(`/fleet-management/bookings/${booking.id}/cancel`, {
        reason: 'Cancelled by user'
      }, {
        onSuccess: () => {
          // Refresh the dashboard data
          handleRefresh();
        }
      });
    }
  };

  const handleBookingSuccess = () => {
    // Refresh the dashboard data
    handleRefresh();
    setShowCreateBookingModal(false);
  };

  // Alert handlers
  const handleAlertClick = (alert: any) => {
    // Navigate to related entity or show details
    if (alert.relatedEntity) {
      switch (alert.relatedEntity.type) {
        case 'vehicle':
          router.visit(`/fleet-management/vehicles/${alert.relatedEntity.id}`);
          break;
        case 'driver':
          router.visit(`/fleet-management/drivers/${alert.relatedEntity.id}`);
          break;
        case 'booking':
          router.visit(`/fleet-management/bookings/${alert.relatedEntity.id}`);
          break;
        default:
          console.log('Alert clicked:', alert);
      }
    }
  };

  const handleMarkAlertAsRead = async (alertId: string) => {
    try {
      await axios.post(`/api/alerts/${alertId}/read`);
      // Refresh alerts or update state
      handleRefresh();
    } catch (error) {
      console.error('Failed to mark alert as read:', error);
    }
  };

  const handleDismissAlert = async (alertId: string) => {
    try {
      await axios.post(`/api/alerts/${alertId}/dismiss`);
      // Refresh alerts or update state
      handleRefresh();
    } catch (error) {
      console.error('Failed to dismiss alert:', error);
    }
  };

  const handleBulkMarkAsRead = async (alertIds: string[]) => {
    try {
      await axios.post('/api/alerts/bulk-read', { ids: alertIds });
      // Refresh alerts or update state
      handleRefresh();
    } catch (error) {
      console.error('Failed to bulk mark as read:', error);
    }
  };

  // Drill-down handlers
  const handleMetricClick = (metricType: string, data: any) => {
    let drillDownInfo;
    
    switch (metricType) {
      case 'pending_bookings':
        drillDownInfo = {
          title: 'Pending Bookings',
          subtitle: 'Bookings awaiting approval',
          data: recentBookings.filter(b => b.status === 'pending'),
          columns: [
            { key: 'booking_number', label: 'Booking #', sortable: true },
            { key: 'user.name', label: 'User', sortable: true },
            { key: 'vehicle.registration_number', label: 'Vehicle', sortable: true },
            { key: 'start_datetime', label: 'Start Date', type: 'date', sortable: true },
            { key: 'priority_level', label: 'Priority', type: 'status', sortable: true }
          ]
        };
        break;
      case 'overdue_bookings':
        drillDownInfo = {
          title: 'Overdue Bookings',
          subtitle: 'Bookings that are past their end time',
          data: recentBookings.filter(b => b.status === 'overdue'),
          columns: [
            { key: 'booking_number', label: 'Booking #', sortable: true },
            { key: 'user.name', label: 'User', sortable: true },
            { key: 'vehicle.registration_number', label: 'Vehicle', sortable: true },
            { key: 'end_datetime', label: 'Due Date', type: 'date', sortable: true },
            { key: 'status', label: 'Status', type: 'status', sortable: true }
          ]
        };
        break;
      default:
        return;
    }

    setDrillDownData(drillDownInfo);
    setShowDrillDownModal(true);
  };

  const handleDrillDownExport = (format: 'csv' | 'excel') => {
    // Export functionality would be implemented here
    console.log(`Exporting drill-down data as ${format}`);
  };

  return (
    <DashboardLayout
      title="Fleet Management"
      subtitle="Comprehensive fleet operations and oversight dashboard"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/fleet-management"
      actions={
        <>
          <AlertPanel
            alerts={alerts || []}
            onAlertClick={handleAlertClick}
            onMarkAsRead={handleMarkAlertAsRead}
            onDismiss={handleDismissAlert}
            onBulkMarkAsRead={handleBulkMarkAsRead}
            onRefresh={handleRefresh}
            isLoading={isRefreshing}
          />
          <NotificationPanel
            notifications={notifications}
            unreadCount={unreadCount}
            onMarkAsRead={handleMarkNotificationsAsRead}
            onViewAll={() => router.visit('/fleet-management/activities')}
          />
          <SAPButton
            variant="ghost"
            size="sm"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>
        </>
      }
    >
      <Head title="Fleet Management Dashboard" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Real-time Status Indicators */}
        <RealTimeStatusIndicators
          bookingStats={realTimeData?.bookingStats || bookingStats}
          vehicleStats={realTimeData?.vehicleStats || vehicleStats}
          driverStats={realTimeData?.driverStats || driverStats}
          pendingApprovals={realTimeData?.pendingApprovals ?? pendingApprovals}
          overdueBookings={realTimeData?.overdueBookings ?? overdueBookings}
          vehiclesNeedingMaintenance={vehiclesNeedingMaintenance}
        />

        {/* Main Dashboard Grid */}
        <div style={{
          display: 'grid',
          gridTemplateColumns: '2fr 1fr',
          gap: 'var(--sap-space-lg)',
        }}>
          {/* Left Column - Charts and Analytics */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Fleet Overview Charts */}
            <SAPCard title="Fleet Overview" subtitle="Key performance indicators and metrics">
              <div style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(3, 1fr)',
                gap: 'var(--sap-space-lg)',
              }}>
                {/* Total Fleet */}
                <div style={{
                  backgroundColor: 'var(--theme-bg-secondary)',
                  padding: 'var(--sap-space-md)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--theme-border-secondary)',
                }}>
                  <DonutChart
                    value={vehicleStats.vehicles_in_use}
                    max={vehicleStats.total_vehicles || 1}
                    color="var(--theme-success)"
                    backgroundColor="var(--theme-bg-tertiary)"
                    label="Fleet Utilization"
                    centerText={`${vehicleStats.utilization_rate}%`}
                    subtitle={`${vehicleStats.vehicles_in_use}/${vehicleStats.total_vehicles} Active`}
                    hasData={vehicleStats.total_vehicles > 0}
                  />
                </div>

                {/* Driver Availability */}
                <div style={{
                  backgroundColor: 'var(--theme-bg-secondary)',
                  padding: 'var(--sap-space-md)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--theme-border-secondary)',
                }}>
                  <DonutChart
                    value={driverStats.active_drivers}
                    max={driverStats.total_drivers || 1}
                    color="var(--theme-info)"
                    backgroundColor="var(--theme-bg-tertiary)"
                    label="Driver Availability"
                    centerText={`${driverStats.drivers_available}`}
                    subtitle={`${driverStats.active_drivers}/${driverStats.total_drivers} Available`}
                    hasData={driverStats.total_drivers > 0}
                  />
                </div>

                {/* Booking Activity */}
                <div style={{
                  backgroundColor: 'var(--theme-bg-secondary)',
                  padding: 'var(--sap-space-md)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px solid var(--theme-border-secondary)',
                }}>
                  <DonutChart
                    value={bookingStats.approved_bookings}
                    max={bookingStats.total_bookings || 1}
                    color="var(--theme-warning)"
                    backgroundColor="var(--theme-bg-tertiary)"
                    label="Booking Activity"
                    centerText={`${bookingStats.total_bookings}`}
                    subtitle={`${bookingStats.completed_bookings} Completed`}
                    hasData={bookingStats.total_bookings > 0}
                  />
                </div>
              </div>
            </SAPCard>

            {/* Calendar Integration */}
            <FleetCalendar
              bookings={calendarEvents}
              onEventClick={handleEventClick}
              onDateRangeChange={handleDateRangeChange}
            />

            {/* Compliance & Maintenance Dashboard */}
            <ComplianceDashboard
              onNavigateToCompliance={() => router.visit('/fleet-management/vehicle-management?tab=compliance')}
              onNavigateToMaintenance={() => router.visit('/fleet-management/vehicle-management?tab=maintenance')}
            />
          </div>

          {/* Right Column - Real-time Feed and Quick Actions */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Real-time Activity Feed */}
            <RealTimeActivityFeed activities={recentActivities} />

            {/* Recent Bookings */}
            {recentBookings && recentBookings.length > 0 && (
              <BookingsList
                bookings={recentBookings}
                onCreateBooking={handleCreateBooking}
                onViewBooking={handleViewBooking}
                onEditBooking={handleEditBooking}
                onCancelBooking={handleCancelBooking}
                title="Recent Bookings"
                compact={true}
                maxHeight="400px"
                showCreateButton={false}
              />
            )}

            {/* Quick Actions */}
            <SAPCard title="Quick Actions" subtitle="Frequently used operations">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <SAPButton
                  variant="primary"
                  onClick={handleCreateBooking}
                  icon={<Plus size={16} />}
                  style={{ justifyContent: 'flex-start' }}
                >
                  Create New Booking
                </SAPButton>
                <SAPButton
                  variant="secondary"
                  onClick={() => router.visit('/fleet-management/vehicles/create')}
                  icon={<Truck size={16} />}
                  style={{ justifyContent: 'flex-start' }}
                >
                  Add Vehicle
                </SAPButton>
                <SAPButton
                  variant="secondary"
                  onClick={() => router.visit('/fleet-management/drivers/create')}
                  icon={<Users size={16} />}
                  style={{ justifyContent: 'flex-start' }}
                >
                  Add Driver
                </SAPButton>
                <SAPButton
                  variant="secondary"
                  onClick={() => router.visit('/fleet-management/reports')}
                  icon={<BarChart3 size={16} />}
                  style={{ justifyContent: 'flex-start' }}
                >
                  View Reports
                </SAPButton>
                <SAPButton
                  variant="secondary"
                  onClick={() => router.visit('/fleet-management/settings')}
                  icon={<Settings size={16} />}
                  style={{ justifyContent: 'flex-start' }}
                >
                  System Settings
                </SAPButton>
              </div>
            </SAPCard>

            {/* System Health */}
            <SAPCard title="System Health" subtitle="Overall system status and alerts">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                  <CheckCircle size={20} color="var(--theme-success)" />
                  <span style={{ color: 'var(--theme-text-primary)' }}>All systems operational</span>
                </div>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                  <Info size={20} color="var(--theme-info)" />
                  <span style={{ color: 'var(--theme-text-primary)' }}>Database backup completed</span>
                </div>
                {vehiclesNeedingMaintenance > 0 && (
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <AlertTriangle size={20} color="var(--theme-warning)" />
                    <span style={{ color: 'var(--theme-text-primary)' }}>
                      {vehiclesNeedingMaintenance} vehicles need maintenance
                    </span>
                  </div>
                )}
                {pendingApprovals > 0 && (
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <Clock size={20} color="var(--theme-warning)" />
                    <span style={{ color: 'var(--theme-text-primary)' }}>
                      {pendingApprovals} bookings awaiting approval
                    </span>
                  </div>
                )}
              </div>
            </SAPCard>
          </div>
        </div>
      </div>

      {/* Create Booking Modal */}
      <CreateBookingModal
        isOpen={showCreateBookingModal}
        onClose={() => setShowCreateBookingModal(false)}
        pools={pools}
        drivers={drivers}
        departments={departments}
        onSuccess={handleBookingSuccess}
      />

      {/* Drill-down Modal */}
      {drillDownData && (
        <DrillDownModal
          isOpen={showDrillDownModal}
          onClose={() => setShowDrillDownModal(false)}
          data={drillDownData}
          onRefresh={handleRefresh}
          onExport={handleDrillDownExport}
          isLoading={isRefreshing}
        />
      )}
    </DashboardLayout>
  );
}
