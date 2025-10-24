import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPAlert,
  SAPFilterCard
} from '@/components/sap';
import { 
  Shield, 
  AlertTriangle, 
  Search, 
  Filter,
  Eye,
  CheckCircle,
  Clock,
  User,
  MapPin,
  RefreshCw,
  Loader2
} from 'lucide-react';

interface SecurityEvent {
  id: number;
  event_type: string;
  severity: string;
  description: string;
  user_id?: number;
  user?: {
    name: string;
    email: string;
  };
  ip_address: string;
  user_agent?: string;
  resolved: boolean;
  resolved_at?: string;
  resolved_by?: number;
  created_at: string;
  metadata?: any;
}

interface SecurityEventsProps extends PageProps {
  events: {
    data: SecurityEvent[];
    total: number;
    current_page?: number;
    last_page?: number;
  };
  eventTypes: Record<string, string>;
  severities: Record<string, string>;
  filters: {
    event_type: string | null;
    severity: string | null;
    resolved: boolean | null;
    search: string | null;
  };
  error?: string;
}

export default function SecurityEvents({ 
  auth, 
  events, 
  eventTypes, 
  severities, 
  filters,
  error 
}: SecurityEventsProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedEventType, setSelectedEventType] = useState(filters.event_type || 'all');
  const [selectedSeverity, setSelectedSeverity] = useState(filters.severity || 'all');
  const [selectedStatus, setSelectedStatus] = useState(
    filters.resolved === null ? 'all' : filters.resolved ? 'resolved' : 'unresolved'
  );
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleSearch = () => {
    const params: any = {};
    
    if (searchTerm) params.search = searchTerm;
    if (selectedEventType !== 'all') params.event_type = selectedEventType;
    if (selectedSeverity !== 'all') params.severity = selectedSeverity;
    if (selectedStatus !== 'all') params.resolved = selectedStatus === 'resolved';

    router.get('/admin/security/events', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleReset = () => {
    setSearchTerm('');
    setSelectedEventType('all');
    setSelectedSeverity('all');
    setSelectedStatus('all');
    
    router.get('/admin/security/events', {}, {
      preserveState: true,
      replace: true,
    });
  };

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500); // Small delay for UX
      }
    });
  };

  const getSeverityBadgeVariant = (severity: string) => {
    switch (severity.toLowerCase()) {
      case 'critical':
        return 'error';
      case 'high':
        return 'error';
      case 'medium':
        return 'warning';
      case 'low':
        return 'info';
      default:
        return 'neutral';
    }
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleString();
  };

  const eventsData = events?.data || [];
  const totalEvents = events?.total || 0;

  return (
    <DashboardLayout
      title="Security Events"
      subtitle="Monitor and manage security events and incidents"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Security', href: '/admin/security' },
        { label: 'Events' }
      ]}
      actions={
        <SAPButton 
          variant="secondary"
          onClick={handleRefresh}
          disabled={isRefreshing}
          icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
        >
          {isRefreshing ? 'Refreshing...' : 'Refresh'}
        </SAPButton>
      }
    >
      <Head title="Security Events - Admin" />
      
      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Error State */}
        {error && (
          <SAPAlert
            variant="error"
            title="Error Loading Security Events"
            description={error}
            icon={<AlertTriangle size={16} />}
          />
        )}

        {/* Filters */}
        <SAPFilterCard
          title="Filters"
          subtitle="Filter security events by type, severity, and status"
          fields={[
            {
              name: 'search',
              label: 'Search',
              type: 'search',
              placeholder: 'Search events...',
              value: searchTerm,
              onChange: setSearchTerm,
              onKeyDown: (e) => e.key === 'Enter' && handleSearch()
            },
            {
              name: 'eventType',
              label: 'Event Type',
              type: 'select',
              value: selectedEventType,
              onChange: setSelectedEventType,
              options: [
                { value: 'all', label: 'All types' },
                ...Object.entries(eventTypes).map(([key, label]) => ({ value: key, label }))
              ]
            },
            {
              name: 'severity',
              label: 'Severity',
              type: 'select',
              value: selectedSeverity,
              onChange: setSelectedSeverity,
              options: [
                { value: 'all', label: 'All severities' },
                ...Object.entries(severities).map(([key, label]) => ({ value: key, label }))
              ]
            },
            {
              name: 'status',
              label: 'Status',
              type: 'select',
              value: selectedStatus,
              onChange: setSelectedStatus,
              options: [
                { value: 'all', label: 'All statuses' },
                { value: 'resolved', label: 'Resolved' },
                { value: 'unresolved', label: 'Unresolved' }
              ]
            }
          ]}
          onSearch={handleSearch}
          onReset={handleReset}
        />

        {/* Events List */}
        <SAPCard
          title={`Security Events (${totalEvents})`}
          subtitle="Recent security events and incidents"
        >
          {eventsData.length > 0 ? (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              {eventsData.map((event) => (
                <div 
                  key={event.id} 
                  style={{
                    padding: 'var(--sap-space-md)',
                    border: '1px solid var(--sap-border-color)',
                    borderRadius: 'var(--sap-border-radius)',
                    backgroundColor: 'var(--sap-background-color)',
                    transition: 'background-color 0.2s ease',
                    cursor: 'pointer'
                  }}
                  onMouseEnter={(e) => {
                    e.currentTarget.style.backgroundColor = 'var(--sap-hover-background)';
                  }}
                  onMouseLeave={(e) => {
                    e.currentTarget.style.backgroundColor = 'var(--sap-background-color)';
                  }}
                >
                  <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between' }}>
                    <div style={{ flex: 1 }}>
                      <div style={{ 
                        display: 'flex', 
                        alignItems: 'center', 
                        gap: 'var(--sap-space-sm)', 
                        marginBottom: 'var(--sap-space-sm)' 
                      }}>
                        <SAPBadge variant={getSeverityBadgeVariant(event.severity)}>
                          {severities[event.severity] || event.severity}
                        </SAPBadge>
                        <SAPBadge variant="neutral">
                          {eventTypes[event.event_type] || event.event_type}
                        </SAPBadge>
                        {event.resolved ? (
                          <SAPBadge variant="success" icon={<CheckCircle size={12} />}>
                            Resolved
                          </SAPBadge>
                        ) : (
                          <SAPBadge variant="warning" icon={<Clock size={12} />}>
                            Open
                          </SAPBadge>
                        )}
                      </div>
                      
                      <p style={{ 
                        fontWeight: '500', 
                        marginBottom: 'var(--sap-space-sm)',
                        color: 'var(--auth-gray-900)',
                        fontSize: 'var(--sap-font-body)'
                      }}>
                        {event.description}
                      </p>
                      
                      <div style={{ 
                        display: 'flex', 
                        alignItems: 'center', 
                        gap: 'var(--sap-space-md)', 
                        fontSize: 'var(--sap-font-caption)',
                        color: 'var(--auth-gray-700)'
                      }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                          <Clock size={12} />
                          <span>{formatDate(event.created_at)}</span>
                        </div>
                        
                        {event.user && (
                          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                            <User size={12} />
                            <span>{event.user.name}</span>
                          </div>
                        )}
                        
                        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                          <MapPin size={12} />
                          <span>{event.ip_address}</span>
                        </div>
                      </div>
                    </div>
                    
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                      <SAPButton
                        variant="ghost"
                        onClick={() => router.get(`/admin/security/events/${event.id}`)}
                        icon={<Eye size={16} />}
                      >
                        View
                      </SAPButton>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <div style={{ 
              textAlign: 'center', 
              padding: 'var(--sap-space-xl) var(--sap-space-lg)',
              color: 'var(--auth-gray-600)'
            }}>
              <Shield size={48} style={{ margin: '0 auto var(--sap-space-md)', color: 'var(--auth-gray-400)' }} />
              <p style={{ fontSize: 'var(--sap-font-body)', marginBottom: 'var(--sap-space-sm)' }}>
                {error ? 'Unable to load security events' : 'No security events found'}
              </p>
              {!error && (
                <p style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
                  Try adjusting your filters or check back later.
                </p>
              )}
            </div>
          )}
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}