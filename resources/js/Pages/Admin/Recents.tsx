import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { SAPCard, SAPTable, SAPButton, SAPAlert } from '@/components/sap';
import { Users, UserPlus, Eye, RefreshCw, Loader2, ArrowLeft, Clock } from 'lucide-react';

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

interface RecentsProps extends PageProps {
  recentActivity: RecentActivity;
  error?: string;
}

export default function Recents({ recentActivity, error }: RecentsProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      },
    });
  };

  const recentLoginsColumns = [
    {
      key: 'user',
      label: 'User',
      render: (value: unknown, activity: unknown) => {
        const act = activity as { user_name?: string; user_email?: string };
        return (
          <div>
            <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>{act.user_name}</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              {act.user_email}
            </div>
          </div>
        );
      },
    },
    {
      key: 'last_login',
      label: 'Last Login',
      render: (value: unknown, user: unknown) => {
        const u = user as { last_login_at: string };
        return (
          <div>
            <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
              {new Date(u.last_login_at).toLocaleDateString()}
            </div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              {new Date(u.last_login_at).toLocaleTimeString([], {
                hour: '2-digit',
                minute: '2-digit',
              })}
            </div>
          </div>
        );
      },
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (value: unknown, user: unknown) => {
        const u = user as { id: number };
        return (
          <SAPButton
            variant='action'
            actionType='view'
            onClick={() => router.visit(`/admin/users/${u.id}`)}
            title='View User'
          >
            <Eye size={16} />
          </SAPButton>
        );
      },
    },
  ];

  const recentRegistrationsColumns = [
    {
      key: 'user',
      label: 'User',
      render: (value: unknown, user: unknown) => {
        const u = user as { name: string; email: string };
        return (
          <div>
            <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>{u.name}</div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              {u.email}
            </div>
          </div>
        );
      },
    },
    {
      key: 'registered',
      label: 'Registered',
      render: (value: unknown, user: unknown) => {
        const u = user as { created_at: string };
        return (
          <div>
            <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
              {new Date(u.created_at).toLocaleDateString()}
            </div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              {new Date(u.created_at).toLocaleTimeString([], {
                hour: '2-digit',
                minute: '2-digit',
              })}
            </div>
          </div>
        );
      },
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (value: unknown, user: unknown) => {
        const u = user as { id: number };
        return (
          <SAPButton
            variant='action'
            actionType='view'
            onClick={() => router.visit(`/admin/users/${u.id}`)}
            title='View User'
          >
            <Eye size={16} />
          </SAPButton>
        );
      },
    },
  ];

  return (
    <DashboardLayout
      title='Recent Activities'
      subtitle='Recent user logins and registrations'
      breadcrumbs={[{ label: 'Dashboard', href: '/admin' }, { label: 'Recent Activity' }]}
      actions={
        <>
          <SAPButton
            variant='secondary'
            onClick={() => router.visit('/admin')}
            icon={<ArrowLeft size={16} />}
          >
            Back to Dashboard
          </SAPButton>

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
      <Head title='Recent Activity - Admin' />

      {/* Error Alert */}
      {error && (
        <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
          <SAPAlert variant='error' icon={<Clock size={20} />}>
            <strong>Error:</strong> {error}
          </SAPAlert>
        </div>
      )}

      {/* Recent Activity Tables */}
      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
        {/* Recent Logins */}
        <SAPCard
          title='Recent Logins'
          subtitle={`Latest user login activity (${recentActivity.recent_logins.length} entries)`}
        >
          <SAPTable
            columns={recentLoginsColumns}
            data={recentActivity.recent_logins}
            emptyMessage='No recent logins found'
            emptyIcon={<Users size={48} style={{ opacity: 0.5 }} />}
          />
        </SAPCard>

        {/* Recent Registrations */}
        <SAPCard
          title='Recent Registrations'
          subtitle={`Newly registered users (${recentActivity.recent_registrations.length} entries)`}
        >
          <SAPTable
            columns={recentRegistrationsColumns}
            data={recentActivity.recent_registrations}
            emptyMessage='No recent registrations found'
            emptyIcon={<UserPlus size={48} style={{ opacity: 0.5 }} />}
          />
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}
