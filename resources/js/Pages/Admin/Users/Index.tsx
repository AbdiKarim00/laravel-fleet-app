import { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPMetricTile,
  SAPTable,
  SAPButton,
  SAPFilterCard,
  SAPBadge,
  SAPPagination
} from '@/components/sap';
import {
  Users,
  Plus,
  Edit,
  Trash2,
  Eye,
  Download,
  UserCheck,
  UserX,
  RefreshCw,
  Loader2,
  CheckCircle,
  XCircle,
  Clock,
  Shield
} from 'lucide-react';
import { User } from '@/types';
import ExportButton from '@/components/common/ExportButton';

interface UsersIndexProps extends PageProps {
  users: {
    data: User[];
    links?: any[];
    meta?: any;
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
  };
  filters: {
    search?: string;
    role?: string;
    department?: string;
  };
  roles: Record<string, string>;
}

export default function UsersIndex({ users, filters, roles }: UsersIndexProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedRole, setSelectedRole] = useState(filters.role || 'all');
  const [selectedDepartment, setSelectedDepartment] = useState(filters.department || '');
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [actionLoading, setActionLoading] = useState<number | null>(null);

  // Ensure users is properly structured
  const usersData = users?.data || [];
  const totalUsers = users?.total || users?.meta?.total || usersData.length;
  const currentPage = users?.current_page || users?.meta?.current_page || 1;
  const lastPage = users?.last_page || users?.meta?.last_page || 1;
  const fromRecord = users?.from || users?.meta?.from || (usersData.length > 0 ? 1 : 0);
  const toRecord = users?.to || users?.meta?.to || usersData.length;
  const perPage = users?.per_page || 10;

  // Calculate metrics
  const activeUsers = usersData.filter(user => user.is_active).length;
  const inactiveUsers = usersData.filter(user => !user.is_active).length;
  const recentUsers = usersData.filter(user => {
    const createdAt = new Date(user.created_at);
    const thirtyDaysAgo = new Date();
    thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
    return createdAt > thirtyDaysAgo;
  }).length;

  const handleSearch = () => {
    const params: any = {};

    if (searchTerm) params.search = searchTerm;
    if (selectedRole !== 'all') params.role = selectedRole;
    if (selectedDepartment) params.department = selectedDepartment;

    router.get('/admin/users', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleReset = () => {
    setSearchTerm('');
    setSelectedRole('all');
    setSelectedDepartment('');

    router.get('/admin/users', {}, {
      preserveState: true,
      replace: true,
    });
  };

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => {
        setTimeout(() => setIsRefreshing(false), 500);
      }
    });
  };

  const handlePageChange = (page: number) => {
    const params: any = { page };

    if (searchTerm) params.search = searchTerm;
    if (selectedRole !== 'all') params.role = selectedRole;
    if (selectedDepartment) params.department = selectedDepartment;

    router.get('/admin/users', params, {
      preserveState: true,
      replace: true,
    });
  };

  const handleToggleUserStatus = (userId: number, isActive: boolean) => {
    setActionLoading(userId);

    router.patch(`/admin/users/${userId}/toggle-status`, {
      is_active: isActive,
    }, {
      preserveScroll: true,
      onFinish: () => {
        setActionLoading(null);
      },
      onSuccess: () => {
        router.reload({ only: ['users'] });
      }
    });
  };

  const handleDeleteUser = (userId: number) => {
    setActionLoading(userId);

    router.delete(`/admin/users/${userId}`, {
      preserveScroll: true,
      onFinish: () => {
        setActionLoading(null);
      }
    });
  };

  const getRoleDisplayName = (role: string) => {
    return roles[role] || role;
  };

  const getRoleBadgeVariant = (role: string) => {
    switch (role) {
      case 'system_admin':
        return 'error';
      case 'operational_admin':
        return 'warning';
      case 'driver':
        return 'success';
      case 'employee':
        return 'neutral';
      default:
        return 'neutral';
    }
  };

  const getStatusBadgeVariant = (isActive: boolean) => {
    return isActive ? 'success' : 'neutral';
  };

  const tableColumns = [
    {
      key: 'user',
      label: 'User',
      render: (_: any, user: User) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            {user.name}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {user.email}
          </div>
          {user.personal_number && (
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)' }}>
              {user.personal_number}
            </div>
          )}
        </div>
      )
    },
    {
      key: 'role',
      label: 'Role',
      render: (_: any, user: User) => (
        <SAPBadge variant={getRoleBadgeVariant(user.role)} icon={<Shield size={12} />}>
          {getRoleDisplayName(user.role)}
        </SAPBadge>
      )
    },
    {
      key: 'department',
      label: 'Department',
      render: (_: any, user: User) => (
        <span>{user.department || 'Not Assigned'}</span>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: (_: any, user: User) => (
        <SAPBadge variant={getStatusBadgeVariant(user.is_active)}>
          {user.is_active ? 'Active' : 'Inactive'}
        </SAPBadge>
      )
    },
    {
      key: 'last_login',
      label: 'Last Login',
      render: (_: any, user: User) => (
        <div>
          {user.last_login_at ? (
            <>
              <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                {new Date(user.last_login_at).toLocaleDateString()}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                {new Date(user.last_login_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
              </div>
            </>
          ) : (
            <span style={{ color: 'var(--auth-gray-500)', fontStyle: 'italic' }}>Never</span>
          )}
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (_: any, user: User) => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            onClick={() => router.visit(`/admin/users/${user.id}`)}
            title="View User"
          >
            <Eye size={16} />
          </SAPButton>

          <SAPButton
            variant="action"
            actionType="implement"
            onClick={() => router.visit(`/admin/users/${user.id}/edit`)}
            title="Edit User"
          >
            <Edit size={16} />
          </SAPButton>

          {user.is_active ? (
            <SAPButton
              variant="action"
              actionType="reject"
              onClick={() => handleToggleUserStatus(user.id, false)}
              disabled={actionLoading === user.id}
              title="Deactivate User"
            >
              {actionLoading === user.id ? (
                <Loader2 size={16} className="animate-spin" />
              ) : (
                <UserX size={16} />
              )}
            </SAPButton>
          ) : (
            <SAPButton
              variant="action"
              actionType="approve"
              onClick={() => handleToggleUserStatus(user.id, true)}
              disabled={actionLoading === user.id}
              title="Activate User"
            >
              {actionLoading === user.id ? (
                <Loader2 size={16} className="animate-spin" />
              ) : (
                <UserCheck size={16} />
              )}
            </SAPButton>
          )}

          <SAPButton
            variant="action"
            actionType="reject"
            onClick={() => handleDeleteUser(user.id)}
            disabled={actionLoading === user.id}
            title="Delete User"
          >
            {actionLoading === user.id ? (
              <Loader2 size={16} className="animate-spin" />
            ) : (
              <Trash2 size={16} />
            )}
          </SAPButton>
        </div>
      )
    }
  ];

  const filterFields = [
    {
      key: 'search',
      label: 'Search',
      type: 'search' as const,
      placeholder: 'Search users...',
      value: searchTerm,
      onChange: setSearchTerm
    },
    {
      key: 'role',
      label: 'Role',
      type: 'select' as const,
      value: selectedRole,
      onChange: setSelectedRole,
      options: [
        { value: 'all', label: 'All roles' },
        ...Object.entries(roles).map(([key, label]) => ({ value: key, label }))
      ]
    },
    {
      key: 'department',
      label: 'Department',
      type: 'text' as const,
      placeholder: 'Filter by department...',
      value: selectedDepartment,
      onChange: setSelectedDepartment
    }
  ];

  return (
    <DashboardLayout
      title="User Management"
      subtitle="Manage system users, roles, and permissions"
      breadcrumbs={[
        { label: 'Users' }
      ]}
      actions={
        <>
          <SAPButton
            variant="secondary"
            onClick={handleRefresh}
            disabled={isRefreshing}
            icon={isRefreshing ? <Loader2 size={16} className="animate-spin" /> : <RefreshCw size={16} />}
          >
            {isRefreshing ? 'Refreshing...' : 'Refresh'}
          </SAPButton>

          <ExportButton
            reportType="Users"
            exportEndpoint="/admin/users/export"
            availableSections={[
              {
                key: 'user_info',
                label: 'User Information',
                description: 'Basic user details (name, email, personal number, phone)'
              },
              {
                key: 'role_assignments',
                label: 'Role Assignments',
                description: 'User roles and assignment dates'
              },
              {
                key: 'department_data',
                label: 'Department Data',
                description: 'Department assignments and organizational structure'
              },
              {
                key: 'activity_status',
                label: 'Activity Status',
                description: 'Account status and creation dates'
              },
              {
                key: 'login_history',
                label: 'Login History',
                description: 'Last login times and login statistics'
              }
            ]}
            availableFilters={[
              {
                key: 'search',
                label: 'Search Filter',
                options: searchTerm ? [{ value: searchTerm, label: `Search: "${searchTerm}"` }] : []
              },
              {
                key: 'role',
                label: 'Role Filter',
                options: selectedRole && selectedRole !== 'all' ? [{ value: selectedRole, label: `Role: ${selectedRole}` }] : []
              },
              {
                key: 'department',
                label: 'Department Filter',
                options: selectedDepartment ? [{ value: selectedDepartment, label: `Department: ${selectedDepartment}` }] : []
              }
            ].filter(filter => filter.options.length > 0)}
            variant="secondary"
          >
            Export
          </ExportButton>

          <SAPButton
            variant="primary"
            onClick={() => router.visit('/admin/users/create')}
            icon={<Plus size={16} />}
          >
            Add User
          </SAPButton>
        </>
      }
    >
      <Head title="User Management - Admin" />

      {/* Metrics Overview */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Total Users"
          value={totalUsers}
          icon={<Users size={16} />}
          variant="primary"
        />

        <SAPMetricTile
          title="Active Users"
          value={activeUsers}
          icon={<CheckCircle size={16} />}
          variant="success"
        />

        <SAPMetricTile
          title="Inactive Users"
          value={inactiveUsers}
          icon={<XCircle size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Recent Users"
          value={recentUsers}
          icon={<Clock size={16} />}
          variant="accent"
        />
      </div>

      {/* Filters */}
      <SAPFilterCard
        title="Filters"
        subtitle="Search and filter users by role and department"
        fields={[
          {
            name: 'search',
            label: 'Search',
            type: 'search',
            placeholder: 'Search users...',
            value: searchTerm,
            onChange: setSearchTerm,
            onKeyDown: (e) => e.key === 'Enter' && handleSearch()
          },
          {
            name: 'role',
            label: 'Role',
            type: 'select',
            value: selectedRole,
            onChange: setSelectedRole,
            options: [
              { value: 'all', label: 'All roles' },
              ...Object.entries(roles).map(([key, label]) => ({ value: key, label }))
            ]
          },
          {
            name: 'department',
            label: 'Department',
            type: 'search',
            placeholder: 'Filter by department...',
            value: selectedDepartment,
            onChange: setSelectedDepartment,
            onKeyDown: (e) => e.key === 'Enter' && handleSearch(),
            icon: null
          }
        ]}
        onSearch={handleSearch}
        onReset={handleReset}
      />

      {/* Users Table */}
      <SAPCard
        title={`Users (${totalUsers})`}
        subtitle="Manage system users and their access permissions"
      >
        <SAPTable
          columns={tableColumns}
          data={usersData}
          emptyMessage="No users found"
          emptyIcon={<Users size={48} style={{ opacity: 0.5 }} />}
        />

        {/* Pagination */}
        {totalUsers > perPage && (
          <SAPPagination
            currentPage={currentPage}
            lastPage={lastPage}
            total={totalUsers}
            from={fromRecord}
            to={toRecord}
            perPage={perPage}
            onPageChange={handlePageChange}
          />
        )}
      </SAPCard>
    </DashboardLayout>
  );
}