import React, { useState, useEffect } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { Head, router, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';
import axios from 'axios';
import { SAPCard, SAPButton, SAPAlert, SAPBadge, SAPInput, SAPSelect, SAPDatePicker } from '@/components/sap';
import {
  RefreshCw,
  Loader2,
  Eye,
  EyeOff,
  Filter,
  Search,
  Download,
  Archive,
  Calendar,
  User,
  FileText,
  AlertTriangle,
  CheckCircle,
  X,
  Clock,
  TrendingUp,
  Activity as ActivityIcon,
  ChevronLeft,
  ChevronRight,
  MoreVertical,
  Trash2,
  Edit,
} from 'lucide-react';
import { format } from 'date-fns';

// Activity Status Badge Component
const ActivityStatusBadge = ({ status, severity }: { status: string; severity: string }) => {
  const getVariant = () => {
    if (status === 'success') return 'success';
    if (status === 'failed') return 'error';
    if (status === 'warning') return 'warning';
    return 'info';
  };

  const getColor = () => {
    if (severity === 'critical') return 'var(--theme-error)';
    if (severity === 'high') return 'var(--theme-warning)';
    if (severity === 'medium') return 'var(--theme-info)';
    return 'var(--theme-success)';
  };

  return (
    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
      <SAPBadge variant={getVariant()} size="sm">
        {status}
      </SAPBadge>
      <div
        style={{
          width: '8px',
          height: '8px',
          borderRadius: '50%',
          backgroundColor: getColor(),
        }}
      />
    </div>
  );
};

// Activity Detail Modal Component
const ActivityDetailModal = ({
  activity,
  isOpen,
  onClose,
  onMarkAsReviewed,
}: {
  activity: any;
  isOpen: boolean;
  onClose: () => void;
  onMarkAsReviewed: (activity: any, notes: string) => void;
}) => {
  const [reviewNotes, setReviewNotes] = useState('');
  const [isSubmitting, setIsSubmitting] = useState(false);

  if (!isOpen || !activity) return null;

  const handleSubmitReview = async () => {
    setIsSubmitting(true);
    try {
      await onMarkAsReviewed(activity, reviewNotes);
      onClose();
    } catch (error) {
      console.error('Failed to mark as reviewed:', error);
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div style={{
      position: 'fixed',
      top: 0,
      left: 0,
      right: 0,
      bottom: 0,
      backgroundColor: 'var(--theme-modal-overlay)',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      zIndex: 1000,
      padding: 'var(--sap-space-lg)',
    }}>
      <div style={{
        backgroundColor: 'var(--theme-modal-bg)',
        borderRadius: 'var(--sap-border-radius)',
        padding: 'var(--sap-space-lg)',
        maxWidth: '800px',
        width: '100%',
        maxHeight: '90vh',
        overflowY: 'auto',
        border: '1px solid var(--theme-border-primary)',
        boxShadow: 'var(--theme-modal-shadow)',
      }}>
        <div style={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          marginBottom: 'var(--sap-space-lg)',
          borderBottom: '1px solid var(--theme-border-secondary)',
          paddingBottom: 'var(--sap-space-md)',
        }}>
          <div>
            <h2 style={{ fontSize: 'var(--sap-font-header-2)', fontWeight: '600', color: 'var(--theme-text-primary)', margin: 0 }}>
              Activity Details
            </h2>
            <p style={{ fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-secondary)', margin: 'var(--sap-space-xs) 0 0 0' }}>
              Detailed information about this activity
            </p>
          </div>
          <SAPButton variant="ghost" size="sm" onClick={onClose} icon={<X size={16} />} />
        </div>

        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)', marginBottom: 'var(--sap-space-lg)' }}>
          {/* Left Column - Basic Info */}
          <div>
            <h3 style={{ fontSize: 'var(--sap-font-body)', fontWeight: '600', color: 'var(--theme-text-primary)', marginBottom: 'var(--sap-space-sm)' }}>
              Basic Information
            </h3>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
              <div>
                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
                  Activity Type
                </label>
                <div style={{ fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-primary)' }}>
                  {activity.activity_type.replace(/_/g, ' ').toUpperCase()}
                </div>
              </div>
              <div>
                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
                  Status & Severity
                </label>
                <ActivityStatusBadge status={activity.status} severity={activity.severity} />
              </div>
              <div>
                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
                  Timestamp
                </label>
                <div style={{ fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-primary)' }}>
                  {format(new Date(activity.created_at), 'PPP p')}
                </div>
              </div>
              <div>
                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
                  User
                </label>
                <div style={{ fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-primary)' }}>
                  {activity.user?.name || 'System'} ({activity.user?.email})
                </div>
              </div>
            </div>
          </div>

          {/* Right Column - Technical Details */}
          <div>
            <h3 style={{ fontSize: 'var(--sap-font-body)', fontWeight: '600', color: 'var(--theme-text-primary)', marginBottom: 'var(--sap-space-sm)' }}>
              Technical Details
            </h3>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
              <div>
                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
                  IP Address
                </label>
                <div style={{ fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-primary)' }}>
                  {activity.ip_address || 'N/A'}
                </div>
              </div>
              <div>
                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
                  User Agent
                </label>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)' }}>
                  {activity.user_agent || 'N/A'}
                </div>
              </div>
              <div>
                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
                  Session ID
                </label>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', fontFamily: 'monospace' }}>
                  {activity.session_id || 'N/A'}
                </div>
              </div>
              <div>
                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
                  Reference
                </label>
                <div style={{ fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-primary)' }}>
                  {activity.reference_id} ({activity.reference_type})
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* Description */}
        <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
          <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
            Description
          </label>
          <div style={{
            fontSize: 'var(--sap-font-body)',
            color: 'var(--theme-text-primary)',
            backgroundColor: 'var(--theme-bg-secondary)',
            padding: 'var(--sap-space-sm)',
            borderRadius: 'var(--sap-border-radius)',
            border: '1px solid var(--theme-border-secondary)',
          }}>
            {activity.description || activity.formatted_description}
          </div>
        </div>

        {/* Changes (if any) */}
        {activity.changes_summary && Object.keys(activity.changes_summary).length > 0 && (
          <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
            <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
              Changes Made
            </label>
            <div style={{
              backgroundColor: 'var(--theme-bg-secondary)',
              padding: 'var(--sap-space-sm)',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid var(--theme-border-secondary)',
            }}>
              {Object.entries(activity.changes_summary).map(([field, change]: [string, any]) => (
                <div key={field} style={{ marginBottom: 'var(--sap-space-xs)' }}>
                  <div style={{ fontSize: 'var(--sap-font-caption)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
                    {field.replace(/_/g, ' ').toUpperCase()}
                  </div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)' }}>
                    <span style={{ textDecoration: 'line-through', color: 'var(--theme-error)' }}>
                      {change.old}
                    </span>
                    {' → '}
                    <span style={{ color: 'var(--theme-success)' }}>
                      {change.new}
                    </span>
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}

        {/* Metadata */}
        {activity.metadata && (
          <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
            <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
              Additional Metadata
            </label>
            <pre style={{
              fontSize: 'var(--sap-font-caption)',
              color: 'var(--theme-text-primary)',
              backgroundColor: 'var(--theme-bg-secondary)',
              padding: 'var(--sap-space-sm)',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid var(--theme-border-secondary)',
              overflow: 'auto',
              margin: 0,
            }}>
              {JSON.stringify(activity.metadata, null, 2)}
            </pre>
          </div>
        )}

        {/* Review Section (if requires review) */}
        {activity.requires_review && !activity.reviewed_at && (
          <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
            <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
              Review Notes
            </label>
            <textarea
              value={reviewNotes}
              onChange={(e) => setReviewNotes(e.target.value)}
              placeholder="Add review notes..."
              style={{
                width: '100%',
                minHeight: '80px',
                padding: 'var(--sap-space-sm)',
                border: '1px solid var(--theme-border-primary)',
                borderRadius: 'var(--sap-border-radius)',
                backgroundColor: 'var(--theme-input-bg)',
                color: 'var(--theme-text-primary)',
                fontSize: 'var(--sap-font-body)',
                resize: 'vertical',
              }}
            />
            <div style={{ marginTop: 'var(--sap-space-sm)', display: 'flex', gap: 'var(--sap-space-sm)' }}>
              <SAPButton
                variant="primary"
                size="sm"
                onClick={handleSubmitReview}
                disabled={isSubmitting}
                icon={isSubmitting ? <Loader2 size={16} className="animate-spin" /> : <Check size={16} />}
              >
                Mark as Reviewed
              </SAPButton>
              <SAPButton variant="ghost" size="sm" onClick={onClose}>
                Cancel
              </SAPButton>
            </div>
          </div>
        )}

        {/* Review History (if reviewed) */}
        {activity.reviewed_at && (
          <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
            <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
              Review History
            </label>
            <div style={{
              backgroundColor: 'var(--theme-bg-secondary)',
              padding: 'var(--sap-space-sm)',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid var(--theme-border-secondary)',
            }}>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-primary)' }}>
                Reviewed by {activity.reviewer?.name} on {format(new Date(activity.reviewed_at), 'PPP p')}
              </div>
              {activity.review_notes && (
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', marginTop: 'var(--sap-space-xs)' }}>
                  Notes: {activity.review_notes}
                </div>
              )}
            </div>
          </div>
        )}
      </div>
    </div>
  );
};

// Activity Table Row Component
const ActivityTableRow = ({
  activity,
  onView,
  onMarkAsReviewed,
}: {
  activity: any;
  onView: (activity: any) => void;
  onMarkAsReviewed: (activity: any, notes: string) => void;
}) => {
  const [showDetails, setShowDetails] = useState(false);

  const getActivityIcon = () => {
    switch (activity.activity_type) {
      case 'booking_created': return <FileText size={16} />;
      case 'booking_approved': return <CheckCircle size={16} />;
      case 'booking_rejected': return <X size={16} />;
      case 'booking_cancelled': return <X size={16} />;
      case 'booking_dispatched': return <ActivityIcon size={16} />;
      case 'booking_completed': return <CheckCircle size={16} />;
      case 'vehicle_created': return <Truck size={16} />;
      case 'vehicle_updated': return <Edit size={16} />;
      case 'driver_created': return <User size={16} />;
      case 'driver_updated': return <Edit size={16} />;
      case 'user_login': return <User size={16} />;
      case 'user_logout': return <User size={16} />;
      case 'permission_changed': return <Shield size={16} />;
      case 'system_config_updated': return <Settings size={16} />;
      case 'report_generated': return <FileText size={16} />;
      case 'data_exported': return <Download size={16} />;
      case 'security_event': return <AlertTriangle size={16} />;
      case 'compliance_audit': return <ClipboardList size={16} />;
      default: return <Info size={16} />;
    }
  };

  const getActivityColor = () => {
    switch (activity.severity) {
      case 'critical': return 'var(--theme-error)';
      case 'high': return 'var(--theme-warning)';
      case 'medium': return 'var(--theme-info)';
      case 'low': return 'var(--theme-success)';
      default: return 'var(--theme-text-secondary)';
    }
  };

  return (
    <>
      <tr style={{ borderBottom: '1px solid var(--theme-border-secondary)' }}>
        <td style={{ padding: 'var(--sap-space-sm)', fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-primary)' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            <div style={{ color: getActivityColor() }}>
              {getActivityIcon()}
            </div>
            <div>
              <div style={{ fontWeight: '500' }}>
                {activity.activity_type.replace(/_/g, ' ').toUpperCase()}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)' }}>
                {activity.formatted_description}
              </div>
            </div>
          </div>
        </td>
        <td style={{ padding: 'var(--sap-space-sm)', fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-primary)' }}>
          {activity.user?.name || 'System'}
        </td>
        <td style={{ padding: 'var(--sap-space-sm)', fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-primary)' }}>
          {activity.reference_id && (
            <span style={{ fontFamily: 'monospace', fontSize: 'var(--sap-font-caption)' }}>
              {activity.reference_id}
            </span>
          )}
        </td>
        <td style={{ padding: 'var(--sap-space-sm)' }}>
          <ActivityStatusBadge status={activity.status} severity={activity.severity} />
        </td>
        <td style={{ padding: 'var(--sap-space-sm)', fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-primary)' }}>
          {format(new Date(activity.created_at), 'MMM d, HH:mm')}
        </td>
        <td style={{ padding: 'var(--sap-space-sm)' }}>
          <div style={{ display: 'flex', gap: 'var(--sap-space-xs)' }}>
            <SAPButton
              variant="ghost"
              size="sm"
              onClick={() => onView(activity)}
              icon={<Eye size={14} />}
            />
            {activity.requires_review && !activity.reviewed_at && (
              <SAPButton
                variant="ghost"
                size="sm"
                onClick={() => onMarkAsReviewed(activity, '')}
                icon={<Check size={14} />}
                title="Mark as Reviewed"
              />
            )}
          </div>
        </td>
      </tr>

      {showDetails && (
        <tr>
          <td colSpan={6} style={{ padding: 0, borderBottom: '1px solid var(--theme-border-secondary)' }}>
            <div style={{
              backgroundColor: 'var(--theme-bg-secondary)',
              padding: 'var(--sap-space-md)',
              margin: 'var(--sap-space-sm)',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid var(--theme-border-tertiary)',
            }}>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: 'var(--sap-space-md)' }}>
                <div>
                  <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
                    IP Address
                  </label>
                  <div style={{ fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-primary)' }}>
                    {activity.ip_address || 'N/A'}
                  </div>
                </div>
                <div>
                  <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
                    User Agent
                  </label>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)' }}>
                    {activity.user_agent || 'N/A'}
                  </div>
                </div>
                <div>
                  <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', display: 'block', marginBottom: '2px' }}>
                    Session ID
                  </label>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)', fontFamily: 'monospace' }}>
                    {activity.session_id || 'N/A'}
                  </div>
                </div>
              </div>
            </div>
          </td>
        </tr>
      )}
    </>
  );
};

// Main Activities Page Component
interface FleetManagementActivitiesProps extends PageProps {
  activities: {
    data: any[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  activityTypes: string[];
  severities: string[];
  statuses: string[];
  users: any[];
  filters: any;
}

export default function FleetManagementActivities({
  auth,
  activities,
  activityTypes,
  severities,
  statuses,
  users,
  filters,
}: FleetManagementActivitiesProps) {
  const [selectedActivity, setSelectedActivity] = useState<any>(null);
  const [isDetailModalOpen, setIsDetailModalOpen] = useState(false);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedTypes, setSelectedTypes] = useState<string[]>(filters.activity_type ? [filters.activity_type] : []);
  const [selectedSeverities, setSelectedSeverities] = useState<string[]>(filters.severity ? [filters.severity] : []);
  const [selectedStatuses, setSelectedStatuses] = useState<string[]>(filters.status ? [filters.status] : []);
  const [selectedUsers, setSelectedUsers] = useState<string[]>(filters.user_id ? [filters.user_id] : []);
  const [dateFrom, setDateFrom] = useState(filters.date_from || '');
  const [dateTo, setDateTo] = useState(filters.date_to || '');

  const handleRefresh = async () => {
    setIsRefreshing(true);
    try {
      await router.reload();
    } catch (error) {
      console.error('Failed to refresh activities:', error);
    } finally {
      setTimeout(() => setIsRefreshing(false), 500);
    }
  };

  const handleFilterSubmit = () => {
    const params = new URLSearchParams();

    if (searchTerm) params.append('search', searchTerm);
    if (selectedTypes.length > 0) params.append('activity_type', selectedTypes[0]);
    if (selectedSeverities.length > 0) params.append('severity', selectedSeverities[0]);
    if (selectedStatuses.length > 0) params.append('status', selectedStatuses[0]);
    if (selectedUsers.length > 0) params.append('user_id', selectedUsers[0]);
    if (dateFrom) params.append('date_from', dateFrom);
    if (dateTo) params.append('date_to', dateTo);

    router.visit(`/fleet-management/activities?${params.toString()}`);
  };

  const handleViewActivity = (activity: any) => {
    setSelectedActivity(activity);
    setIsDetailModalOpen(true);
  };

  const handleMarkAsReviewed = async (activity: any, notes: string) => {
    try {
      await axios.post(`/fleet-management/activities/${activity.id}/review`, {
        review_notes: notes,
      });
      await router.reload();
    } catch (error) {
      console.error('Failed to mark as reviewed:', error);
    }
  };

  const handleExport = async (format: string) => {
    try {
      await axios.post('/fleet-management/activities/export', {
        format,
        ...filters,
      });
      // Show success message or handle response
    } catch (error) {
      console.error('Failed to export activities:', error);
    }
  };

  const handleArchive = async () => {
    try {
      await axios.post('/fleet-management/activities/archive', {
        days_old: 90,
      });
      await router.reload();
    } catch (error) {
      console.error('Failed to archive activities:', error);
    }
  };

  return (
    <DashboardLayout
      title="Activity Logs"
      subtitle="Comprehensive audit trail and system activities"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/fleet-management"
      actions={
        <>
          <SAPButton
            variant="ghost"
            size="sm"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            Refresh
          </SAPButton>
          <SAPButton
            variant="ghost"
            size="sm"
            onClick={() => handleExport('csv')}
            icon={<Download size={16} />}
          >
            Export
          </SAPButton>
          <SAPButton
            variant="ghost"
            size="sm"
            onClick={handleArchive}
            icon={<Archive size={16} />}
          >
            Archive Old
          </SAPButton>
        </>
      }
    >
      <Head title="Fleet Management - Activity Logs" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Filters Card */}
        <SAPCard title="Filters" subtitle="Filter activities by various criteria">
          <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
            gap: 'var(--sap-space-md)',
            marginBottom: 'var(--sap-space-md)',
          }}>
            <SAPInput
              placeholder="Search activities..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              icon={<Search size={16} />}
            />

            <SAPSelect
              placeholder="Activity Type"
              value={selectedTypes[0] || ''}
              onChange={(value) => setSelectedTypes(value ? [value] : [])}
              options={activityTypes.map(type => ({ value: type, label: type.replace(/_/g, ' ').toUpperCase() }))}
            />

            <SAPSelect
              placeholder="Severity"
              value={selectedSeverities[0] || ''}
              onChange={(value) => setSelectedSeverities(value ? [value] : [])}
              options={severities.map(severity => ({ value: severity, label: severity.toUpperCase() }))}
            />

            <SAPSelect
              placeholder="Status"
              value={selectedStatuses[0] || ''}
              onChange={(value) => setSelectedStatuses(value ? [value] : [])}
              options={statuses.map(status => ({ value: status, label: status.toUpperCase() }))}
            />

            <SAPSelect
              placeholder="User"
              value={selectedUsers[0] || ''}
              onChange={(value) => setSelectedUsers(value ? [value] : [])}
              options={users.map(user => ({ value: user.id.toString(), label: user.name }))}
            />

            <SAPInput
              type="date"
              placeholder="From Date"
              value={dateFrom}
              onChange={(e) => setDateFrom(e.target.value)}
            />

            <SAPInput
              type="date"
              placeholder="To Date"
              value={dateTo}
              onChange={(e) => setDateTo(e.target.value)}
            />
          </div>

          <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
            <SAPButton variant="primary" size="sm" onClick={handleFilterSubmit} icon={<Filter size={16} />}>
              Apply Filters
            </SAPButton>
            <SAPButton
              variant="ghost"
              size="sm"
              onClick={() => {
                setSearchTerm('');
                setSelectedTypes([]);
                setSelectedSeverities([]);
                setSelectedStatuses([]);
                setSelectedUsers([]);
                setDateFrom('');
                setDateTo('');
                router.visit('/fleet-management/activities');
              }}
            >
              Clear Filters
            </SAPButton>
          </div>
        </SAPCard>

        {/* Activities Table */}
        <SAPCard title={`Activities (${activities.total})`} subtitle="System activities and audit trail">
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr style={{ backgroundColor: 'var(--theme-bg-secondary)', borderBottom: '2px solid var(--theme-border-primary)' }}>
                  <th style={{ padding: 'var(--sap-space-sm)', textAlign: 'left', fontSize: 'var(--sap-font-caption)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
                    Activity
                  </th>
                  <th style={{ padding: 'var(--sap-space-sm)', textAlign: 'left', fontSize: 'var(--sap-font-caption)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
                    User
                  </th>
                  <th style={{ padding: 'var(--sap-space-sm)', textAlign: 'left', fontSize: 'var(--sap-font-caption)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
                    Reference
                  </th>
                  <th style={{ padding: 'var(--sap-space-sm)', textAlign: 'left', fontSize: 'var(--sap-font-caption)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
                    Status
                  </th>
                  <th style={{ padding: 'var(--sap-space-sm)', textAlign: 'left', fontSize: 'var(--sap-font-caption)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
                    Timestamp
                  </th>
                  <th style={{ padding: 'var(--sap-space-sm)', textAlign: 'left', fontSize: 'var(--sap-font-caption)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody>
                {activities.data.length > 0 ? (
                  activities.data.map((activity) => (
                    <ActivityTableRow
                      key={activity.id}
                      activity={activity}
                      onView={handleViewActivity}
                      onMarkAsReviewed={handleMarkAsReviewed}
                    />
                  ))
                ) : (
                  <tr>
                    <td colSpan={6} style={{
                      padding: 'var(--sap-space-lg)',
                      textAlign: 'center',
                      color: 'var(--theme-text-secondary)',
                      fontStyle: 'italic',
                    }}>
                      No activities found matching the current filters
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>

          {/* Pagination */}
          {activities.last_page > 1 && (
            <div style={{
              display: 'flex',
              justifyContent: 'center',
              alignItems: 'center',
              gap: 'var(--sap-space-sm)',
              marginTop: 'var(--sap-space-lg)',
              paddingTop: 'var(--sap-space-lg)',
              borderTop: '1px solid var(--theme-border-secondary)',
            }}>
              <SAPButton
                variant="ghost"
                size="sm"
                disabled={activities.current_page <= 1}
                onClick={() => router.visit(`/fleet-management/activities?page=${activities.current_page - 1}`)}
                icon={<ChevronLeft size={16} />}
              >
                Previous
              </SAPButton>

              <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)' }}>
                Page {activities.current_page} of {activities.last_page}
              </span>

              <SAPButton
                variant="ghost"
                size="sm"
                disabled={activities.current_page >= activities.last_page}
                onClick={() => router.visit(`/fleet-management/activities?page=${activities.current_page + 1}`)}
                icon={<ChevronRight size={16} />}
              >
                Next
              </SAPButton>
            </div>
          )}
        </SAPCard>

        {/* Activity Statistics */}
        <div style={{
          display: 'grid',
          gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
          gap: 'var(--sap-space-md)',
        }}>
          <SAPCard title="Activity Summary" subtitle="Quick statistics overview">
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-secondary)' }}>Total Activities</span>
                <span style={{ fontSize: 'var(--sap-font-body)', fontWeight: '600', color: 'var(--theme-text-primary)' }}>
                  {activities.total}
                </span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-secondary)' }}>Requiring Review</span>
                <span style={{ fontSize: 'var(--sap-font-body)', fontWeight: '600', color: 'var(--theme-warning)' }}>
                  {activities.data.filter((a: any) => a.requires_review && !a.reviewed_at).length}
                </span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: 'var(--sap-font-body)', color: 'var(--theme-text-secondary)' }}>Sensitive Activities</span>
                <span style={{ fontSize: 'var(--sap-font-body)', fontWeight: '600', color: 'var(--theme-error)' }}>
                  {activities.data.filter((a: any) => a.is_sensitive).length}
                </span>
              </div>
            </div>
          </SAPCard>

          <SAPCard title="Activity Types" subtitle="Distribution by type">
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
              {activityTypes.slice(0, 5).map((type) => {
                const count = activities.data.filter((a: any) => a.activity_type === type).length;
                const percentage = activities.total > 0 ? (count / activities.total) * 100 : 0;
                return (
                  <div key={type} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)' }}>
                      {type.replace(/_/g, ' ')}
                    </span>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                      <div style={{
                        width: '60px',
                        height: '4px',
                        backgroundColor: 'var(--theme-bg-tertiary)',
                        borderRadius: '2px',
                        overflow: 'hidden',
                      }}>
                        <div style={{
                          width: `${percentage}%`,
                          height: '100%',
                          backgroundColor: 'var(--theme-primary)',
                          borderRadius: '2px',
                        }} />
                      </div>
                      <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-primary)' }}>
                        {count}
                      </span>
                    </div>
                  </div>
                );
              })}
            </div>
          </SAPCard>

          <SAPCard title="Severity Levels" subtitle="Distribution by severity">
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
              {severities.map((severity) => {
                const count = activities.data.filter((a: any) => a.severity === severity).length;
                const percentage = activities.total > 0 ? (count / activities.total) * 100 : 0;
                const color = severity === 'critical' ? 'var(--theme-error)' :
                             severity === 'high' ? 'var(--theme-warning)' :
                             severity === 'medium' ? 'var(--theme-info)' : 'var(--theme-success)';
                return (
                  <div key={severity} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-secondary)' }}>
                      {severity.toUpperCase()}
                    </span>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                      <div style={{
                        width: '60px',
                        height: '4px',
                        backgroundColor: 'var(--theme-bg-tertiary)',
                        borderRadius: '2px',
                        overflow: 'hidden',
                      }}>
                        <div style={{
                          width: `${percentage}%`,
                          height: '100%',
                          backgroundColor: color,
                          borderRadius: '2px',
                        }} />
                      </div>
                      <span style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--theme-text-primary)' }}>
                        {count}
                      </span>
                    </div>
                  </div>
                );
              })}
            </div>
          </SAPCard>
        </div>
      </div>

      {/* Activity Detail Modal */}
      <ActivityDetailModal
        activity={selectedActivity}
        isOpen={isDetailModalOpen}
        onClose={() => {
          setIsDetailModalOpen(false);
          setSelectedActivity(null);
        }}
        onMarkAsReviewed={handleMarkAsReviewed}
      />
    </DashboardLayout>
  );
}
