import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { PageProps } from '@/types';
import { SAPCard, SAPButton, SAPBadge, SAPAlert, SAPTextarea, SAPInput } from '@/components/sap';
import {
  Shield,
  AlertTriangle,
  Activity,
  Eye,
  CheckCircle,
  XCircle,
  Clock,
  User,
  Globe,
  Monitor,
  Calendar,
  FileText,
  ArrowLeft,
} from 'lucide-react';

interface SecurityEvent {
  id: number;
  event_type: string;
  event_type_label: string;
  severity: string;
  severity_label: string;
  severity_color: string;
  user_id?: number;
  user?: {
    id: number;
    name: string;
    email: string;
    personal_number: string;
  };
  ip_address?: string;
  user_agent?: string;
  details?: any;
  resolved: boolean;
  resolved_at?: string;
  resolved_by?: number;
  resolved_by_user?: {
    id: number;
    name: string;
    personal_number: string;
  };
  resolution_notes?: string;
  created_at: string;
  updated_at: string;
}

interface SecurityEventDetailProps extends PageProps {
  event: SecurityEvent;
}

export default function EventDetail({ auth, event }: SecurityEventDetailProps) {
  const [isResolving, setIsResolving] = useState(false);

  const { data, setData, post, processing, errors } = useForm({
    resolution_notes: '',
  });

  const handleResolve = () => {
    setIsResolving(true);
    post(`/admin/security/events/${event.id}/resolve`, {
      onSuccess: () => {
        setIsResolving(false);
      },
      onError: () => {
        setIsResolving(false);
      },
    });
  };

  const getSeverityVariant = (severity: string) => {
    switch (severity) {
      case 'critical':
        return 'error';
      case 'high':
        return 'warning';
      case 'medium':
        return 'info';
      case 'low':
        return 'neutral';
      default:
        return 'neutral';
    }
  };

  const getSeverityIcon = (severity: string) => {
    switch (severity) {
      case 'critical':
        return <AlertTriangle size={20} />;
      case 'high':
        return <AlertTriangle size={20} />;
      case 'medium':
        return <Activity size={20} />;
      case 'low':
        return <Activity size={20} />;
      default:
        return <Shield size={20} />;
    }
  };

  return (
    <DashboardLayout
      title={`Security Event #${event.id}`}
      subtitle={event.event_type_label}
      breadcrumbs={[
        { label: 'Security', href: '/admin/security/dashboard' },
        { label: 'Events', href: '/admin/security/events' },
        { label: `Event #${event.id}` },
      ]}
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant='secondary'
            onClick={() => router.visit('/admin/security/events')}
            icon={<ArrowLeft size={16} />}
          >
            Back to Events
          </SAPButton>
          {!event.resolved && (
            <SAPButton
              variant='primary'
              onClick={handleResolve}
              disabled={processing || isResolving}
              icon={<CheckCircle size={16} />}
            >
              {processing || isResolving ? 'Resolving...' : 'Resolve Event'}
            </SAPButton>
          )}
        </div>
      }
    >
      <Head title={`Security Event #${event.id} - Admin`} />

      {/* Event Overview */}
      <SAPCard title='Event Overview' subtitle='Basic information about this security event'>
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))',
            gap: 'var(--sap-space-lg)',
          }}
        >
          <div>
            <div
              style={{
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-sm)',
                marginBottom: 'var(--sap-space-md)',
              }}
            >
              {getSeverityIcon(event.severity)}
              <div>
                <div
                  style={{
                    fontWeight: 'var(--auth-font-semibold)',
                    fontSize: 'var(--sap-font-header-4)',
                  }}
                >
                  {event.event_type_label}
                </div>
                <SAPBadge variant={getSeverityVariant(event.severity)}>
                  {event.severity_label} Severity
                </SAPBadge>
              </div>
            </div>

            <div
              style={{
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-sm)',
                marginBottom: 'var(--sap-space-sm)',
              }}
            >
              <Calendar size={16} style={{ color: 'var(--auth-gray-600)' }} />
              <div>
                <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                  {event.created_at ? new Date(event.created_at).toLocaleDateString() : 'N/A'}
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  {event.created_at ? new Date(event.created_at).toLocaleTimeString() : 'N/A'}
                </div>
              </div>
            </div>

            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
              {event.resolved ? (
                <CheckCircle size={16} style={{ color: 'var(--sap-success)' }} />
              ) : (
                <XCircle size={16} style={{ color: 'var(--sap-warning)' }} />
              )}
              <div>
                <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                  {event.resolved ? 'Resolved' : 'Open'}
                </div>
                {event.resolved && event.resolved_at && (
                  <div
                    style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}
                  >
                    {event.resolved_at
                      ? `${new Date(event.resolved_at).toLocaleDateString()} at ${new Date(event.resolved_at).toLocaleTimeString()}`
                      : 'N/A'}
                  </div>
                )}
              </div>
            </div>
          </div>

          <div>
            {event.user && (
              <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                <div
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-sm)',
                    marginBottom: 'var(--sap-space-xs)',
                  }}
                >
                  <User size={16} style={{ color: 'var(--auth-gray-600)' }} />
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>Associated User</span>
                </div>
                <div style={{ paddingLeft: 'var(--sap-space-lg)' }}>
                  <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>{event.user.name}</div>
                  <div
                    style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}
                  >
                    {event.user.personal_number} • {event.user.email}
                  </div>
                </div>
              </div>
            )}

            {event.ip_address && (
              <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                <div
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-sm)',
                    marginBottom: 'var(--sap-space-xs)',
                  }}
                >
                  <Globe size={16} style={{ color: 'var(--auth-gray-600)' }} />
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>IP Address</span>
                </div>
                <div style={{ paddingLeft: 'var(--sap-space-lg)', fontFamily: 'monospace' }}>
                  {event.ip_address}
                </div>
              </div>
            )}

            {event.user_agent && (
              <div>
                <div
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-sm)',
                    marginBottom: 'var(--sap-space-xs)',
                  }}
                >
                  <Monitor size={16} style={{ color: 'var(--auth-gray-600)' }} />
                  <span style={{ fontWeight: 'var(--auth-font-medium)' }}>User Agent</span>
                </div>
                <div
                  style={{
                    paddingLeft: 'var(--sap-space-lg)',
                    fontSize: 'var(--sap-font-caption)',
                    color: 'var(--auth-gray-700)',
                    wordBreak: 'break-all',
                  }}
                >
                  {event.user_agent}
                </div>
              </div>
            )}
          </div>
        </div>
      </SAPCard>

      {/* Event Details */}
      {event.details && Object.keys(event.details).length > 0 && (
        <SAPCard title='Event Details' subtitle='Additional information captured with this event'>
          <div
            style={{
              background: 'var(--auth-gray-50)',
              padding: 'var(--sap-space-md)',
              borderRadius: 'var(--sap-border-radius-medium)',
              border: '1px solid var(--auth-gray-200)',
            }}
          >
            <pre
              style={{
                margin: 0,
                fontFamily: 'monospace',
                fontSize: 'var(--sap-font-caption)',
                whiteSpace: 'pre-wrap',
                wordBreak: 'break-word',
              }}
            >
              {JSON.stringify(event.details, null, 2)}
            </pre>
          </div>
        </SAPCard>
      )}

      {/* Resolution Information */}
      {event.resolved && (
        <SAPCard
          title='Resolution Information'
          subtitle='Details about how this event was resolved'
        >
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))',
              gap: 'var(--sap-space-lg)',
            }}
          >
            <div>
              <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                <span
                  style={{ fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-700)' }}
                >
                  Resolved At:
                </span>
                <div style={{ marginTop: 'var(--sap-space-xs)' }}>
                  {event.resolved_at ? new Date(event.resolved_at).toLocaleString() : 'N/A'}
                </div>
              </div>

              {event.resolved_by_user && (
                <div>
                  <span
                    style={{ fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-700)' }}
                  >
                    Resolved By:
                  </span>
                  <div style={{ marginTop: 'var(--sap-space-xs)' }}>
                    {event.resolved_by_user.name} ({event.resolved_by_user.personal_number})
                  </div>
                </div>
              )}
            </div>

            {event.resolution_notes && (
              <div>
                <span
                  style={{ fontWeight: 'var(--auth-font-medium)', color: 'var(--auth-gray-700)' }}
                >
                  Resolution Notes:
                </span>
                <div
                  style={{
                    marginTop: 'var(--sap-space-xs)',
                    padding: 'var(--sap-space-sm)',
                    background: 'var(--auth-gray-50)',
                    borderRadius: 'var(--sap-border-radius-small)',
                    border: '1px solid var(--auth-gray-200)',
                  }}
                >
                  {event.resolution_notes}
                </div>
              </div>
            )}
          </div>
        </SAPCard>
      )}

      {/* Resolution Form */}
      {!event.resolved && (
        <SAPCard title='Resolve Event' subtitle='Mark this security event as resolved'>
          <div style={{ maxWidth: '600px' }}>
            <SAPTextarea
              label='Resolution Notes'
              value={data.resolution_notes}
              onChange={e => setData('resolution_notes', e.target.value)}
              placeholder='Describe how this security event was investigated and resolved...'
              rows={4}
              error={errors.resolution_notes}
            />

            <div style={{ marginTop: 'var(--sap-space-md)' }}>
              <SAPButton
                variant='primary'
                onClick={handleResolve}
                disabled={processing || isResolving}
                icon={<CheckCircle size={16} />}
              >
                {processing || isResolving ? 'Resolving Event...' : 'Resolve Event'}
              </SAPButton>
            </div>
          </div>
        </SAPCard>
      )}

      {/* Quick Actions */}
      <SAPCard title='Related Actions' subtitle='Additional actions for this security event'>
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
            gap: 'var(--sap-space-md)',
          }}
        >
          <SAPButton
            variant='secondary'
            onClick={() => router.visit(`/admin/security/events/${event.id}/incident-report`)}
            icon={<FileText size={16} />}
          >
            Generate Report
          </SAPButton>

          {event.user && (
            <SAPButton
              variant='secondary'
              onClick={() => router.visit(`/admin/users/${event.user.id}`)}
              icon={<User size={16} />}
            >
              View User Profile
            </SAPButton>
          )}

          {event.ip_address && (
            <SAPButton
              variant='secondary'
              onClick={() => router.visit(`/admin/security/events?ip_address=${event.ip_address}`)}
              icon={<Globe size={16} />}
            >
              Events from IP
            </SAPButton>
          )}

          <SAPButton
            variant='secondary'
            onClick={() => router.visit(`/admin/security/events?type=${event.event_type}`)}
            icon={<Activity size={16} />}
          >
            Similar Events
          </SAPButton>
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}
