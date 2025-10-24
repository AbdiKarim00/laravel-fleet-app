import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, useForm } from '@inertiajs/react';
import { PageProps } from '@/types';
import { ArrowLeft, Save, ChevronDown, ChevronUp } from 'lucide-react';
// Import SAP components directly from their files since not all are exported from the index
import SAPForm from '@/components/sap/SAPForm';
import SAPInput from '@/components/sap/SAPInput';
import SAPButton from '@/components/sap/SAPButton';
import SAPCard from '@/components/sap/SAPCard';
import SAPAlert from '@/components/sap/SAPAlert';
import SAPSection from '@/components/sap/SAPSection';
import SAPToggle from '@/components/sap/SAPToggle';
import SAPTextarea from '@/components/sap/SAPTextarea';

interface PermissionGroup {
  label: string;
  permissions: string[];
}

interface CreateRoleProps extends PageProps {
  availablePermissions: Record<string, string>;
  permissionGroups: Record<string, PermissionGroup>;
}

export default function CreateRole({ availablePermissions, permissionGroups }: CreateRoleProps) {
  const [expandedGroups, setExpandedGroups] = useState<Record<string, boolean>>({});
  const [searchTerm, setSearchTerm] = useState('');
  
  const { data, setData, post, processing, errors } = useForm({
    name: '',
    description: '',
    permissions: [] as string[]
  });

  // Toggle permission selection
  const togglePermission = (permission: string) => {
    const currentPermissions = [...data.permissions];
    const permissionIndex = currentPermissions.indexOf(permission);
    
    if (permissionIndex === -1) {
      currentPermissions.push(permission);
    } else {
      currentPermissions.splice(permissionIndex, 1);
    }
    
    setData('permissions', currentPermissions);
  };

  // Toggle group expansion
  const toggleGroup = (groupKey: string) => {
    setExpandedGroups(prev => ({
      ...prev,
      [groupKey]: !prev[groupKey]
    }));
  };

  // Toggle all permissions in a group
  const toggleAllInGroup = (group: PermissionGroup) => {
    const allSelected = group.permissions.every(p => data.permissions.includes(p));
    const currentPermissions = [...data.permissions];
    
    if (allSelected) {
      // Remove all permissions from this group
      const filtered = currentPermissions.filter(p => !group.permissions.includes(p));
      setData('permissions', filtered);
    } else {
      // Add all permissions from this group that aren't already selected
      const newPermissions = [...currentPermissions];
      group.permissions.forEach(p => {
        if (!newPermissions.includes(p)) {
          newPermissions.push(p);
        }
      });
      setData('permissions', newPermissions);
    }
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/admin/roles');
  };

  const handleCancel = () => {
    window.history.back();
  };

  // Filter permissions based on search
  const filteredGroups = Object.entries(permissionGroups).reduce((acc, [key, group]) => {
    const filteredPermissions = group.permissions.filter(permissionKey => {
      const permissionLabel = availablePermissions[permissionKey] || permissionKey;
      return permissionLabel.toLowerCase().includes(searchTerm.toLowerCase()) ||
             permissionKey.toLowerCase().includes(searchTerm.toLowerCase());
    });

    if (filteredPermissions.length > 0) {
      acc[key] = {
        ...group,
        permissions: filteredPermissions
      };
    }
    return acc;
  }, {} as Record<string, PermissionGroup>);

  return (
    <DashboardLayout
      title="Create New Role"
      subtitle="Define a new user role and its properties"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Roles & Permissions', href: '/admin/roles' },
        { label: 'Create Role' }
      ]}
      actions={
        <SAPButton
          variant="secondary"
          onClick={handleCancel}
          className="mr-2"
        >
          <ArrowLeft className="h-4 w-4 mr-2" />
          Back to Roles
        </SAPButton>
      }
    >
      <Head title="Create New Role" />

      <SAPSection title="Role Information">
        <SAPCard>
          <SAPForm onSubmit={handleSubmit}>
            <div className="space-y-6">
              <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div className="space-y-1">
                  <label htmlFor="name" className="block text-sm font-medium text-gray-700">
                    Role Name <span className="text-red-500">*</span>
                  </label>
                  <SAPInput
                    id="name"
                    value={data.name}
                    onChange={e => setData('name', e.target.value)}
                    required
                    placeholder="e.g., Fleet Manager"
                  />
                  {errors.name && <p className="text-red-500 text-xs mt-1">{errors.name}</p>}
                  <p className="text-xs text-gray-500 mt-1">A unique name for the role</p>
                </div>

                <div className="space-y-1">
                  <label htmlFor="search-permissions" className="block text-sm font-medium text-gray-700">
                    Search Permissions
                  </label>
                  <SAPInput
                    id="search-permissions"
                    value={searchTerm}
                    onChange={e => setSearchTerm(e.target.value)}
                    placeholder="Search permissions..."
                  />
                  <p className="text-xs text-gray-500 mt-1">Filter available permissions</p>
                </div>
              </div>

              <div className="space-y-1">
                <label htmlFor="description" className="block text-sm font-medium text-gray-700">
                  Description
                </label>
                <SAPTextarea
                  id="description"
                  value={data.description}
                  onChange={e => setData('description', e.target.value)}
                  placeholder="Brief description of this role's purpose"
                  rows={3}
                />
                {errors.description && <p className="text-red-500 text-xs mt-1">{errors.description}</p>}
                <p className="text-xs text-gray-500 mt-1">Describe what this role can do in the system</p>
              </div>

              <div className="space-y-4">
                <h3 className="text-sm font-medium text-gray-700">Permissions</h3>
                
                {Object.entries(filteredGroups).length > 0 ? (
                  <div className="space-y-4">
                    {Object.entries(filteredGroups).map(([key, group]) => (
                      <div key={key} className="border rounded-md overflow-hidden">
                        <button
                          type="button"
                          className="w-full px-4 py-3 bg-gray-50 hover:bg-gray-100 text-left flex items-center justify-between"
                          onClick={() => toggleGroup(key)}
                        >
                          <div className="flex items-center">
                            <span className="font-medium text-gray-900">{group.label}</span>
                            <span className="ml-2 px-2 py-0.5 text-xs rounded-full bg-blue-100 text-blue-800">
                              {group.permissions.length}
                            </span>
                          </div>
                          {expandedGroups[key] ? (
                            <ChevronUp className="h-4 w-4 text-gray-500" />
                          ) : (
                            <ChevronDown className="h-4 w-4 text-gray-500" />
                          )}
                        </button>
                        
                        {(expandedGroups[key] ?? true) && (
                          <div className="p-4 space-y-3">
                            <div className="flex items-center justify-between text-sm">
                              <span className="text-gray-600">Select permissions</span>
                              <button
                                type="button"
                                className="text-blue-600 hover:text-blue-800 text-xs font-medium"
                                onClick={() => toggleAllInGroup(group)}
                              >
                                {group.permissions.every(p => data.permissions.includes(p))
                                  ? 'Deselect all'
                                  : 'Select all'}
                              </button>
                            </div>
                            
                            <div className="space-y-2">
                              {group.permissions.map(permissionKey => (
                                <div key={permissionKey} className="flex items-center justify-between py-2">
                                  <label 
                                    htmlFor={`perm-${permissionKey}`}
                                    className="text-sm text-gray-700 cursor-pointer flex-1"
                                  >
                                    {availablePermissions[permissionKey] || permissionKey}
                                  </label>
                                  <SAPToggle
                                    id={`perm-${permissionKey}`}
                                    checked={data.permissions.includes(permissionKey)}
                                    onChange={() => togglePermission(permissionKey)}
                                  />
                                </div>
                              ))}
                            </div>
                          </div>
                        )}
                      </div>
                    ))}
                  </div>
                ) : (
                  <div className="text-center py-8 text-gray-500">
                    No permissions found matching your search.
                  </div>
                )}
              </div>

              {errors.permissions && (
                <SAPAlert variant="error">
                  {errors.permissions}
                </SAPAlert>
              )}

              <div className="pt-4 border-t border-gray-200">
                <div className="flex justify-end space-x-3">
                  <SAPButton
                    type="button"
                    variant="secondary"
                    onClick={handleCancel}
                    disabled={processing}
                  >
                    Cancel
                  </SAPButton>
                  <SAPButton 
                    type="submit" 
                    disabled={processing || !data.name.trim()}
                  >
                    {processing ? 'Creating...' : 'Create Role'}
                    <Save className="ml-2 h-4 w-4" />
                  </SAPButton>
                </div>
              </div>
            </div>
          </SAPForm>
        </SAPCard>
      </SAPSection>
    </DashboardLayout>
  );
}