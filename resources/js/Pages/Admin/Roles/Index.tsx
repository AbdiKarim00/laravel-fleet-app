import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPMetricTile,
  SAPButton,
  SAPBadge,
} from '@/components/sap';
import PermissionsEditor from '@/components/admin/PermissionsEditor';
import RoleDetailsModal from '@/components/admin/RoleDetailsModal';
import { 
  Shield, 
  Users, 
  Eye,
  Plus,
  Edit,
  Save,
  X,
  Trash2,
  Settings,
  Lock,
  Unlock,
  CheckCircle,
  AlertTriangle,
  XCircle
} from 'lucide-react';

interface RoleStats {
  key: string;
  name: string;
  count: number;
  active_count: number;
}

interface Role {
  id: number;
  name: string;
  description: string;
  permissions: string[];
  created_at: string;
  updated_at: string;
}

interface PermissionCategory {
  label: string;
  description: string;
  permissions: Record<string, string>;
}

interface RolesIndexProps extends PageProps {
  roles: Role[];
  roleStats: RoleStats[];
  permissionCategories: Record<string, PermissionCategory>;
  permissionMatrix: Record<number, Record<string, string>>;
}

export default function RolesIndex({ 
  roles, 
  roleStats, 
  permissionCategories, 
  permissionMatrix 
}: RolesIndexProps) {
  const [editingRole, setEditingRole] = useState<number | null>(null);
  const [editingPermissions, setEditingPermissions] = useState<Record<string, boolean>>({});
  const [isUpdating, setIsUpdating] = useState(false);
  const [showDetailedEditor, setShowDetailedEditor] = useState<Role | null>(null);
  const [showRoleDetails, setShowRoleDetails] = useState<Role | null>(null);
  const [isLoading, setIsLoading] = useState<Record<string, boolean>>({});
  const getRoleBadgeVariant = (roleKey: string) => {
    switch (roleKey) {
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

  const getPermissionIcon = (level: string) => {
    switch (level) {
      case 'full':
        return { icon: '✅', color: 'var(--sap-success)', label: 'Full Access' };
      case 'read':
        return { icon: '📖', color: 'var(--sap-warning)', label: 'Read Only' };
      case 'partial':
        return { icon: '⚠️', color: 'var(--sap-warning)', label: 'Partial Access' };
      case 'none':
      default:
        return { icon: '❌', color: 'var(--sap-error)', label: 'No Access' };
    }
  };

  const startEditingRole = (role: Role) => {
    setEditingRole(role.id);
    
    // Initialize editing permissions state
    const currentPermissions: Record<string, boolean> = {};
    Object.keys(permissionCategories).forEach(categoryKey => {
      const categoryPermissions = Object.keys(permissionCategories[categoryKey].permissions);
      categoryPermissions.forEach(permission => {
        currentPermissions[permission] = role.permissions.includes(permission);
      });
    });
    
    setEditingPermissions(currentPermissions);
  };

  const cancelEditing = () => {
    setEditingRole(null);
    setEditingPermissions({});
  };

  const savePermissions = async (roleId: number) => {
    setIsUpdating(true);
    
    const selectedPermissions = Object.keys(editingPermissions)
      .filter(permission => editingPermissions[permission]);

    try {
      await router.patch(`/admin/roles/${roleId}/permissions`, {
        permissions: selectedPermissions
      }, {
        preserveScroll: true,
        onSuccess: () => {
          setEditingRole(null);
          setEditingPermissions({});
        },
        onFinish: () => {
          setIsUpdating(false);
        }
      });
    } catch (error) {
      setIsUpdating(false);
    }
  };

  const toggleCategoryPermissions = (categoryKey: string, enable: boolean) => {
    const categoryPermissions = Object.keys(permissionCategories[categoryKey].permissions);
    const newPermissions = { ...editingPermissions };
    
    categoryPermissions.forEach(permission => {
      newPermissions[permission] = enable;
    });
    
    setEditingPermissions(newPermissions);
  };

  const getCategoryPermissionLevel = (roleId: number, categoryKey: string) => {
    if (editingRole === roleId) {
      // Calculate level based on current editing state
      const categoryPermissions = Object.keys(permissionCategories[categoryKey].permissions);
      const enabledPermissions = categoryPermissions.filter(perm => editingPermissions[perm]);
      
      if (enabledPermissions.length === categoryPermissions.length) {
        return 'full';
      } else if (enabledPermissions.length > 0) {
        return 'partial';
      } else {
        return 'none';
      }
    }
    
    return permissionMatrix[roleId]?.[categoryKey] || 'none';
  };

  return (
    <DashboardLayout title="Roles & Permissions"
      subtitle="Manage user roles and access levels"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Roles & Permissions' }
      ]}
      actions={
        <>
          <SAPButton
            variant="primary"
            onClick={() => router.visit('/admin/users/create')}
            icon={<Users size={16} />}
          >
            Add New User
          </SAPButton>
          
          <SAPButton
            variant="primary"
            onClick={() => router.visit('/admin/roles/create')}
            icon={<Plus size={16} />}
          >
            Add New Role
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/users')}
            icon={<Eye size={16} />}
          >
            View All Users
          </SAPButton>
        </>
      }
    >
      <Head title="Roles & Permissions - Admin" />
      
      {/* Role Overview Metrics */}
      <div className="sap-metrics-grid">
        {roleStats.map((rolestat) => {
          const role = roles.find(r => r.name === rolestat.key);
          return (
            <SAPMetricTile
              key={rolestat.key}
              title={rolestat.name}
              value={rolestat.count}
              icon={<Shield size={16} />}
              variant={getRoleBadgeVariant(rolestat.key)}
              onClick={() => role && setShowRoleDetails(role)}
              change={{
                value: `${rolestat.active_count} active`,
                trend: 'neutral'
              }}
            />
          );
        })}
      </div>

      {/* Role Permissions Matrix */}
      <SAPCard
        title="Role Permissions Matrix"
        subtitle="Click on a role to edit permissions dynamically"
      >
        <div style={{ overflowX: 'auto' }}>
          <table className="sap-table">
            <thead>
              <tr>
                <th style={{ textAlign: 'left', minWidth: '200px' }}>Role</th>
                {Object.entries(permissionCategories).map(([categoryKey, category]) => (
                  <th key={categoryKey} style={{ textAlign: 'center', minWidth: '120px' }}>
                    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '4px' }}>
                      <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                        {category.label}
                      </span>
                      <span style={{ 
                        fontSize: 'var(--sap-font-caption)', 
                        color: 'var(--auth-gray-600)',
                        fontWeight: 'normal'
                      }}>
                        {Object.keys(category.permissions).length} perms
                      </span>
                    </div>
                  </th>
                ))}
                <th style={{ textAlign: 'center', minWidth: '120px' }}>Actions</th>
              </tr>
            </thead>
            <tbody>
              {roles.map((role) => (
                <tr key={role.id} style={{
                  backgroundColor: editingRole === role.id ? 'var(--sap-primary-background)' : 'transparent'
                }}>
                  <td>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
                      <SAPBadge variant={getRoleBadgeVariant(role.name)} icon={<Shield size={12} />}>
                        {role.name.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ')}
                      </SAPBadge>
                      {role.description && (
                        <span style={{ 
                          fontSize: 'var(--sap-font-caption)', 
                          color: 'var(--auth-gray-600)' 
                        }}>
                          {role.description}
                        </span>
                      )}
                    </div>
                  </td>
                  
                  {Object.entries(permissionCategories).map(([categoryKey, category]) => {
                    const level = getCategoryPermissionLevel(role.id, categoryKey);
                    const permissionInfo = getPermissionIcon(level);
                    
                    return (
                      <td key={categoryKey} style={{ textAlign: 'center' }}>
                        {editingRole === role.id ? (
                          <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '4px' }}>
                            <div style={{ display: 'flex', gap: '4px' }}>
                              <SAPButton
                                variant="action"
                                actionType="approve"
                                size="sm"
                                onClick={() => toggleCategoryPermissions(categoryKey, true)}
                                title="Grant all permissions"
                              >
                                <CheckCircle size={12} />
                              </SAPButton>
                              <SAPButton
                                variant="action"
                                actionType="reject"
                                size="sm"
                                onClick={() => toggleCategoryPermissions(categoryKey, false)}
                                title="Remove all permissions"
                              >
                                <XCircle size={12} />
                              </SAPButton>
                            </div>
                            <span style={{ 
                              fontSize: 'var(--sap-font-caption)',
                              color: permissionInfo.color 
                            }}>
                              {permissionInfo.icon} {permissionInfo.label}
                            </span>
                          </div>
                        ) : (
                          <div 
                            style={{ 
                              display: 'flex', 
                              flexDirection: 'column', 
                              alignItems: 'center',
                              cursor: 'pointer',
                              padding: 'var(--sap-space-xs)',
                              borderRadius: 'var(--sap-border-radius)',
                              transition: 'background-color 0.2s ease'
                            }}
                            onClick={() => startEditingRole(role)}
                            onMouseEnter={(e) => {
                              e.currentTarget.style.backgroundColor = 'var(--sap-background-2)';
                            }}
                            onMouseLeave={(e) => {
                              e.currentTarget.style.backgroundColor = 'transparent';
                            }}
                            title={`Click to edit ${category.label} permissions`}
                          >
                            <span style={{ 
                              fontSize: '18px',
                              color: permissionInfo.color 
                            }}>
                              {permissionInfo.icon}
                            </span>
                            <span style={{ 
                              fontSize: 'var(--sap-font-caption)',
                              color: 'var(--auth-gray-600)',
                              marginTop: '2px'
                            }}>
                              {permissionInfo.label}
                            </span>
                          </div>
                        )}
                      </td>
                    );
                  })}
                  
                  <td style={{ textAlign: 'center' }}>
                    <div className="sap-action-group">
                      {editingRole === role.id ? (
                        <>
                          <SAPButton
                            variant="action"
                            actionType="approve"
                            onClick={() => savePermissions(role.id)}
                            disabled={isUpdating}
                            title="Save changes"
                          >
                            <Save size={16} />
                          </SAPButton>
                          <SAPButton
                            variant="action"
                            actionType="reject"
                            onClick={cancelEditing}
                            disabled={isUpdating}
                            title="Cancel changes"
                          >
                            <X size={16} />
                          </SAPButton>
                        </>
                      ) : (
                        <>
                          <SAPButton
                            variant="action"
                            actionType="implement"
                            onClick={() => setShowDetailedEditor(role)}
                            title="Detailed permissions editor"
                          >
                            <Settings size={16} />
                          </SAPButton>
                          <SAPButton
                            variant="action"
                            actionType="view"
                            onClick={() => setShowRoleDetails(role)}
                            title="View role details"
                          >
                            <Eye size={16} />
                          </SAPButton>
                          <SAPButton
                            variant="action"
                            actionType="reject"
                            onClick={() => {
                              if (confirm(`Are you sure you want to delete the role "${role.name}"?`)) {
                                router.delete(`/admin/roles/${role.id}`);
                              }
                            }}
                            title="Delete role"
                          >
                            <Trash2 size={16} />
                          </SAPButton>
                        </>
                      )}
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        
        {/* Legend */}
        <div style={{ 
          marginTop: 'var(--sap-space-md)', 
          display: 'flex', 
          alignItems: 'center', 
          gap: 'var(--sap-space-lg)', 
          fontSize: 'var(--sap-font-caption)',
          color: 'var(--auth-gray-700)',
          padding: 'var(--sap-space-sm)',
          backgroundColor: 'var(--sap-background-2)',
          borderRadius: 'var(--sap-border-radius)'
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
            <span style={{ color: 'var(--sap-success)' }}>✅</span>
            <span>Full Access</span>
          </div>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
            <span style={{ color: 'var(--sap-warning)' }}>⚠️</span>
            <span>Partial Access</span>
          </div>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
            <span style={{ color: 'var(--sap-warning)' }}>📖</span>
            <span>Read Only</span>
          </div>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
            <span style={{ color: 'var(--sap-error)' }}>❌</span>
            <span>No Access</span>
          </div>
          <div style={{ marginLeft: 'auto', fontStyle: 'italic' }}>
            💡 Click on any role or permission cell to edit
          </div>
        </div>
      </SAPCard>

      {/* Quick Actions */}
      <SAPCard
        title="Quick Actions"
        subtitle="Common role management tasks"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="primary"
            onClick={() => router.visit('/admin/users/create')}
            icon={<Users size={16} />}
          >
            Add New User
          </SAPButton>
          
          <SAPButton
            variant="primary"
            onClick={() => router.visit('/admin/roles/create')}
            icon={<Plus size={16} />}
          >
            Add New Role
          </SAPButton>
          
          <SAPButton
            variant="secondary"
            onClick={() => router.visit('/admin/users')}
            icon={<Eye size={16} />}
          >
            View All Users
          </SAPButton>
        </div>
      </SAPCard>

      {/* Detailed Permissions Editor Modal */}
      {showDetailedEditor && (
        <PermissionsEditor
          role={showDetailedEditor}
          permissionCategories={permissionCategories}
          onClose={() => setShowDetailedEditor(null)}
          onSave={() => {
            // Refresh the page data after saving
            router.reload({ only: ['roles', 'permissionMatrix'] });
          }}
        />
      )}

      {/* Role Details Modal */}
      {showRoleDetails && (
        <RoleDetailsModal
          role={showRoleDetails}
          permissionCategories={permissionCategories}
          onClose={() => setShowRoleDetails(null)}
          onEdit={() => {
            setShowDetailedEditor(showRoleDetails);
            setShowRoleDetails(null);
          }}
          onDelete={() => {
            if (confirm(`Are you sure you want to delete the role "${showRoleDetails.name}"?`)) {
              router.delete(`/admin/roles/${showRoleDetails.id}`, {
                onSuccess: () => setShowRoleDetails(null)
              });
            }
          }}
        />
      )}
    </DashboardLayout>
  );
}