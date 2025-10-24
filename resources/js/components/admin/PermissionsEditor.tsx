import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
} from '@/components/sap';
import {
  Shield,
  Save,
  X,
  CheckCircle,
  XCircle,
  Settings,
  Lock,
  Unlock,
} from 'lucide-react';

interface Role {
  id: number;
  name: string;
  description: string;
  permissions: string[];
}

interface PermissionCategory {
  label: string;
  description: string;
  permissions: Record<string, string>;
}

interface PermissionsEditorProps {
  role: Role;
  permissionCategories: Record<string, PermissionCategory>;
  onClose: () => void;
  onSave?: () => void;
}

export default function PermissionsEditor({
  role,
  permissionCategories,
  onClose,
  onSave
}: PermissionsEditorProps) {
  const [permissions, setPermissions] = useState<Record<string, boolean>>(() => {
    const initial: Record<string, boolean> = {};
    Object.values(permissionCategories).forEach(category => {
      Object.keys(category.permissions).forEach(permission => {
        initial[permission] = role.permissions.includes(permission);
      });
    });
    return initial;
  });

  const [isUpdating, setIsUpdating] = useState(false);

  const togglePermission = (permission: string) => {
    setPermissions(prev => ({
      ...prev,
      [permission]: !prev[permission]
    }));
  }; 
 const toggleCategoryPermissions = (categoryKey: string, enable: boolean) => {
    const categoryPermissions = Object.keys(permissionCategories[categoryKey].permissions);
    setPermissions(prev => {
      const updated = { ...prev };
      categoryPermissions.forEach(permission => {
        updated[permission] = enable;
      });
      return updated;
    });
  };

  const getCategoryStatus = (categoryKey: string) => {
    const categoryPermissions = Object.keys(permissionCategories[categoryKey].permissions);
    const enabledCount = categoryPermissions.filter(perm => permissions[perm]).length;
    
    if (enabledCount === categoryPermissions.length) return 'all';
    if (enabledCount > 0) return 'partial';
    return 'none';
  };

  const handleSave = async () => {
    setIsUpdating(true);
    
    const selectedPermissions = Object.keys(permissions)
      .filter(permission => permissions[permission]);

    try {
      await router.patch(`/admin/roles/${role.id}/permissions`, {
        permissions: selectedPermissions
      }, {
        preserveScroll: true,
        onSuccess: () => {
          onSave?.();
          onClose();
        },
        onFinish: () => {
          setIsUpdating(false);
        }
      });
    } catch (error) {
      setIsUpdating(false);
    }
  };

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
        maxWidth: '800px',
        width: '100%',
        maxHeight: '90vh',
        overflow: 'auto',
        boxShadow: '0 10px 25px rgba(0, 0, 0, 0.2)'
      }}>
        <SAPCard
          title={`Edit Permissions: ${role.name}`}
          subtitle="Configure detailed permissions for this role"
        >
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            
            {Object.entries(permissionCategories).map(([categoryKey, category]) => {
              const status = getCategoryStatus(categoryKey);
              
              return (
                <div key={categoryKey} style={{
                  border: '1px solid var(--sap-border-color)',
                  borderRadius: 'var(--sap-border-radius)',
                  padding: 'var(--sap-space-md)'
                }}>
                  <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    marginBottom: 'var(--sap-space-md)'
                  }}>
                    <div>
                      <h4 style={{ 
                        margin: 0, 
                        fontSize: 'var(--sap-font-body)',
                        fontWeight: 'var(--auth-font-semibold)'
                      }}>
                        {category.label}
                      </h4>
                      <p style={{ 
                        margin: '4px 0 0 0', 
                        fontSize: 'var(--sap-font-caption)',
                        color: 'var(--auth-gray-600)'
                      }}>
                        {category.description}
                      </p>
                    </div>
                    
                    <div style={{ display: 'flex', gap: 'var(--sap-space-xs)' }}>
                      <SAPButton
                        variant="action"
                        actionType="approve"
                        size="sm"
                        onClick={() => toggleCategoryPermissions(categoryKey, true)}
                        title="Grant all permissions in this category"
                      >
                        <CheckCircle size={14} />
                      </SAPButton>
                      <SAPButton
                        variant="action"
                        actionType="reject"
                        size="sm"
                        onClick={() => toggleCategoryPermissions(categoryKey, false)}
                        title="Remove all permissions in this category"
                      >
                        <XCircle size={14} />
                      </SAPButton>
                    </div>
                  </div>
                  
                  <div style={{
                    display: 'grid',
                    gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))',
                    gap: 'var(--sap-space-sm)'
                  }}>
                    {Object.entries(category.permissions).map(([permission, label]) => (
                      <div
                        key={permission}
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 'var(--sap-space-sm)',
                          padding: 'var(--sap-space-sm)',
                          backgroundColor: permissions[permission] ? 'var(--sap-success-background)' : 'var(--sap-background-2)',
                          borderRadius: 'var(--sap-border-radius)',
                          cursor: 'pointer',
                          transition: 'all 0.2s ease',
                          border: `1px solid ${permissions[permission] ? 'var(--sap-success)' : 'var(--sap-border-color)'}`
                        }}
                        onClick={() => togglePermission(permission)}
                      >
                        <div style={{
                          width: '20px',
                          height: '20px',
                          borderRadius: '4px',
                          backgroundColor: permissions[permission] ? 'var(--sap-success)' : 'var(--sap-border-color)',
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'center',
                          color: 'white',
                          fontSize: '12px'
                        }}>
                          {permissions[permission] ? '✓' : ''}
                        </div>
                        <span style={{
                          fontSize: 'var(--sap-font-body)',
                          color: permissions[permission] ? 'var(--sap-success-text)' : 'var(--auth-gray-700)'
                        }}>
                          {label}
                        </span>
                      </div>
                    ))}
                  </div>
                </div>
              );
            })}
            
            <div style={{
              display: 'flex',
              justifyContent: 'flex-end',
              gap: 'var(--sap-space-md)',
              paddingTop: 'var(--sap-space-md)',
              borderTop: '1px solid var(--sap-border-color)'
            }}>
              <SAPButton
                variant="secondary"
                onClick={onClose}
                disabled={isUpdating}
              >
                Cancel
              </SAPButton>
              <SAPButton
                variant="primary"
                onClick={handleSave}
                disabled={isUpdating}
                icon={<Save size={16} />}
              >
                {isUpdating ? 'Saving...' : 'Save Permissions'}
              </SAPButton>
            </div>
          </div>
        </SAPCard>
      </div>
    </div>
  );
}