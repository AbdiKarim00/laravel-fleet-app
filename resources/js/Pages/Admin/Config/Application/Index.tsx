import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { SAPCard, SAPButton, SAPBadge, SAPAlert, SAPMetricTile } from '@/components/sap';
import {
  Settings,
  Save,
  RefreshCw,
  Download,
  Upload,
  AlertTriangle,
  CheckCircle,
  Clock,
  Shield,
  Database,
  Bell,
  FileText,
  Loader2,
  Eye,
  EyeOff,
  RotateCcw,
  Info,
} from 'lucide-react';

interface SystemConfiguration {
  id: number;
  category: string;
  key: string;
  value: string;
  data_type: string;
  is_sensitive: boolean;
  requires_restart: boolean;
  is_readonly: boolean;
  description: string;
  group_name: string;
  sort_order: number;
  metadata: {
    required?: boolean;
    validation?: any;
    default?: any;
  };
  change_history?: Array<{
    old_value: string;
    new_value: string;
    changed_by_name: string;
    changed_at: string;
    reason?: string;
  }>;
}

interface ApplicationSettingsProps extends PageProps {
  configurations: Record<string, SystemConfiguration[]>;
  systemStatus: {
    php_version: string;
    laravel_version: string;
    environment: string;
    debug_mode: boolean;
    timezone: string;
    locale: string;
    last_config_update?: string;
    total_configurations: number;
    sensitive_configurations: number;
    readonly_configurations: number;
  };
  recentChanges: Array<{
    id: number;
    key: string;
    group_name: string;
    changed_by: string;
    changed_at: string;
    reason: string;
    requires_restart: boolean;
  }>;
  categories: Record<string, string>;
  flash?: {
    success?: string;
    error?: string;
  };
  error?: string;
}

export default function ApplicationSettings({
  auth,
  configurations,
  systemStatus,
  recentChanges,
  categories,
  flash,
  error,
}: ApplicationSettingsProps) {
  const [editingValues, setEditingValues] = useState<Record<number, string>>({});
  const [showSensitive, setShowSensitive] = useState<Record<number, boolean>>({});
  const [isLoading, setIsLoading] = useState<Record<number, boolean>>({});
  const [selectedConfig, setSelectedConfig] = useState<SystemConfiguration | null>(null);
  const [isHistoryModalOpen, setIsHistoryModalOpen] = useState(false);
  const [bulkChanges, setBulkChanges] = useState<Record<number, string>>({});
  const [changeReason, setChangeReason] = useState('');

  const handleValueChange = (configId: number, value: string) => {
    setEditingValues(prev => ({ ...prev, [configId]: value }));
    setBulkChanges(prev => ({ ...prev, [configId]: value }));
  };

  const handleSingleUpdate = (config: SystemConfiguration) => {
    const newValue = editingValues[config.id] ?? config.value;

    if (newValue === config.value) {
      return;
    }

    setIsLoading(prev => ({ ...prev, [config.id]: true }));

    router.put(
      `/admin/config/configuration/${config.id}`,
      {
        value: newValue,
        reason: changeReason || `Updated ${config.key}`,
      },
      {
        onFinish: () => {
          setIsLoading(prev => ({ ...prev, [config.id]: false }));
          setEditingValues(prev => {
            const newValues = { ...prev };
            delete newValues[config.id];
            return newValues;
          });
          setBulkChanges(prev => {
            const newChanges = { ...prev };
            delete newChanges[config.id];
            return newChanges;
          });
          setChangeReason('');
        },
      }
    );
  };

  const handleBulkUpdate = () => {
    const configurationsToUpdate = Object.entries(bulkChanges).map(([id, value]) => ({
      id: parseInt(id),
      value,
    }));

    if (configurationsToUpdate.length === 0) {
      return;
    }

    router.put(
      '/admin/config/bulk-update',
      {
        configurations: configurationsToUpdate,
        reason: changeReason || 'Bulk configuration update',
      },
      {
        onSuccess: () => {
          setBulkChanges({});
          setEditingValues({});
          setChangeReason('');
        },
      }
    );
  };

  const handleResetToDefault = (config: SystemConfiguration) => {
    setIsLoading(prev => ({ ...prev, [config.id]: true }));

    router.post(
      `/admin/config/configuration/${config.id}/reset`,
      {
        reason: changeReason || `Reset ${config.key} to default`,
      },
      {
        onFinish: () => {
          setIsLoading(prev => ({ ...prev, [config.id]: false }));
          setChangeReason('');
        },
      }
    );
  };

  const toggleSensitiveVisibility = (configId: number) => {
    setShowSensitive(prev => ({ ...prev, [configId]: !prev[configId] }));
  };

  const renderConfigurationInput = (config: SystemConfiguration) => {
    const currentValue = editingValues[config.id] ?? config.value;
    const hasChanges =
      editingValues[config.id] !== undefined && editingValues[config.id] !== config.value;

    const inputStyle = {
      width: '100%',
      padding: 'var(--sap-space-sm)',
      border: `1px solid ${hasChanges ? 'var(--sap-warning-color)' : 'var(--sap-border-color)'}`,
      borderRadius: 'var(--sap-border-radius)',
      fontSize: 'var(--sap-font-body)',
      backgroundColor: hasChanges ? 'var(--sap-warning-background)' : 'var(--sap-background-color)',
      color: 'var(--auth-gray-900)',
      opacity: config.is_readonly || isLoading[config.id] ? 0.5 : 1,
    };

    if (config.data_type === 'boolean') {
      const isEnabled = currentValue === '1' || currentValue === 'true';
      return (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
          <label style={{ display: 'flex', alignItems: 'center', cursor: 'pointer' }}>
            <input
              type='checkbox'
              checked={isEnabled}
              onChange={e => handleValueChange(config.id, e.target.checked ? '1' : '0')}
              disabled={config.is_readonly || isLoading[config.id]}
              style={{ marginRight: 'var(--sap-space-xs)' }}
            />
            <SAPBadge variant={isEnabled ? 'success' : 'neutral'}>
              {isEnabled ? 'Enabled' : 'Disabled'}
            </SAPBadge>
          </label>
          {hasChanges && <SAPBadge variant='warning'>Modified</SAPBadge>}
        </div>
      );
    }

    if (config.is_sensitive) {
      return (
        <div style={{ position: 'relative' }}>
          <input
            type={showSensitive[config.id] ? 'text' : 'password'}
            value={showSensitive[config.id] ? currentValue : '••••••••'}
            onChange={e => handleValueChange(config.id, e.target.value)}
            disabled={config.is_readonly || isLoading[config.id]}
            style={{ ...inputStyle, paddingRight: '40px' }}
          />
          <button
            type='button'
            onClick={() => toggleSensitiveVisibility(config.id)}
            style={{
              position: 'absolute',
              right: 'var(--sap-space-sm)',
              top: '50%',
              transform: 'translateY(-50%)',
              background: 'none',
              border: 'none',
              cursor: 'pointer',
              color: 'var(--auth-gray-600)',
            }}
          >
            {showSensitive[config.id] ? <EyeOff size={16} /> : <Eye size={16} />}
          </button>
        </div>
      );
    }

    if (config.description && config.description.length > 100) {
      return (
        <textarea
          value={currentValue}
          onChange={e => handleValueChange(config.id, e.target.value)}
          disabled={config.is_readonly || isLoading[config.id]}
          rows={3}
          style={inputStyle}
        />
      );
    }

    return (
      <input
        type={config.data_type === 'integer' ? 'number' : 'text'}
        value={currentValue}
        onChange={e => handleValueChange(config.id, e.target.value)}
        disabled={config.is_readonly || isLoading[config.id]}
        style={inputStyle}
      />
    );
  };

  const getGroupIcon = (groupName: string) => {
    switch (groupName?.toLowerCase()) {
      case 'general':
        return <Settings className='h-4 w-4' />;
      case 'system behavior':
        return <Database className='h-4 w-4' />;
      case 'data management':
        return <FileText className='h-4 w-4' />;
      case 'integration':
        return <RefreshCw className='h-4 w-4' />;
      case 'notifications':
        return <Bell className='h-4 w-4' />;
      case 'compliance':
        return <Shield className='h-4 w-4' />;
      default:
        return <Settings className='h-4 w-4' />;
    }
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleString();
  };

  const hasBulkChanges = Object.keys(bulkChanges).length > 0;

  return (
    <DashboardLayout
      title='Application Settings'
      subtitle='Configure system-wide application settings and behavior'
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Configuration', href: '/admin/config' },
        { label: 'Application Settings' },
      ]}
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          {hasBulkChanges && (
            <SAPButton variant='primary' onClick={handleBulkUpdate} icon={<Save size={16} />}>
              Save All Changes ({Object.keys(bulkChanges).length})
            </SAPButton>
          )}
          <SAPButton
            variant='secondary'
            onClick={() => router.reload()}
            icon={<RefreshCw size={16} />}
          >
            Refresh
          </SAPButton>
        </div>
      }
    >
      <Head title='Application Settings - Admin' />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Success/Error Messages */}
        {(flash?.success || flash?.error || error) && (
          <SAPAlert
            variant={flash?.success ? 'success' : 'error'}
            title={flash?.success ? 'Success' : 'Error'}
            description={flash?.success || flash?.error || error}
            icon={flash?.success ? <CheckCircle size={16} /> : <AlertTriangle size={16} />}
          />
        )}

        {/* Bulk Changes Notice */}
        {hasBulkChanges && (
          <SAPAlert
            variant='warning'
            title='Unsaved Changes'
            description={
              <div>
                <p>You have {Object.keys(bulkChanges).length} unsaved change(s).</p>
                <div style={{ marginTop: 'var(--sap-space-sm)' }}>
                  <input
                    type='text'
                    placeholder='Reason for changes (optional)'
                    value={changeReason}
                    onChange={e => setChangeReason(e.target.value)}
                    style={{
                      width: '100%',
                      padding: 'var(--sap-space-sm)',
                      border: '1px solid var(--sap-border-color)',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-body)',
                      backgroundColor: 'var(--sap-background-color)',
                      color: 'var(--auth-gray-900)',
                    }}
                  />
                </div>
              </div>
            }
            icon={<Info size={16} />}
          />
        )}

        {/* System Status Overview */}
        <div className='sap-metrics-grid'>
          <SAPMetricTile
            title='Environment'
            value={systemStatus.environment?.toUpperCase()}
            icon={<Database size={16} />}
            variant='info'
          />
          <SAPMetricTile
            title='Total Configurations'
            value={systemStatus.total_configurations}
            icon={<Settings size={16} />}
            variant='success'
          />
          <SAPMetricTile
            title='Sensitive Settings'
            value={systemStatus.sensitive_configurations}
            icon={<Shield size={16} />}
            variant='warning'
          />
          <SAPMetricTile
            title='Read-Only Settings'
            value={systemStatus.readonly_configurations}
            icon={<FileText size={16} />}
            variant='neutral'
          />
        </div>

        <SAPCard title='System Information' subtitle='Current system versions and configuration'>
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
              gap: 'var(--sap-space-md)',
              fontSize: 'var(--sap-font-body)',
              color: 'var(--auth-gray-800)',
            }}
          >
            <div>
              <span style={{ fontWeight: '500' }}>PHP Version:</span> {systemStatus.php_version}
            </div>
            <div>
              <span style={{ fontWeight: '500' }}>Laravel Version:</span>{' '}
              {systemStatus.laravel_version}
            </div>
            <div>
              <span style={{ fontWeight: '500' }}>Timezone:</span> {systemStatus.timezone}
            </div>
          </div>
        </SAPCard>

        {/* Configuration Groups */}
        {Object.entries(configurations).map(([groupName, configs]) => (
          <SAPCard
            key={groupName}
            title={
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                {getGroupIcon(groupName)}
                <span>{groupName || 'General'}</span>
              </div>
            }
            subtitle={`${configs.length} configuration${configs.length !== 1 ? 's' : ''} in this group`}
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {configs.map((config, index) => (
                <div
                  key={config.id}
                  style={{
                    paddingBottom: index === configs.length - 1 ? 0 : 'var(--sap-space-lg)',
                    borderBottom:
                      index === configs.length - 1 ? 'none' : '1px solid var(--sap-border-color)',
                  }}
                >
                  <div
                    style={{
                      display: 'flex',
                      alignItems: 'flex-start',
                      justifyContent: 'space-between',
                      marginBottom: 'var(--sap-space-sm)',
                    }}
                  >
                    <div style={{ flex: 1 }}>
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 'var(--sap-space-sm)',
                          marginBottom: 'var(--sap-space-xs)',
                        }}
                      >
                        <h4
                          style={{
                            fontWeight: '500',
                            color: 'var(--auth-gray-900)',
                            fontSize: 'var(--sap-font-body)',
                          }}
                        >
                          {config.key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}
                        </h4>
                        {config.is_sensitive && (
                          <SAPBadge variant='warning' icon={<Shield size={12} />}>
                            Sensitive
                          </SAPBadge>
                        )}
                        {config.requires_restart && (
                          <SAPBadge variant='info' icon={<RefreshCw size={12} />}>
                            Restart Required
                          </SAPBadge>
                        )}
                        {config.is_readonly && <SAPBadge variant='neutral'>Read-Only</SAPBadge>}
                      </div>
                      <p
                        style={{
                          fontSize: 'var(--sap-font-caption)',
                          color: 'var(--auth-gray-700)',
                          marginBottom: 'var(--sap-space-sm)',
                        }}
                      >
                        {config.description}
                      </p>

                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 'var(--sap-space-sm)',
                        }}
                      >
                        <div style={{ flex: 1, maxWidth: '400px' }}>
                          {renderConfigurationInput(config)}
                        </div>

                        <div
                          style={{
                            display: 'flex',
                            alignItems: 'center',
                            gap: 'var(--sap-space-xs)',
                          }}
                        >
                          {editingValues[config.id] !== undefined &&
                            editingValues[config.id] !== config.value && (
                              <SAPButton
                                variant='primary'
                                onClick={() => handleSingleUpdate(config)}
                                disabled={isLoading[config.id]}
                                icon={
                                  isLoading[config.id] ? (
                                    <Loader2 size={14} className='animate-spin' />
                                  ) : (
                                    <Save size={14} />
                                  )
                                }
                              />
                            )}

                          {config.metadata?.default !== undefined && !config.is_readonly && (
                            <SAPButton
                              variant='secondary'
                              onClick={() => handleResetToDefault(config)}
                              disabled={isLoading[config.id]}
                              icon={<RotateCcw size={14} />}
                              title='Reset to default value'
                            />
                          )}

                          {config.change_history && config.change_history.length > 0 && (
                            <SAPButton
                              variant='ghost'
                              onClick={() => {
                                setSelectedConfig(config);
                                setIsHistoryModalOpen(true);
                              }}
                              icon={<Clock size={14} />}
                              title='View change history'
                            />
                          )}
                        </div>
                      </div>

                      {config.metadata?.default !== undefined && (
                        <div
                          style={{
                            marginTop: 'var(--sap-space-xs)',
                            fontSize: 'var(--sap-font-caption)',
                            color: 'var(--auth-gray-600)',
                          }}
                        >
                          Default:{' '}
                          {config.is_sensitive ? '••••••••' : String(config.metadata.default)}
                        </div>
                      )}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </SAPCard>
        ))}

        {/* Recent Changes */}
        {recentChanges.length > 0 && (
          <SAPCard
            title={
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <Clock size={16} />
                <span>Recent Changes</span>
              </div>
            }
            subtitle='Latest configuration modifications'
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
              {recentChanges.map((change, index) => (
                <div
                  key={index}
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    padding: 'var(--sap-space-sm)',
                    backgroundColor: 'var(--sap-hover-background)',
                    borderRadius: 'var(--sap-border-radius)',
                    border: '1px solid var(--sap-border-color)',
                  }}
                >
                  <div style={{ flex: 1 }}>
                    <div
                      style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}
                    >
                      <span
                        style={{
                          fontWeight: '500',
                          fontSize: 'var(--sap-font-body)',
                          color: 'var(--auth-gray-900)',
                        }}
                      >
                        {change.key}
                      </span>
                      {change.requires_restart && (
                        <SAPBadge variant='info' icon={<RefreshCw size={12} />}>
                          Restart Required
                        </SAPBadge>
                      )}
                    </div>
                    <div
                      style={{
                        fontSize: 'var(--sap-font-caption)',
                        color: 'var(--auth-gray-700)',
                        marginTop: 'var(--sap-space-xs)',
                      }}
                    >
                      Changed by {change.changed_by} • {formatDate(change.changed_at)}
                    </div>
                    {change.reason && (
                      <div
                        style={{
                          fontSize: 'var(--sap-font-caption)',
                          color: 'var(--auth-gray-600)',
                          marginTop: 'var(--sap-space-xs)',
                        }}
                      >
                        Reason: {change.reason}
                      </div>
                    )}
                  </div>
                </div>
              ))}
            </div>
          </SAPCard>
        )}

        {/* Change History Modal */}
        {isHistoryModalOpen && (
          <div
            style={{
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
            }}
            onClick={() => setIsHistoryModalOpen(false)}
          >
            <div
              style={{
                backgroundColor: 'var(--sap-background-color)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-border-color)',
                maxWidth: '600px',
                width: '90%',
                maxHeight: '80vh',
                overflow: 'hidden',
                boxShadow: '0 10px 25px rgba(0, 0, 0, 0.15)',
              }}
              onClick={e => e.stopPropagation()}
            >
              <div
                style={{
                  padding: 'var(--sap-space-lg)',
                  borderBottom: '1px solid var(--sap-border-color)',
                  backgroundColor: 'var(--sap-hover-background)',
                }}
              >
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                  <Clock size={20} />
                  <h2
                    style={{
                      fontSize: 'var(--sap-font-heading)',
                      fontWeight: '600',
                      color: 'var(--auth-gray-900)',
                      margin: 0,
                    }}
                  >
                    Change History: {selectedConfig?.key}
                  </h2>
                </div>
                <p
                  style={{
                    fontSize: 'var(--sap-font-caption)',
                    color: 'var(--auth-gray-700)',
                    margin: 'var(--sap-space-xs) 0 0 0',
                  }}
                >
                  Complete history of changes made to this configuration
                </p>
              </div>

              {selectedConfig?.change_history && (
                <div
                  style={{
                    padding: 'var(--sap-space-lg)',
                    maxHeight: '400px',
                    overflowY: 'auto',
                  }}
                >
                  <div
                    style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}
                  >
                    {selectedConfig.change_history.map((change, index) => (
                      <div
                        key={index}
                        style={{
                          padding: 'var(--sap-space-md)',
                          border: '1px solid var(--sap-border-color)',
                          borderRadius: 'var(--sap-border-radius)',
                          backgroundColor: 'var(--sap-background-color)',
                        }}
                      >
                        <div
                          style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            marginBottom: 'var(--sap-space-sm)',
                          }}
                        >
                          <span
                            style={{
                              fontWeight: '500',
                              fontSize: 'var(--sap-font-body)',
                              color: 'var(--auth-gray-900)',
                            }}
                          >
                            {change.changed_by_name}
                          </span>
                          <span
                            style={{
                              fontSize: 'var(--sap-font-caption)',
                              color: 'var(--auth-gray-600)',
                            }}
                          >
                            {formatDate(change.changed_at)}
                          </span>
                        </div>
                        <div style={{ fontSize: 'var(--sap-font-body)' }}>
                          <div style={{ marginBottom: 'var(--sap-space-xs)' }}>
                            <span style={{ color: 'var(--auth-gray-700)' }}>From:</span>
                            <span
                              style={{
                                marginLeft: 'var(--sap-space-sm)',
                                fontFamily: 'monospace',
                                backgroundColor: 'var(--sap-error-background)',
                                padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                                borderRadius: 'var(--sap-border-radius)',
                                color: 'var(--sap-error-color)',
                              }}
                            >
                              {change.old_value}
                            </span>
                          </div>
                          <div style={{ marginBottom: 'var(--sap-space-xs)' }}>
                            <span style={{ color: 'var(--auth-gray-700)' }}>To:</span>
                            <span
                              style={{
                                marginLeft: 'var(--sap-space-sm)',
                                fontFamily: 'monospace',
                                backgroundColor: 'var(--sap-success-background)',
                                padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                                borderRadius: 'var(--sap-border-radius)',
                                color: 'var(--sap-success-color)',
                              }}
                            >
                              {change.new_value}
                            </span>
                          </div>
                          {change.reason && (
                            <div
                              style={{
                                fontSize: 'var(--sap-font-caption)',
                                color: 'var(--auth-gray-700)',
                                marginTop: 'var(--sap-space-sm)',
                              }}
                            >
                              <span style={{ fontWeight: '500' }}>Reason:</span> {change.reason}
                            </div>
                          )}
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              <div
                style={{
                  padding: 'var(--sap-space-lg)',
                  borderTop: '1px solid var(--sap-border-color)',
                  display: 'flex',
                  justifyContent: 'flex-end',
                }}
              >
                <SAPButton variant='secondary' onClick={() => setIsHistoryModalOpen(false)}>
                  Close
                </SAPButton>
              </div>
            </div>
          </div>
        )}
      </div>
    </DashboardLayout>
  );
}
