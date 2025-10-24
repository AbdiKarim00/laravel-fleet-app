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
  SAPTabsTrigger,
} from '@/components/sap';
import {
  HardDrive,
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
  Database,
  FileText,
  Archive,
  Calendar,
  Download,
  Activity,
  BarChart3,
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

interface BackupStatus {
  enabled?: boolean;
  last_backup?: any;
  next_backup?: string;
  storage_usage?: any;
  status?: string;
}

interface BackupInfo {
  id: number;
  type: string;
  size: string;
  created_at: string;
  status: string;
  duration: string;
}

interface TestResults {
  success: boolean;
  message: string;
  timestamp: string;
}

interface Props {
  configurations: Record<string, Configuration[]>;
  backupStatus: BackupStatus;
  recentBackups: BackupInfo[];
  backupHistory: any[];
  storageInfo: any;
  error?: string;
}

export default function BackupConfiguration({
  configurations,
  backupStatus,
  recentBackups,
  backupHistory,
  storageInfo,
  error,
}: Props) {
  const [configValues, setConfigValues] = useState<Record<number, string>>(() => {
    const values: Record<number, string> = {};
    Object.values(configurations)
      .flat()
      .forEach(config => {
        values[config.id] = config.value;
      });
    return values;
  });

  const [isLoading, setIsLoading] = useState<Record<string, boolean>>({});
  const [changeReason, setChangeReason] = useState('');
  const [testType, setTestType] = useState<'connection' | 'storage' | 'full_test'>('connection');
  const [backupType, setBackupType] = useState<'database' | 'files' | 'full'>('full');
  const [activeTab, setActiveTab] = useState('settings');

  const handleConfigChange = (configId: number, value: string) => {
    setConfigValues(prev => ({ ...prev, [configId]: value }));
  };

  const handleSaveAll = () => {
    const configurationsToUpdate = Object.values(configurations)
      .flat()
      .filter(config => configValues[config.id] !== config.value)
      .map(config => ({
        id: config.id,
        value: configValues[config.id],
      }));

    if (configurationsToUpdate.length === 0) {
      return;
    }

    router.post(
      '/admin/config/backup',
      {
        configurations: configurationsToUpdate,
        reason: changeReason || 'Backup configuration update',
      },
      {
        onStart: () => setIsLoading(prev => ({ ...prev, save: true })),
        onFinish: () => {
          setIsLoading(prev => ({ ...prev, save: false }));
          setChangeReason('');
        },
      }
    );
  };

  const handleTest = () => {
    setIsLoading(prev => ({ ...prev, test: true }));
    router.post(
      '/admin/config/backup/test',
      {
        test_type: testType,
      },
      {
        onFinish: () => setIsLoading(prev => ({ ...prev, test: false })),
      }
    );
  };

  const handleRunBackup = () => {
    setIsLoading(prev => ({ ...prev, backup: true }));
    router.post(
      '/admin/config/backup/run',
      {
        backup_type: backupType,
      },
      {
        onFinish: () => setIsLoading(prev => ({ ...prev, backup: false })),
      }
    );
  };

  const getStatusBadge = (status: string) => {
    switch (status) {
      case 'active':
        return (
          <SAPBadge variant='success'>
            <CheckCircle size={12} />
            Active
          </SAPBadge>
        );
      case 'disabled':
        return (
          <SAPBadge variant='neutral'>
            <XCircle size={12} />
            Disabled
          </SAPBadge>
        );
      default:
        return (
          <SAPBadge variant='error'>
            <AlertTriangle size={12} />
            Error
          </SAPBadge>
        );
    }
  };

  const hasChanges = () => {
    return Object.values(configurations)
      .flat()
      .some(config => configValues[config.id] !== config.value);
  };

  const renderConfigInput = (config: Configuration) => {
    const value = configValues[config.id] || '';
    const hasChanged = value !== config.value;

    if (config.type === 'boolean') {
      const isEnabled = value === 'true' || value === '1';
      return (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
          <SAPToggle
            checked={isEnabled}
            onChange={checked => handleConfigChange(config.id, checked ? 'true' : 'false')}
            label={config.display_name}
          />
          <SAPBadge variant={isEnabled ? 'success' : 'neutral'}>
            {isEnabled ? 'Enabled' : 'Disabled'}
          </SAPBadge>
          {hasChanged && <SAPBadge variant='warning'>Modified</SAPBadge>}
        </div>
      );
    }

    if (config.key === 'backup_frequency') {
      return (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
          <label
            style={{
              fontSize: 'var(--sap-font-caption)',
              fontWeight: '500',
              color: 'var(--auth-gray-800)',
            }}
          >
            {config.display_name}
          </label>
          <SAPSelect
            value={value}
            onChange={val => handleConfigChange(config.id, val)}
            placeholder='Select frequency'
            options={[
              { value: 'daily', label: 'Daily' },
              { value: 'weekly', label: 'Weekly' },
              { value: 'monthly', label: 'Monthly' },
            ]}
          />
          {hasChanged && <SAPBadge variant='warning'>Modified</SAPBadge>}
        </div>
      );
    }

    return (
      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
        <label
          style={{
            fontSize: 'var(--sap-font-caption)',
            fontWeight: '500',
            color: 'var(--auth-gray-800)',
          }}
        >
          {config.display_name}
        </label>
        <SAPInput
          type={config.type === 'number' ? 'number' : 'text'}
          value={value}
          onChange={e => handleConfigChange(config.id, e.target.value)}
          placeholder={config.description}
        />
        {hasChanged && <SAPBadge variant='warning'>Modified</SAPBadge>}
      </div>
    );
  };

  return (
    <DashboardLayout
      title='Backup Settings'
      subtitle='Configure automated backups and data protection settings'
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Configuration', href: '/admin/config' },
        { label: 'Backup Configuration' },
      ]}
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant='secondary'
            onClick={handleTest}
            disabled={isLoading.test}
            icon={<Shield size={16} />}
          >
            {isLoading.test ? 'Testing...' : 'Test System'}
          </SAPButton>
          <SAPButton
            variant='primary'
            onClick={handleSaveAll}
            disabled={isLoading.save || !hasChanges()}
            icon={<Save size={16} />}
          >
            {isLoading.save ? 'Saving...' : 'Save Changes'}
          </SAPButton>
        </div>
      }
    >
      <Head title='Backup Configuration' />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {error && (
          <SAPAlert variant='error' title='Configuration Error' icon={<AlertTriangle size={16} />}>
            {error}
          </SAPAlert>
        )}

        <SAPTabs value={activeTab} onValueChange={setActiveTab}>
          <SAPTabsList>
            <SAPTabsTrigger value='settings' icon={<Settings size={16} />}>
              Backup Settings
            </SAPTabsTrigger>
            <SAPTabsTrigger value='monitoring' icon={<BarChart3 size={16} />}>
              Status & Monitoring
            </SAPTabsTrigger>
            <SAPTabsTrigger value='history' icon={<Clock size={16} />}>
              Backup History
            </SAPTabsTrigger>
            <SAPTabsTrigger value='manual' icon={<Play size={16} />}>
              Manual Operations
            </SAPTabsTrigger>
          </SAPTabsList>

          <SAPTabsContent value='settings'>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {Object.entries(configurations).map(([groupName, configs]) => (
                <SAPCard
                  key={groupName}
                  title={groupName}
                  subtitle={`Configure ${groupName.toLowerCase()} for the backup system`}
                  icon={
                    groupName === 'Storage Settings' ? (
                      <HardDrive size={20} />
                    ) : groupName === 'Schedule Settings' ? (
                      <Calendar size={20} />
                    ) : groupName === 'Content Settings' ? (
                      <FileText size={20} />
                    ) : (
                      <Settings size={20} />
                    )
                  }
                >
                  <div
                    style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}
                  >
                    {configs.map(config => (
                      <div
                        key={config.id}
                        style={{
                          display: 'flex',
                          flexDirection: 'column',
                          gap: 'var(--sap-space-xs)',
                        }}
                      >
                        {renderConfigInput(config)}
                        <p
                          style={{
                            fontSize: 'var(--sap-font-caption)',
                            color: 'var(--auth-gray-600)',
                            lineHeight: '1.4',
                          }}
                        >
                          {config.description}
                        </p>
                        {config.requires_restart && (
                          <SAPBadge variant='warning'>
                            <RefreshCw size={12} />
                            Requires Restart
                          </SAPBadge>
                        )}
                      </div>
                    ))}
                  </div>
                </SAPCard>
              ))}

              {hasChanges() && (
                <SAPCard
                  title='Save Changes'
                  subtitle='Provide a reason for these configuration changes'
                  icon={<Save size={20} />}
                >
                  <div
                    style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}
                  >
                    <div
                      style={{
                        display: 'flex',
                        flexDirection: 'column',
                        gap: 'var(--sap-space-xs)',
                      }}
                    >
                      <label
                        style={{
                          fontSize: 'var(--sap-font-caption)',
                          fontWeight: '500',
                          color: 'var(--auth-gray-800)',
                        }}
                      >
                        Change Reason (Optional)
                      </label>
                      <SAPTextarea
                        value={changeReason}
                        onChange={e => setChangeReason(e.target.value)}
                        placeholder="Describe why you're making these changes..."
                        rows={3}
                      />
                    </div>
                    <SAPButton
                      variant='primary'
                      onClick={handleSaveAll}
                      disabled={isLoading.save}
                      icon={isLoading.save ? <RefreshCw size={16} /> : <Save size={16} />}
                      fullWidth
                    >
                      {isLoading.save ? 'Saving Changes...' : 'Save All Changes'}
                    </SAPButton>
                  </div>
                </SAPCard>
              )}
            </div>
          </SAPTabsContent>

          <SAPTabsContent value='monitoring'>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              <SAPCard
                title='Backup System Status'
                subtitle='Current backup system status and configuration'
                icon={<Server size={20} />}
                actions={getStatusBadge(backupStatus.status || 'unknown')}
              >
                <div
                  style={{
                    display: 'grid',
                    gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
                    gap: 'var(--sap-space-md)',
                  }}
                >
                  <div>
                    <label
                      style={{
                        fontSize: 'var(--sap-font-caption)',
                        fontWeight: '500',
                        color: 'var(--auth-gray-800)',
                        display: 'block',
                        marginBottom: 'var(--sap-space-xs)',
                      }}
                    >
                      System Status
                    </label>
                    <p
                      style={{
                        fontSize: 'var(--sap-font-body)',
                        color: 'var(--auth-gray-600)',
                      }}
                    >
                      {backupStatus.enabled ? 'Enabled' : 'Disabled'}
                    </p>
                  </div>
                  <div>
                    <label
                      style={{
                        fontSize: 'var(--sap-font-caption)',
                        fontWeight: '500',
                        color: 'var(--auth-gray-800)',
                        display: 'block',
                        marginBottom: 'var(--sap-space-xs)',
                      }}
                    >
                      Last Backup
                    </label>
                    <p
                      style={{
                        fontSize: 'var(--sap-font-body)',
                        color: 'var(--auth-gray-600)',
                      }}
                    >
                      {backupStatus.last_backup
                        ? new Date(backupStatus.last_backup.date).toLocaleString()
                        : 'Never'}
                    </p>
                  </div>
                  <div>
                    <label
                      style={{
                        fontSize: 'var(--sap-font-caption)',
                        fontWeight: '500',
                        color: 'var(--auth-gray-800)',
                        display: 'block',
                        marginBottom: 'var(--sap-space-xs)',
                      }}
                    >
                      Next Backup
                    </label>
                    <p
                      style={{
                        fontSize: 'var(--sap-font-body)',
                        color: 'var(--auth-gray-600)',
                      }}
                    >
                      {backupStatus.next_backup
                        ? new Date(backupStatus.next_backup).toLocaleString()
                        : 'Not scheduled'}
                    </p>
                  </div>
                  <div>
                    <label
                      style={{
                        fontSize: 'var(--sap-font-caption)',
                        fontWeight: '500',
                        color: 'var(--auth-gray-800)',
                        display: 'block',
                        marginBottom: 'var(--sap-space-xs)',
                      }}
                    >
                      Storage Usage
                    </label>
                    <p
                      style={{
                        fontSize: 'var(--sap-font-body)',
                        color: 'var(--auth-gray-600)',
                      }}
                    >
                      {backupStatus.storage_usage?.used || '0 GB'} /{' '}
                      {backupStatus.storage_usage?.total || '0 GB'}
                    </p>
                  </div>
                </div>
              </SAPCard>

              {storageInfo && (
                <SAPCard
                  title='Storage Information'
                  subtitle='Backup storage usage and capacity details'
                  icon={<HardDrive size={20} />}
                >
                  <div
                    style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}
                  >
                    <div>
                      <div
                        style={{
                          display: 'flex',
                          justifyContent: 'space-between',
                          fontSize: 'var(--sap-font-caption)',
                          marginBottom: 'var(--sap-space-xs)',
                        }}
                      >
                        <span>Storage Usage</span>
                        <span>{storageInfo.usage_percentage}%</span>
                      </div>
                      <div
                        style={{
                          width: '100%',
                          height: '8px',
                          backgroundColor: 'var(--auth-gray-200)',
                          borderRadius: '4px',
                          overflow: 'hidden',
                        }}
                      >
                        <div
                          style={{
                            width: `${storageInfo.usage_percentage}%`,
                            height: '100%',
                            backgroundColor:
                              storageInfo.usage_percentage > 80
                                ? '#dc2626'
                                : storageInfo.usage_percentage > 60
                                  ? '#f59e0b'
                                  : '#059669',
                            transition: 'width 0.3s ease',
                          }}
                        />
                      </div>
                    </div>
                    <div
                      style={{
                        display: 'grid',
                        gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
                        gap: 'var(--sap-space-md)',
                      }}
                    >
                      <div>
                        <label
                          style={{
                            fontSize: 'var(--sap-font-caption)',
                            fontWeight: '500',
                            color: 'var(--auth-gray-800)',
                            display: 'block',
                            marginBottom: 'var(--sap-space-xs)',
                          }}
                        >
                          Storage Path
                        </label>
                        <p
                          style={{
                            fontSize: 'var(--sap-font-caption)',
                            color: 'var(--auth-gray-600)',
                            fontFamily: 'monospace',
                          }}
                        >
                          {storageInfo.path}
                        </p>
                      </div>
                      <div>
                        <label
                          style={{
                            fontSize: 'var(--sap-font-caption)',
                            fontWeight: '500',
                            color: 'var(--auth-gray-800)',
                            display: 'block',
                            marginBottom: 'var(--sap-space-xs)',
                          }}
                        >
                          Available Space
                        </label>
                        <p
                          style={{
                            fontSize: 'var(--sap-font-body)',
                            color: 'var(--auth-gray-600)',
                          }}
                        >
                          {storageInfo.available_space}
                        </p>
                      </div>
                    </div>
                  </div>
                </SAPCard>
              )}

              <SAPCard
                title='Test Backup System'
                subtitle="Test your backup configuration to ensure it's working correctly"
                icon={<Shield size={20} />}
              >
                <div
                  style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}
                >
                  <div
                    style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}
                  >
                    <label
                      style={{
                        fontSize: 'var(--sap-font-caption)',
                        fontWeight: '500',
                        color: 'var(--auth-gray-800)',
                      }}
                    >
                      Test Type
                    </label>
                    <SAPSelect
                      value={testType}
                      onChange={(value: 'connection' | 'storage' | 'full_test') =>
                        setTestType(value)
                      }
                      placeholder='Select test type'
                      options={[
                        { value: 'connection', label: 'Test Connection' },
                        { value: 'storage', label: 'Test Storage' },
                        { value: 'full_test', label: 'Full System Test' },
                      ]}
                    />
                  </div>

                  <SAPButton
                    variant='primary'
                    onClick={handleTest}
                    disabled={isLoading.test}
                    icon={isLoading.test ? <RefreshCw size={16} /> : <Shield size={16} />}
                    fullWidth
                  >
                    {isLoading.test ? 'Testing...' : 'Run Test'}
                  </SAPButton>
                </div>
              </SAPCard>
            </div>
          </SAPTabsContent>

          <SAPTabsContent value='history'>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              <SAPCard
                title='Recent Backups'
                subtitle='Latest backup operations and their status'
                icon={<Clock size={20} />}
              >
                <div
                  style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
                >
                  {recentBackups.map(backup => (
                    <div
                      key={backup.id}
                      style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                        alignItems: 'center',
                        padding: 'var(--sap-space-md)',
                        backgroundColor: 'var(--sap-background-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        border: '1px solid var(--sap-border-color)',
                      }}
                    >
                      <div
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          gap: 'var(--sap-space-sm)',
                        }}
                      >
                        <div
                          style={{
                            padding: 'var(--sap-space-xs)',
                            backgroundColor: 'var(--auth-gray-100)',
                            borderRadius: 'var(--sap-border-radius)',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                          }}
                        >
                          {backup.type === 'full' ? (
                            <Archive size={16} />
                          ) : backup.type === 'database' ? (
                            <Database size={16} />
                          ) : (
                            <FileText size={16} />
                          )}
                        </div>
                        <div>
                          <p
                            style={{
                              fontSize: 'var(--sap-font-body)',
                              fontWeight: '500',
                              color: 'var(--auth-gray-900)',
                              margin: '0 0 var(--sap-space-xs) 0',
                              textTransform: 'capitalize',
                            }}
                          >
                            {backup.type} Backup
                          </p>
                          <p
                            style={{
                              fontSize: 'var(--sap-font-caption)',
                              color: 'var(--auth-gray-600)',
                              margin: 0,
                            }}
                          >
                            {new Date(backup.created_at).toLocaleString()} • {backup.duration}
                          </p>
                        </div>
                      </div>
                      <div style={{ textAlign: 'right' }}>
                        <SAPBadge variant={backup.status === 'completed' ? 'success' : 'error'}>
                          {backup.status}
                        </SAPBadge>
                        <p
                          style={{
                            fontSize: 'var(--sap-font-caption)',
                            color: 'var(--auth-gray-600)',
                            margin: 'var(--sap-space-xs) 0 0 0',
                          }}
                        >
                          {backup.size}
                        </p>
                      </div>
                    </div>
                  ))}
                </div>
              </SAPCard>

              {backupHistory.length > 0 && (
                <SAPCard
                  title='Backup History'
                  subtitle='Complete backup operation history'
                  icon={<Archive size={20} />}
                >
                  <div
                    style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}
                  >
                    {backupHistory.map((entry, index) => (
                      <div
                        key={index}
                        style={{
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'center',
                          padding: 'var(--sap-space-sm) 0',
                          borderBottom:
                            index < backupHistory.length - 1
                              ? '1px solid var(--sap-border-color)'
                              : 'none',
                        }}
                      >
                        <span
                          style={{
                            fontSize: 'var(--sap-font-body)',
                            color: 'var(--auth-gray-900)',
                          }}
                        >
                          {entry.date}
                        </span>
                        <div
                          style={{
                            display: 'flex',
                            alignItems: 'center',
                            gap: 'var(--sap-space-sm)',
                          }}
                        >
                          <SAPBadge variant={entry.status === 'success' ? 'success' : 'error'}>
                            {entry.status}
                          </SAPBadge>
                          <span
                            style={{
                              fontSize: 'var(--sap-font-caption)',
                              color: 'var(--auth-gray-600)',
                            }}
                          >
                            {entry.size}
                          </span>
                        </div>
                      </div>
                    ))}
                  </div>
                </SAPCard>
              )}
            </div>
          </SAPTabsContent>

          <SAPTabsContent value='manual'>
            <SAPCard
              title='Manual Backup Operations'
              subtitle='Run backup operations manually outside of scheduled backups'
              icon={<Play size={20} />}
            >
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                <div
                  style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}
                >
                  <label
                    style={{
                      fontSize: 'var(--sap-font-caption)',
                      fontWeight: '500',
                      color: 'var(--auth-gray-800)',
                    }}
                  >
                    Backup Type
                  </label>
                  <SAPSelect
                    value={backupType}
                    onChange={(value: 'database' | 'files' | 'full') => setBackupType(value)}
                    placeholder='Select backup type'
                    options={[
                      { value: 'database', label: 'Database Only' },
                      { value: 'files', label: 'Files Only' },
                      { value: 'full', label: 'Full Backup' },
                    ]}
                  />
                </div>

                <SAPAlert
                  variant='warning'
                  title='Important Information'
                  icon={<AlertTriangle size={16} />}
                >
                  Manual backups may take several minutes to complete depending on the size of your
                  data. The system will remain operational during the backup process.
                </SAPAlert>

                <SAPButton
                  variant='primary'
                  onClick={handleRunBackup}
                  disabled={isLoading.backup}
                  icon={isLoading.backup ? <RefreshCw size={16} /> : <Play size={16} />}
                  fullWidth
                >
                  {isLoading.backup
                    ? 'Starting Backup...'
                    : `Start ${backupType.charAt(0).toUpperCase() + backupType.slice(1)} Backup`}
                </SAPButton>
              </div>
            </SAPCard>
          </SAPTabsContent>
        </SAPTabs>
      </div>
    </DashboardLayout>
  );
}
