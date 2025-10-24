import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import {
  SAPCard,
  SAPButton,
  SAPInput,
  SAPSelect,
  SAPTextarea,
  SAPBadge,
  SAPAlert,
  SAPToggle,
  SAPTabsNew as SAPTabs,
  SAPTabsContent,
  SAPTabsList,
  SAPTabsTrigger
} from '@/components/sap';
import { 
  Wrench, 
  Server, 
  Shield, 
  Play, 
  Save, 
  RefreshCw, 
  AlertTriangle,
  CheckCircle,
  XCircle,
  Settings,
  Clock,
  Users,
  Globe,
  Calendar,
  Monitor,
  Activity,
  BarChart3
} from 'lucide-react';

interface Configuration {
  id: number;
  key: string;
  value: string;
  display_name: string;
  description: string;
  type: string;
  group: string;
  is_sensitive?: boolean;
  requires_restart?: boolean;
}

interface MaintenanceStatus {
  enabled: boolean;
  message: string;
  last_enabled?: string;
  enabled_by?: string;
  uptime: string;
  active_sessions: number;
}

interface ScheduledWindow {
  id: string;
  title: string;
  description: string;
  start_time: string;
  end_time: string;
  status: string;
  created_by: string;
}

interface MaintenanceHistory {
  action: string;
  changed_by: string;
  changed_at: string;
  reason: string;
  duration: string;
}

interface SystemHealth {
  cpu_usage: string;
  memory_usage: string;
  disk_usage: string;
  database_status: string;
  cache_status: string;
  queue_status: string;
  last_backup: string;
}

interface Props {
  configurations: Record<string, Configuration[]>;
  maintenanceStatus: MaintenanceStatus;
  scheduledWindows: ScheduledWindow[];
  maintenanceHistory: MaintenanceHistory[];
  systemHealth: SystemHealth;
  activeUsers: number;
  error?: string;
}

export default function MaintenanceConfiguration({ 
  configurations, 
  maintenanceStatus, 
  scheduledWindows,
  maintenanceHistory,
  systemHealth,
  activeUsers,
  error 
}: Props) {
  const [editingValues, setEditingValues] = useState<Record<number, string>>({});
  const [isLoading, setIsLoading] = useState<Record<string, boolean>>({});
  const [changeReason, setChangeReason] = useState('');
  const [showScheduleForm, setShowScheduleForm] = useState(false);
  const [activeTab, setActiveTab] = useState('settings');
  const [scheduleForm, setScheduleForm] = useState({
    title: '',
    description: '',
    start_time: '',
    end_time: '',
    notify_users: true,
    auto_enable: true,
  });

  const handleConfigChange = (configId: number, value: string) => {
    setEditingValues(prev => ({
      ...prev,
      [configId]: value
    }));
  };

  const handleSaveChanges = () => {
    const configurationsToUpdate = Object.entries(editingValues).map(([id, value]) => ({
      id: parseInt(id),
      value: value
    }));

    if (configurationsToUpdate.length === 0) {
      return;
    }

    router.post('/admin/config/maintenance', {
      configurations: configurationsToUpdate,
      reason: changeReason || 'Maintenance configuration update',
    }, {
      onStart: () => setIsLoading(prev => ({ ...prev, bulk: true })),
      onFinish: () => {
        setIsLoading(prev => ({ ...prev, bulk: false }));
        setEditingValues({});
        setChangeReason('');
      }
    });
  };

  const handleToggleMaintenanceMode = () => {
    const newState = !maintenanceStatus.enabled;
    
    router.post('/admin/config/maintenance/toggle', {
      enabled: newState,
      message: maintenanceStatus.message,
      reason: newState ? 'Enabled maintenance mode' : 'Disabled maintenance mode',
    }, {
      onStart: () => setIsLoading(prev => ({ ...prev, toggle: true })),
      onFinish: () => setIsLoading(prev => ({ ...prev, toggle: false }))
    });
  };

  const handleScheduleMaintenance = () => {
    router.post('/admin/config/maintenance/schedule', scheduleForm, {
      onStart: () => setIsLoading(prev => ({ ...prev, schedule: true })),
      onFinish: () => {
        setIsLoading(prev => ({ ...prev, schedule: false }));
        setShowScheduleForm(false);
        setScheduleForm({
          title: '',
          description: '',
          start_time: '',
          end_time: '',
          notify_users: true,
          auto_enable: true,
        });
      }
    });
  };

  const renderConfigurationField = (config: Configuration) => {
    const currentValue = editingValues[config.id] !== undefined ? editingValues[config.id] : config.value;
    const hasChanges = editingValues[config.id] !== undefined && editingValues[config.id] !== config.value;

    if (config.type === 'boolean') {
      const isEnabled = currentValue === 'true' || currentValue === '1';
      return (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
          <SAPToggle
            checked={isEnabled}
            onChange={(checked) => handleConfigChange(config.id, checked ? '1' : '0')}
            label={config.display_name}
          />
          {hasChanges && (
            <SAPBadge variant="warning">
              Modified
            </SAPBadge>
          )}
        </div>
      );
    }

    if (config.type === 'textarea') {
      return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
          <label style={{ 
            fontSize: 'var(--sap-font-caption)', 
            fontWeight: '500',
            color: 'var(--auth-gray-800)'
          }}>
            {config.display_name}
          </label>
          <SAPTextarea
            value={currentValue}
            onChange={(e) => handleConfigChange(config.id, e.target.value)}
            placeholder={config.description}
            rows={3}
          />
          {hasChanges && (
            <SAPBadge variant="warning">
              Modified
            </SAPBadge>
          )}
        </div>
      );
    }

    if (config.type === 'number') {
      return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
          <label style={{ 
            fontSize: 'var(--sap-font-caption)', 
            fontWeight: '500',
            color: 'var(--auth-gray-800)'
          }}>
            {config.display_name}
          </label>
          <SAPInput
            type="number"
            value={currentValue}
            onChange={(e) => handleConfigChange(config.id, e.target.value)}
            placeholder={config.description}
          />
          {hasChanges && (
            <SAPBadge variant="warning">
              Modified
            </SAPBadge>
          )}
        </div>
      );
    }

    return (
      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
        <label style={{ 
          fontSize: 'var(--sap-font-caption)', 
          fontWeight: '500',
          color: 'var(--auth-gray-800)'
        }}>
          {config.display_name}
        </label>
        <SAPInput
          value={currentValue}
          onChange={(e) => handleConfigChange(config.id, e.target.value)}
          placeholder={config.description}
        />
        {hasChanges && (
          <SAPBadge variant="warning">
            Modified
          </SAPBadge>
        )}
      </div>
    );
  };

  const getStatusBadge = (status: string) => {
    switch (status) {
      case 'healthy':
        return <SAPBadge variant="success">Healthy</SAPBadge>;
      case 'warning':
        return <SAPBadge variant="warning">Warning</SAPBadge>;
      case 'error':
        return <SAPBadge variant="error">Error</SAPBadge>;
      default:
        return <SAPBadge variant="neutral">{status}</SAPBadge>;
    }
  };

  const hasUnsavedChanges = Object.keys(editingValues).length > 0;

  return (
    <DashboardLayout title="Maintenance Configuration"
      subtitle="Manage system maintenance settings and scheduled downtime"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Configuration', href: '/admin/config' },
        { label: 'Maintenance Configuration' }
      ]}
      actions={
        <SAPButton
          variant={maintenanceStatus.enabled ? "secondary" : "primary"}
          onClick={handleToggleMaintenanceMode}
          disabled={isLoading.toggle}
          icon={<Wrench size={16} />}
        >
          {maintenanceStatus.enabled ? 'Disable' : 'Enable'} Maintenance Mode
        </SAPButton>
      }
    >
      <Head title="Maintenance Configuration" />
      
      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>

        {error && (
          <SAPAlert
            variant="error"
            title="Configuration Error"
            icon={<AlertTriangle size={16} />}
          >
            {error}
          </SAPAlert>
        )}

        {/* Maintenance Status Overview */}
        <div style={{ 
          display: 'grid', 
          gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', 
          gap: 'var(--sap-space-md)' 
        }}>
          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
              <Wrench 
                size={20} 
                style={{ color: maintenanceStatus.enabled ? 'var(--sap-error-color)' : 'var(--sap-success-color)' }} 
              />
              <div>
                <p style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  fontWeight: '500',
                  color: 'var(--auth-gray-600)',
                  margin: '0 0 var(--sap-space-xs) 0'
                }}>
                  Maintenance Mode
                </p>
                <p style={{ 
                  fontSize: 'var(--sap-font-title)', 
                  fontWeight: '600',
                  color: maintenanceStatus.enabled ? 'var(--sap-error-color)' : 'var(--sap-success-color)',
                  margin: 0
                }}>
                  {maintenanceStatus.enabled ? 'Enabled' : 'Disabled'}
                </p>
              </div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
              <Activity size={20} style={{ color: 'var(--sap-primary-color)' }} />
              <div>
                <p style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  fontWeight: '500',
                  color: 'var(--auth-gray-600)',
                  margin: '0 0 var(--sap-space-xs) 0'
                }}>
                  System Uptime
                </p>
                <p style={{ 
                  fontSize: 'var(--sap-font-title)', 
                  fontWeight: '600',
                  color: 'var(--sap-primary-color)',
                  margin: 0
                }}>
                  {maintenanceStatus.uptime}
                </p>
              </div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
              <Users size={20} style={{ color: 'var(--sap-accent-color)' }} />
              <div>
                <p style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  fontWeight: '500',
                  color: 'var(--auth-gray-600)',
                  margin: '0 0 var(--sap-space-xs) 0'
                }}>
                  Active Users
                </p>
                <p style={{ 
                  fontSize: 'var(--sap-font-title)', 
                  fontWeight: '600',
                  color: 'var(--sap-accent-color)',
                  margin: 0
                }}>
                  {activeUsers}
                </p>
              </div>
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
              <Calendar size={20} style={{ color: 'var(--sap-warning-color)' }} />
              <div>
                <p style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  fontWeight: '500',
                  color: 'var(--auth-gray-600)',
                  margin: '0 0 var(--sap-space-xs) 0'
                }}>
                  Scheduled Windows
                </p>
                <p style={{ 
                  fontSize: 'var(--sap-font-title)', 
                  fontWeight: '600',
                  color: 'var(--sap-warning-color)',
                  margin: 0
                }}>
                  {scheduledWindows.length}
                </p>
              </div>
            </div>
          </SAPCard>
        </div>

        <SAPTabs value={activeTab} onValueChange={setActiveTab}>
          <SAPTabsList>
            <SAPTabsTrigger value="settings" icon={<Settings size={16} />}>
              Settings
            </SAPTabsTrigger>
            <SAPTabsTrigger value="schedule" icon={<Clock size={16} />}>
              Schedule
            </SAPTabsTrigger>
            <SAPTabsTrigger value="health" icon={<Activity size={16} />}>
              System Health
            </SAPTabsTrigger>
            <SAPTabsTrigger value="history" icon={<BarChart3 size={16} />}>
              History
            </SAPTabsTrigger>
            <SAPTabsTrigger value="notifications" icon={<AlertTriangle size={16} />}>
              Notifications
            </SAPTabsTrigger>
          </SAPTabsList>

          <SAPTabsContent value="settings">
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {Object.entries(configurations).map(([groupName, configs]) => (
                <SAPCard 
                  key={groupName}
                  title={groupName}
                  subtitle={`Configure ${groupName.toLowerCase()} settings`}
                  icon={<Settings size={20} />}
                >
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                    {configs.map((config) => (
                      <div key={config.id} style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
                        {renderConfigurationField(config)}
                        <p style={{ 
                          fontSize: 'var(--sap-font-caption)', 
                          color: 'var(--auth-gray-600)',
                          lineHeight: '1.4',
                          margin: 0
                        }}>
                          {config.description}
                        </p>
                      </div>
                    ))}
                  </div>
                </SAPCard>
              ))}
            </div>

            {hasUnsavedChanges && (
              <SAPCard 
                title="Save Changes"
                subtitle="You have unsaved configuration changes"
                icon={<Save size={20} />}
              >
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
                    <label style={{ 
                      fontSize: 'var(--sap-font-caption)', 
                      fontWeight: '500',
                      color: 'var(--auth-gray-800)'
                    }}>
                      Reason for changes (optional)
                    </label>
                    <SAPTextarea
                      value={changeReason}
                      onChange={(e) => setChangeReason(e.target.value)}
                      placeholder="Describe the reason for these configuration changes..."
                      rows={2}
                    />
                  </div>
                  <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
                    <SAPButton
                      variant="secondary"
                      onClick={() => {
                        setEditingValues({});
                        setChangeReason('');
                      }}
                    >
                      Cancel
                    </SAPButton>
                    <SAPButton
                      variant="primary"
                      onClick={handleSaveChanges}
                      disabled={isLoading.bulk}
                      icon={isLoading.bulk ? <RefreshCw size={16} /> : <Save size={16} />}
                    >
                      {isLoading.bulk ? 'Saving...' : 'Save Changes'}
                    </SAPButton>
                  </div>
                </div>
              </SAPCard>
            )}
          </SAPTabsContent>

          <SAPTabsContent value="schedule">
            <SAPCard 
              title="Scheduled Maintenance Windows"
              subtitle="Manage upcoming maintenance schedules"
              icon={<Calendar size={20} />}
              actions={
                <SAPButton
                  variant="primary"
                  onClick={() => setShowScheduleForm(true)}
                  icon={<Calendar size={16} />}
                >
                  Schedule Maintenance
                </SAPButton>
              }
            >

              {showScheduleForm && (
                <SAPCard 
                  title="Schedule New Maintenance Window"
                  subtitle="Plan a maintenance window with automatic notifications"
                  icon={<Calendar size={20} />}
                >
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                    <div style={{ 
                      display: 'grid', 
                      gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', 
                      gap: 'var(--sap-space-md)' 
                    }}>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
                        <label style={{ 
                          fontSize: 'var(--sap-font-caption)', 
                          fontWeight: '500',
                          color: 'var(--auth-gray-800)'
                        }}>
                          Title
                        </label>
                        <SAPInput
                          value={scheduleForm.title}
                          onChange={(e) => setScheduleForm(prev => ({ ...prev, title: e.target.value }))}
                          placeholder="System Update Maintenance"
                        />
                      </div>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
                        <label style={{ 
                          fontSize: 'var(--sap-font-caption)', 
                          fontWeight: '500',
                          color: 'var(--auth-gray-800)'
                        }}>
                          Start Time
                        </label>
                        <SAPInput
                          type="datetime-local"
                          value={scheduleForm.start_time}
                          onChange={(e) => setScheduleForm(prev => ({ ...prev, start_time: e.target.value }))}
                        />
                      </div>
                    </div>

                    <div style={{ 
                      display: 'grid', 
                      gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', 
                      gap: 'var(--sap-space-md)' 
                    }}>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
                        <label style={{ 
                          fontSize: 'var(--sap-font-caption)', 
                          fontWeight: '500',
                          color: 'var(--auth-gray-800)'
                        }}>
                          End Time
                        </label>
                        <SAPInput
                          type="datetime-local"
                          value={scheduleForm.end_time}
                          onChange={(e) => setScheduleForm(prev => ({ ...prev, end_time: e.target.value }))}
                        />
                      </div>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                        <SAPToggle
                          checked={scheduleForm.notify_users}
                          onChange={(checked) => setScheduleForm(prev => ({ ...prev, notify_users: checked }))}
                          label="Notify Users"
                        />
                        <SAPToggle
                          checked={scheduleForm.auto_enable}
                          onChange={(checked) => setScheduleForm(prev => ({ ...prev, auto_enable: checked }))}
                          label="Auto-enable Maintenance"
                        />
                      </div>
                    </div>

                    <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
                      <label style={{ 
                        fontSize: 'var(--sap-font-caption)', 
                        fontWeight: '500',
                        color: 'var(--auth-gray-800)'
                      }}>
                        Description
                      </label>
                      <SAPTextarea
                        value={scheduleForm.description}
                        onChange={(e) => setScheduleForm(prev => ({ ...prev, description: e.target.value }))}
                        placeholder="Describe what will happen during this maintenance window..."
                        rows={3}
                      />
                    </div>

                    <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 'var(--sap-space-sm)' }}>
                      <SAPButton
                        variant="secondary"
                        onClick={() => setShowScheduleForm(false)}
                      >
                        Cancel
                      </SAPButton>
                      <SAPButton
                        variant="primary"
                        onClick={handleScheduleMaintenance}
                        disabled={isLoading.schedule || !scheduleForm.title || !scheduleForm.start_time || !scheduleForm.end_time}
                        icon={isLoading.schedule ? <RefreshCw size={16} /> : <Save size={16} />}
                      >
                        {isLoading.schedule ? 'Scheduling...' : 'Schedule Maintenance'}
                      </SAPButton>
                    </div>
                  </div>
                </SAPCard>
              )}

              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                {scheduledWindows.length === 0 ? (
                  <div style={{ 
                    textAlign: 'center', 
                    padding: 'var(--sap-space-xl) var(--sap-space-lg)' 
                  }}>
                    <Calendar 
                      size={48} 
                      style={{ 
                        color: 'var(--auth-gray-400)', 
                        margin: '0 auto var(--sap-space-md) auto' 
                      }} 
                    />
                    <p style={{ 
                      fontSize: 'var(--sap-font-body)', 
                      color: 'var(--auth-gray-600)' 
                    }}>
                      No scheduled maintenance windows
                    </p>
                  </div>
                ) : (
                  scheduledWindows.map((window) => (
                    <SAPCard key={window.id}>
                      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                        <div>
                          <h4 className="font-semibold">{window.title}</h4>
                          <p className="text-sm text-gray-600">{window.description}</p>
                          <p className="text-sm text-gray-500">
                            {new Date(window.start_time).toLocaleString()} - {new Date(window.end_time).toLocaleString()}
                          </p>
                          <p className="text-xs text-gray-400">Scheduled by {window.created_by}</p>
                        </div>
                        <SAPBadge variant="neutral">{window.status}</SAPBadge>
                      </div>
                    </SAPCard>
                  ))
                )}
              </div>
            </SAPCard>
          </SAPTabsContent>

          <SAPTabsContent value="health">
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              <div style={{ 
                display: 'grid', 
                gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', 
                gap: 'var(--sap-space-md)' 
              }}>
                <SAPCard>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <Monitor size={20} style={{ color: 'var(--sap-primary-color)' }} />
                    <div>
                      <p style={{ 
                        fontSize: 'var(--sap-font-caption)', 
                        fontWeight: '500',
                        color: 'var(--auth-gray-600)',
                        margin: '0 0 var(--sap-space-xs) 0'
                      }}>
                        CPU Usage
                      </p>
                      <p style={{ 
                        fontSize: 'var(--sap-font-title)', 
                        fontWeight: '600',
                        color: 'var(--sap-primary-color)',
                        margin: 0
                      }}>
                        {systemHealth.cpu_usage}
                      </p>
                    </div>
                  </div>
                </SAPCard>

                <SAPCard>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <Activity size={20} style={{ color: 'var(--sap-success-color)' }} />
                    <div>
                      <p style={{ 
                        fontSize: 'var(--sap-font-caption)', 
                        fontWeight: '500',
                        color: 'var(--auth-gray-600)',
                        margin: '0 0 var(--sap-space-xs) 0'
                      }}>
                        Memory Usage
                      </p>
                      <p style={{ 
                        fontSize: 'var(--sap-font-title)', 
                        fontWeight: '600',
                        color: 'var(--sap-success-color)',
                        margin: 0
                      }}>
                        {systemHealth.memory_usage}
                      </p>
                    </div>
                  </div>
                </SAPCard>

                <SAPCard>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <Server size={20} style={{ color: 'var(--sap-accent-color)' }} />
                    <div>
                      <p style={{ 
                        fontSize: 'var(--sap-font-caption)', 
                        fontWeight: '500',
                        color: 'var(--auth-gray-600)',
                        margin: '0 0 var(--sap-space-xs) 0'
                      }}>
                        Disk Usage
                      </p>
                      <p style={{ 
                        fontSize: 'var(--sap-font-title)', 
                        fontWeight: '600',
                        color: 'var(--sap-accent-color)',
                        margin: 0
                      }}>
                        {systemHealth.disk_usage}
                      </p>
                    </div>
                  </div>
                </SAPCard>

                <SAPCard>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <Server size={20} style={{ color: 'var(--sap-warning-color)' }} />
                    <div>
                      <p style={{ 
                        fontSize: 'var(--sap-font-caption)', 
                        fontWeight: '500',
                        color: 'var(--auth-gray-600)',
                        margin: '0 0 var(--sap-space-xs) 0'
                      }}>
                        Database
                      </p>
                      <div>{getStatusBadge(systemHealth.database_status)}</div>
                    </div>
                  </div>
                </SAPCard>
            </div>

              <div style={{ 
                display: 'grid', 
                gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', 
                gap: 'var(--sap-space-md)' 
              }}>
                <SAPCard 
                  title="Cache Status"
                  icon={<Server size={20} />}
                >
                  {getStatusBadge(systemHealth.cache_status)}
                </SAPCard>

                <SAPCard 
                  title="Queue Status"
                  icon={<Activity size={20} />}
                >
                  {getStatusBadge(systemHealth.queue_status)}
                </SAPCard>

                <SAPCard 
                  title="Last Backup"
                  icon={<Server size={20} />}
                >
                  <p style={{ 
                    fontSize: 'var(--sap-font-body)', 
                    color: 'var(--auth-gray-700)',
                    margin: 0
                  }}>
                    {systemHealth.last_backup}
                  </p>
                </SAPCard>
              </div>
            </div>
          </SAPTabsContent>

          <SAPTabsContent value="history">
            <SAPCard 
              title="Maintenance History"
              subtitle="Recent maintenance mode activations and deactivations"
              icon={<BarChart3 size={20} />}
            >
              {maintenanceHistory.length === 0 ? (
                <div style={{ 
                  textAlign: 'center', 
                  padding: 'var(--sap-space-xl) var(--sap-space-lg)' 
                }}>
                  <BarChart3 
                    size={48} 
                    style={{ 
                      color: 'var(--auth-gray-400)', 
                      margin: '0 auto var(--sap-space-md) auto' 
                    }} 
                  />
                  <p style={{ 
                    fontSize: 'var(--sap-font-body)', 
                    color: 'var(--auth-gray-600)' 
                  }}>
                    No maintenance history available
                  </p>
                </div>
              ) : (
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                  {maintenanceHistory.map((entry, index) => (
                    <div 
                      key={index} 
                      style={{ 
                        display: 'flex', 
                        alignItems: 'center', 
                        justifyContent: 'space-between',
                        padding: 'var(--sap-space-md)',
                        backgroundColor: 'var(--sap-background-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        border: '1px solid var(--sap-border-color)'
                      }}
                    >
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                        {entry.action === 'enabled' ? (
                          <Wrench size={20} style={{ color: 'var(--sap-error-color)' }} />
                        ) : (
                          <CheckCircle size={20} style={{ color: 'var(--sap-success-color)' }} />
                        )}
                        <div>
                          <p style={{ 
                            fontSize: 'var(--sap-font-body)', 
                            fontWeight: '500',
                            color: 'var(--auth-gray-900)',
                            margin: '0 0 var(--sap-space-xs) 0'
                          }}>
                            Maintenance mode {entry.action}
                          </p>
                          <p style={{ 
                            fontSize: 'var(--sap-font-caption)', 
                            color: 'var(--auth-gray-600)',
                            margin: 0
                          }}>
                            by {entry.changed_by} • {entry.reason}
                            </p>
                          <p style={{ 
                            fontSize: 'var(--sap-font-caption)', 
                            color: 'var(--auth-gray-500)',
                            margin: 0
                          }}>
                            {new Date(entry.changed_at).toLocaleString()}
                          </p>
                        </div>
                      </div>
                      <SAPBadge variant="neutral">
                        {entry.duration}
                      </SAPBadge>
                    </div>
                  ))}
                </div>
              )}
            </SAPCard>
          </SAPTabsContent>

          <SAPTabsContent value="notifications">
            <SAPCard 
              title="Notification Settings"
              subtitle="Configure how users are notified about maintenance"
              icon={<AlertTriangle size={20} />}
            >
              <SAPAlert
                variant="info"
                title="Information"
                icon={<AlertTriangle size={16} />}
              >
                Notification settings are configured in the main settings tab. 
                Users will be automatically notified based on your configuration.
              </SAPAlert>
            </SAPCard>
          </SAPTabsContent>
        </SAPTabs>
      </div>
    </DashboardLayout>
  );
}