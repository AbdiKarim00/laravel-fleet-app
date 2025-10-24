import React, { useState, useEffect } from 'react';
import { router } from '@inertiajs/react';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPMetricTile,
  SAPPagination,
} from '@/components/sap';
import {
  Shield,
  Users,
  X,
  Edit,
  Trash2,
  UserCheck,
  UserX,
  Calendar,
  Clock,
  Settings,
  CheckCircle,
  XCircle,
  AlertTriangle,
  Eye,
  Download,
  Search,
  Filter
} from 'lucide-react';

interface Role {
  id: number;
  name: string;
  description: string;
  permissions: string[];
  created_at: string;
  updated_at: string;
}

interface User {
  id: number;
  name: string;
  email: string;
  personal_number?: string;
  department?: string;
  is_active: boolean;
  last_login_at?: string;
}

interface PermissionCategory {
  label: string;
  description: string;
  permissions: Record<string, string>;
}

interface RoleDetailsModalProps {
  role: Role;
  permissionCategories: Record<string, PermissionCategory>;
  onClose: () => void;
  onEdit?: () => void;
  onDelete?: () => void;
}

export default function RoleDetailsModal({
  role,
  permissionCategories,
  onClose,
  onEdit,
  onDelete
}: RoleDetailsModalProps) {
  const [users, setUsers] = useState<User[]>([]);
  const [isLoadingUsers, setIsLoadingUsers] = useState(true);
  const [activeTab, setActiveTab] = useState<'overview' | 'permissions' | 'users'>('overview');
  
  // Pagination and filtering state
  const [pagination, setPagination] = useState({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
    from: 0,
    to: 0,
  });
  const [totals, setTotals] = useState({
    total: 0,
    active: 0,
    inactive: 0,
  });
  const [filters, setFilters] = useState({
    search: '',
    status: 'all',
    per_page: 10,
  });

  // Load users assigned to this role
  const loadUsers = async (page = 1, newFilters = filters) => {
    setIsLoadingUsers(true);
    try {
      const params = new URLSearchParams({
        page: page.toString(),
        per_page: newFilters.per_page.toString(),
        search: newFilters.search,
        status: newFilters.status,
      });

      const response = await fetch(`/admin/roles/${role.id}/users?${params}`);
      if (response.ok) {
        const data = await response.json();
        setUsers(data.users || []);
        setPagination(data.pagination || pagination);
        setTotals(data.totals || totals);
      }
    } catch (error) {
      console.error('Failed to load users:', error);
    } finally {
      setIsLoadingUsers(false);
    }
  };

  useEffect(() => {
    loadUsers();
  }, [role.id]);

  const handleSearch = (searchTerm: string) => {
    const newFilters = { ...filters, search: searchTerm };
    setFilters(newFilters);
    loadUsers(1, newFilters);
  };

  const handleStatusFilter = (status: string) => {
    const newFilters = { ...filters, status };
    setFilters(newFilters);
    loadUsers(1, newFilters);
  };

  const handlePageChange = (page: number) => {
    loadUsers(page);
  };

  const getRoleBadgeVariant = (roleKey: string) => {
    switch (roleKey) {
      case 'system_admin': return 'error';
      case 'transport_officer': return 'info';
      case 'operational_admin': return 'warning';
      case 'driver': return 'success';
      case 'employee': return 'neutral';
      default: return 'neutral';
    }
  };

  const getPermissionsByCategory = () => {
    const categorizedPermissions: Record<string, string[]> = {};
    
    Object.entries(permissionCategories).forEach(([categoryKey, category]) => {
      const categoryPermissions = Object.keys(category.permissions);
      const roleHasPermissions = categoryPermissions.filter(perm => 
        role.permissions.includes(perm)
      );
      
      if (roleHasPermissions.length > 0) {
        categorizedPermissions[categoryKey] = roleHasPermissions;
      }
    });
    
    return categorizedPermissions;
  };

  const getPermissionLevel = (categoryKey: string) => {
    const categoryPermissions = Object.keys(permissionCategories[categoryKey].permissions);
    const hasPermissions = categoryPermissions.filter(perm => role.permissions.includes(perm));
    
    if (hasPermissions.length === categoryPermissions.length) return 'full';
    if (hasPermissions.length > 0) return 'partial';
    return 'none';
  };

  const getPermissionIcon = (level: string) => {
    switch (level) {
      case 'full': return { icon: '✅', color: 'var(--sap-success)', label: 'Full Access' };
      case 'partial': return { icon: '⚠️', color: 'var(--sap-warning)', label: 'Partial Access' };
      case 'none': return { icon: '❌', color: 'var(--sap-error)', label: 'No Access' };
      default: return { icon: '❌', color: 'var(--sap-error)', label: 'No Access' };
    }
  };

  // Calculate recently active users from current page
  const recentlyActiveUsers = users.filter(user => {
    if (!user.last_login_at) return false;
    const lastLogin = new Date(user.last_login_at);
    const sevenDaysAgo = new Date();
    sevenDaysAgo.setDate(sevenDaysAgo.getDate() - 7);
    return lastLogin > sevenDaysAgo;
  });

  return (
    <div style={{
      position: 'fixed',
      top: 0,
      left: 0,
      right: 0,
      bottom: 0,
      backgroundColor: 'rgba(0, 0, 0, 0.5)',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      zIndex: 1000,
      padding: 'var(--sap-space-lg)'
    }}>
      <div style={{
        backgroundColor: 'white',
        borderRadius: 'var(--sap-border-radius)',
        maxWidth: '1000px',
        width: '100%',
        maxHeight: '90vh',
        overflow: 'hidden',
        boxShadow: '0 10px 25px rgba(0, 0, 0, 0.2)',
        display: 'flex',
        flexDirection: 'column'
      }}>
        {/* Header */}
        <div style={{
          padding: 'var(--sap-space-lg)',
          borderBottom: '1px solid var(--sap-border-color)',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between'
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)' }}>
            <SAPBadge variant={getRoleBadgeVariant(role.name)} icon={<Shield size={16} />}>
              {role.name.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ')}
            </SAPBadge>
            <div>
              <h2 style={{ margin: 0, fontSize: 'var(--sap-font-header-2)' }}>
                Role Details
              </h2>
              {role.description && (
                <p style={{ 
                  margin: '4px 0 0 0', 
                  color: 'var(--auth-gray-600)',
                  fontSize: 'var(--sap-font-body)'
                }}>
                  {role.description}
                </p>
              )}
            </div>
          </div>
          
          <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
            {onEdit && (
              <SAPButton
                variant="secondary"
                onClick={onEdit}
                icon={<Edit size={16} />}
              >
                Edit Role
              </SAPButton>
            )}
            {onDelete && (
              <SAPButton
                variant="action"
                actionType="reject"
                onClick={onDelete}
                icon={<Trash2 size={16} />}
              >
                Delete
              </SAPButton>
            )}
            <SAPButton
              variant="action"
              actionType="neutral"
              onClick={onClose}
              icon={<X size={16} />}
            >
              Close
            </SAPButton>
          </div>
        </div>

        {/* Tabs */}
        <div style={{
          display: 'flex',
          borderBottom: '1px solid var(--sap-border-color)',
          backgroundColor: 'var(--sap-background-1)'
        }}>
          {[
            { key: 'overview', label: 'Overview', icon: <Eye size={16} /> },
            { key: 'permissions', label: 'Permissions', icon: <Settings size={16} /> },
            { key: 'users', label: 'Users', icon: <Users size={16} /> }
          ].map(tab => (
            <button
              key={tab.key}
              onClick={() => setActiveTab(tab.key as any)}
              style={{
                padding: 'var(--sap-space-md) var(--sap-space-lg)',
                border: 'none',
                backgroundColor: activeTab === tab.key ? 'white' : 'transparent',
                borderBottom: activeTab === tab.key ? '2px solid var(--auth-primary)' : '2px solid transparent',
                cursor: 'pointer',
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: activeTab === tab.key ? 'var(--auth-font-semibold)' : 'var(--auth-font-medium)',
                color: activeTab === tab.key ? 'var(--auth-primary)' : 'var(--auth-gray-700)',
                transition: 'all 0.2s ease'
              }}
            >
              {tab.icon}
              {tab.label}
            </button>
          ))}
        </div>

        {/* Content */}
        <div style={{
          flex: 1,
          overflow: 'auto',
          padding: 'var(--sap-space-lg)'
        }}>
          {activeTab === 'overview' && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* Role Statistics */}
              <div className="sap-metrics-grid" style={{ gridTemplateColumns: 'repeat(4, 1fr)' }}>
                <SAPMetricTile
                  title="Total Users"
                  value={totals.total}
                  icon={<Users size={16} />}
                  variant="primary"
                />
                <SAPMetricTile
                  title="Active Users"
                  value={totals.active}
                  icon={<CheckCircle size={16} />}
                  variant="success"
                />
                <SAPMetricTile
                  title="Inactive Users"
                  value={totals.inactive}
                  icon={<XCircle size={16} />}
                  variant="neutral"
                />
                <SAPMetricTile
                  title="Recently Active"
                  value={recentlyActiveUsers.length}
                  icon={<Clock size={16} />}
                  variant="accent"
                />
              </div>

              {/* Role Information */}
              <SAPCard title="Role Information" subtitle="Basic role details and metadata">
                <div style={{
                  display: 'grid',
                  gridTemplateColumns: 'repeat(2, 1fr)',
                  gap: 'var(--sap-space-lg)'
                }}>
                  <div>
                    <h4 style={{ margin: '0 0 var(--sap-space-sm) 0' }}>Role Name</h4>
                    <p style={{ margin: 0, color: 'var(--auth-gray-700)' }}>{role.name}</p>
                  </div>
                  <div>
                    <h4 style={{ margin: '0 0 var(--sap-space-sm) 0' }}>Total Permissions</h4>
                    <p style={{ margin: 0, color: 'var(--auth-gray-700)' }}>{role.permissions.length}</p>
                  </div>
                  <div>
                    <h4 style={{ margin: '0 0 var(--sap-space-sm) 0' }}>Created</h4>
                    <p style={{ margin: 0, color: 'var(--auth-gray-700)' }}>
                      {new Date(role.created_at).toLocaleDateString()}
                    </p>
                  </div>
                  <div>
                    <h4 style={{ margin: '0 0 var(--sap-space-sm) 0' }}>Last Updated</h4>
                    <p style={{ margin: 0, color: 'var(--auth-gray-700)' }}>
                      {new Date(role.updated_at).toLocaleDateString()}
                    </p>
                  </div>
                </div>
              </SAPCard>
            </div>
          )}

          {activeTab === 'permissions' && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* Permission Categories Overview */}
              <div style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
                gap: 'var(--sap-space-md)'
              }}>
                {Object.entries(permissionCategories).map(([categoryKey, category]) => {
                  const level = getPermissionLevel(categoryKey);
                  const permissionInfo = getPermissionIcon(level);
                  
                  return (
                    <div
                      key={categoryKey}
                      style={{
                        padding: 'var(--sap-space-md)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        textAlign: 'center'
                      }}
                    >
                      <div style={{ fontSize: '24px', marginBottom: 'var(--sap-space-sm)' }}>
                        {permissionInfo.icon}
                      </div>
                      <h4 style={{ margin: '0 0 var(--sap-space-xs) 0' }}>{category.label}</h4>
                      <p style={{ 
                        margin: 0, 
                        fontSize: 'var(--sap-font-caption)',
                        color: permissionInfo.color 
                      }}>
                        {permissionInfo.label}
                      </p>
                    </div>
                  );
                })}
              </div>

              {/* Detailed Permissions */}
              {Object.entries(getPermissionsByCategory()).map(([categoryKey, permissions]) => (
                <SAPCard
                  key={categoryKey}
                  title={permissionCategories[categoryKey].label}
                  subtitle={`${permissions.length} permissions granted`}
                >
                  <div style={{
                    display: 'grid',
                    gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))',
                    gap: 'var(--sap-space-sm)'
                  }}>
                    {permissions.map(permission => (
                      <div
                        key={permission}
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 'var(--sap-space-sm)',
                          padding: 'var(--sap-space-sm)',
                          backgroundColor: 'var(--sap-success-background)',
                          borderRadius: 'var(--sap-border-radius)',
                          border: '1px solid var(--sap-success)'
                        }}
                      >
                        <CheckCircle size={16} style={{ color: 'var(--sap-success)' }} />
                        <span style={{ fontSize: 'var(--sap-font-body)' }}>
                          {permissionCategories[categoryKey].permissions[permission]}
                        </span>
                      </div>
                    ))}
                  </div>
                </SAPCard>
              ))}
            </div>
          )}

          {activeTab === 'users' && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* Search and Filter Controls */}
              <SAPCard title="User Filters" subtitle="Search and filter users assigned to this role">
                <div style={{
                  display: 'grid',
                  gridTemplateColumns: '1fr auto auto',
                  gap: 'var(--sap-space-md)',
                  alignItems: 'end'
                }}>
                  {/* Search Input */}
                  <div>
                    <label style={{
                      display: 'block',
                      marginBottom: 'var(--sap-space-xs)',
                      fontSize: 'var(--sap-font-body)',
                      fontWeight: 'var(--auth-font-medium)'
                    }}>
                      Search Users
                    </label>
                    <div style={{ position: 'relative' }}>
                      <input
                        type="text"
                        placeholder="Search by name, email, or department..."
                        value={filters.search}
                        onChange={(e) => handleSearch(e.target.value)}
                        style={{
                          width: '100%',
                          padding: 'var(--sap-space-sm) var(--sap-space-md) var(--sap-space-sm) 40px',
                          border: '1px solid var(--sap-border-color)',
                          borderRadius: 'var(--sap-border-radius)',
                          fontSize: 'var(--sap-font-body)'
                        }}
                      />
                      <Search 
                        size={16} 
                        style={{
                          position: 'absolute',
                          left: '12px',
                          top: '50%',
                          transform: 'translateY(-50%)',
                          color: 'var(--auth-gray-500)'
                        }}
                      />
                    </div>
                  </div>

                  {/* Status Filter */}
                  <div>
                    <label style={{
                      display: 'block',
                      marginBottom: 'var(--sap-space-xs)',
                      fontSize: 'var(--sap-font-body)',
                      fontWeight: 'var(--auth-font-medium)'
                    }}>
                      Status
                    </label>
                    <select
                      value={filters.status}
                      onChange={(e) => handleStatusFilter(e.target.value)}
                      style={{
                        padding: 'var(--sap-space-sm) var(--sap-space-md)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        fontSize: 'var(--sap-font-body)',
                        minWidth: '120px'
                      }}
                    >
                      <option value="all">All Users</option>
                      <option value="active">Active Only</option>
                      <option value="inactive">Inactive Only</option>
                    </select>
                  </div>

                  {/* Results Info */}
                  <div style={{ textAlign: 'right' }}>
                    <div style={{
                      fontSize: 'var(--sap-font-caption)',
                      color: 'var(--auth-gray-600)'
                    }}>
                      Showing {pagination.from || 0} - {pagination.to || 0} of {pagination.total} users
                    </div>
                  </div>
                </div>
              </SAPCard>

              {/* Users List */}
              {isLoadingUsers ? (
                <div style={{ textAlign: 'center', padding: 'var(--sap-space-xl)' }}>
                  Loading users...
                </div>
              ) : users.length === 0 ? (
                <div style={{ textAlign: 'center', padding: 'var(--sap-space-xl)' }}>
                  <Users size={48} style={{ opacity: 0.5, marginBottom: 'var(--sap-space-md)' }} />
                  <p>
                    {filters.search || filters.status !== 'all' 
                      ? 'No users found matching your filters' 
                      : 'No users assigned to this role'
                    }
                  </p>
                </div>
              ) : (
                <SAPCard
                  title={`Users with ${role.name} Role`}
                  subtitle={`${pagination.total} total users • Page ${pagination.current_page} of ${pagination.last_page}`}
                >
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                    {users.map(user => (
                      <div
                        key={user.id}
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'space-between',
                          padding: 'var(--sap-space-md)',
                          border: '1px solid var(--sap-border-color)',
                          borderRadius: 'var(--sap-border-radius)',
                          backgroundColor: user.is_active ? 'white' : 'var(--sap-background-2)'
                        }}
                      >
                        <div>
                          <div style={{ 
                            fontWeight: 'var(--auth-font-semibold)',
                            marginBottom: 'var(--sap-space-xs)'
                          }}>
                            {user.name}
                          </div>
                          <div style={{ 
                            fontSize: 'var(--sap-font-caption)',
                            color: 'var(--auth-gray-600)'
                          }}>
                            {user.email}
                            {user.personal_number && ` • ${user.personal_number}`}
                            {user.department && ` • ${user.department}`}
                          </div>
                        </div>
                        
                        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                          <SAPBadge variant={user.is_active ? 'success' : 'neutral'}>
                            {user.is_active ? 'Active' : 'Inactive'}
                          </SAPBadge>
                          {user.last_login_at && (
                            <span style={{ 
                              fontSize: 'var(--sap-font-caption)',
                              color: 'var(--auth-gray-500)'
                            }}>
                              Last login: {new Date(user.last_login_at).toLocaleDateString()}
                            </span>
                          )}
                        </div>
                      </div>
                    ))}
                  </div>

                  {/* Pagination */}
                  {pagination.last_page > 1 && (
                    <div style={{ marginTop: 'var(--sap-space-lg)' }}>
                      <SAPPagination
                        currentPage={pagination.current_page}
                        lastPage={pagination.last_page}
                        total={pagination.total}
                        from={pagination.from}
                        to={pagination.to}
                        perPage={pagination.per_page}
                        onPageChange={handlePageChange}
                      />
                    </div>
                  )}
                </SAPCard>
              )}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}