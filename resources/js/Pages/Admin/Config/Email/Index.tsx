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
  Mail,
  Server,
  Shield,
  TestTube,
  Save,
  RefreshCw,
  AlertTriangle,
  CheckCircle,
  XCircle,
  Settings,
  Clock,
  Eye,
  EyeOff,
  Send,
  Activity,
} from 'lucide-react';
import MailTemplatesTab from '@/components/admin/MailTemplatesTab';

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

interface EmailStatus {
  status?: string;
  status_message?: string;
  driver?: string;
  host?: string;
  port?: number;
  encryption?: string;
  from_address?: string;
  from_name?: string;
  username?: string;
  has_password?: boolean;
  queue_enabled?: boolean;
  last_test?: any;
  is_configured?: boolean;
  has_credentials?: boolean;
}

interface TestResults {
  success: boolean;
  message: string;
  timestamp: string;
}

interface Props {
  configurations: Record<string, Configuration[]>;
  emailStatus: EmailStatus;
  recentChanges: any[];
  mailTemplates?: Record<string, any[]>;
  error?: string;
}

export default function EmailConfiguration({
  configurations,
  emailStatus,
  recentChanges,
  mailTemplates,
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
  const [testEmail, setTestEmail] = useState('');
  const [testType, setTestType] = useState<'connection' | 'send_test'>('connection');
  const [isTesting, setIsTesting] = useState(false);
  const [showPasswords, setShowPasswords] = useState<Record<number, boolean>>({});
  const [activeTab, setActiveTab] = useState('settings');

  const handleConfigChange = (configId: number, value: string) => {
    setConfigValues(prev => ({ ...prev, [configId]: value }));
  };

  const togglePasswordVisibility = (configId: number) => {
    setShowPasswords(prev => ({ ...prev, [configId]: !prev[configId] }));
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
      '/admin/config/email',
      {
        configurations: configurationsToUpdate,
        reason: changeReason || 'Email configuration update',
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

  const handleTestEmail = () => {
    if (testType === 'send_test' && !testEmail) {
      return;
    }

    setIsTesting(true);
    router.post(
      '/admin/config/email/test',
      {
        test_type: testType,
        test_email: testEmail,
      },
      {
        onFinish: () => setIsTesting(false),
      }
    );
  };

  const getStatusBadge = (status: any) => {
    // Determine status based on actual email system status
    if (!status || !status.status) {
      return (
        <SAPBadge variant='neutral'>
          <Clock size={12} />
          Unknown
        </SAPBadge>
      );
    }

    switch (status.status) {
      case 'configured':
        return (
          <SAPBadge variant='success'>
            <CheckCircle size={12} />
            Configured
          </SAPBadge>
        );
      case 'partial':
        return (
          <SAPBadge variant='warning'>
            <AlertTriangle size={12} />
            Partial
          </SAPBadge>
        );
      case 'error':
        return (
          <SAPBadge variant='error'>
            <XCircle size={12} />
            Error
          </SAPBadge>
        );
      case 'default':
        return (
          <SAPBadge variant='neutral'>
            <Settings size={12} />
            Default
          </SAPBadge>
        );
      default:
        return (
          <SAPBadge variant='neutral'>
            <Clock size={12} />
            Unknown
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

    if (config.key === 'mail_driver') {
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
            placeholder='Select email driver'
            options={[
              { value: 'smtp', label: 'SMTP' },
              { value: 'sendmail', label: 'Sendmail' },
              { value: 'mailgun', label: 'Mailgun' },
              { value: 'ses', label: 'Amazon SES' },
              { value: 'postmark', label: 'Postmark' },
            ]}
          />
          {hasChanged && <SAPBadge variant='warning'>Modified</SAPBadge>}
        </div>
      );
    }

    if (config.key === 'mail_encryption') {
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
            placeholder='Select encryption method'
            options={[
              { value: 'tls', label: 'TLS' },
              { value: 'ssl', label: 'SSL' },
              { value: 'none', label: 'None' },
            ]}
          />
          {hasChanged && <SAPBadge variant='warning'>Modified</SAPBadge>}
        </div>
      );
    }

    if (config.is_sensitive) {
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
          <div style={{ position: 'relative' }}>
            <SAPInput
              type={showPasswords[config.id] ? 'text' : 'password'}
              value={value}
              onChange={e => handleConfigChange(config.id, e.target.value)}
              placeholder={config.description}
            />
            <button
              type='button'
              onClick={() => togglePasswordVisibility(config.id)}
              style={{
                position: 'absolute',
                right: 'var(--sap-space-sm)',
                top: '50%',
                transform: 'translateY(-50%)',
                background: 'none',
                border: 'none',
                cursor: 'pointer',
                color: 'var(--auth-gray-500)',
                padding: '4px',
              }}
            >
              {showPasswords[config.id] ? <EyeOff size={16} /> : <Eye size={16} />}
            </button>
          </div>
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
      title='Email Settings'
      subtitle='Configure SMTP settings and email delivery options'
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Configuration', href: '/admin/config' },
        { label: 'Email Configuration' },
      ]}
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant='secondary'
            onClick={handleTestEmail}
            disabled={isTesting}
            icon={<TestTube size={16} />}
          >
            {isTesting ? 'Testing...' : 'Test Email'}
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
      <Head title='Email Configuration' />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {error && (
          <SAPAlert variant='error' title='Configuration Error' icon={<AlertTriangle size={16} />}>
            {error}
          </SAPAlert>
        )}

        <SAPTabs value={activeTab} onValueChange={setActiveTab}>
          <SAPTabsList>
            <SAPTabsTrigger value='settings' icon={<Settings size={16} />}>
              Email Settings
            </SAPTabsTrigger>
            <SAPTabsTrigger value='test' icon={<TestTube size={16} />}>
              Test Configuration
            </SAPTabsTrigger>
            <SAPTabsTrigger value='status' icon={<Activity size={16} />}>
              Status & History
            </SAPTabsTrigger>
            <SAPTabsTrigger value='templates' icon={<Mail size={16} />}>
              Mail Templates
            </SAPTabsTrigger>
          </SAPTabsList>

          <SAPTabsContent value='settings'>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {Object.entries(configurations).map(([groupName, configs]) => (
                <SAPCard
                  key={groupName}
                  title={groupName}
                  subtitle={`Configure ${groupName.toLowerCase()} for the email system`}
                  icon={groupName === 'SMTP Settings' ? <Server size={20} /> : <Mail size={20} />}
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

          <SAPTabsContent value='test'>
            <SAPCard
              title='Test Email Configuration'
              subtitle="Test your email settings to ensure they're working correctly"
              icon={<TestTube size={20} />}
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
                    Test Type
                  </label>
                  <SAPSelect
                    value={testType}
                    onChange={(value: 'connection' | 'send_test') => setTestType(value)}
                    placeholder='Select test type'
                    options={[
                      { value: 'connection', label: 'Test SMTP Connection' },
                      { value: 'send_test', label: 'Send Test Email' },
                    ]}
                  />
                </div>

                {testType === 'send_test' && (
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
                      Test Email Address
                    </label>
                    <SAPInput
                      type='email'
                      value={testEmail}
                      onChange={e => setTestEmail(e.target.value)}
                      placeholder='Enter email address to send test email'
                    />
                  </div>
                )}

                <SAPButton
                  variant='primary'
                  onClick={handleTestEmail}
                  disabled={isTesting || (testType === 'send_test' && !testEmail)}
                  icon={isTesting ? <RefreshCw size={16} /> : <Send size={16} />}
                  fullWidth
                >
                  {isTesting ? 'Testing...' : 'Run Test'}
                </SAPButton>
              </div>
            </SAPCard>
          </SAPTabsContent>

          <SAPTabsContent value='status'>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              <SAPCard
                title='Email System Status'
                subtitle='Current email configuration and connection status'
                icon={<Server size={20} />}
                actions={getStatusBadge(emailStatus)}
              >
                {emailStatus.status_message && (
                  <div
                    style={{
                      padding: 'var(--sap-space-sm)',
                      backgroundColor:
                        emailStatus.status === 'configured'
                          ? 'rgba(34, 197, 94, 0.1)'
                          : emailStatus.status === 'partial'
                            ? 'rgba(245, 158, 11, 0.1)'
                            : emailStatus.status === 'error'
                              ? 'rgba(239, 68, 68, 0.1)'
                              : 'rgba(107, 114, 128, 0.1)',
                      borderRadius: 'var(--sap-border-radius)',
                      marginBottom: 'var(--sap-space-md)',
                      border: `1px solid ${
                        emailStatus.status === 'configured'
                          ? 'rgba(34, 197, 94, 0.2)'
                          : emailStatus.status === 'partial'
                            ? 'rgba(245, 158, 11, 0.2)'
                            : emailStatus.status === 'error'
                              ? 'rgba(239, 68, 68, 0.2)'
                              : 'rgba(107, 114, 128, 0.2)'
                      }`,
                    }}
                  >
                    <p
                      style={{
                        fontSize: 'var(--sap-font-body)',
                        color:
                          emailStatus.status === 'configured'
                            ? '#059669'
                            : emailStatus.status === 'partial'
                              ? '#d97706'
                              : emailStatus.status === 'error'
                                ? '#dc2626'
                                : '#6b7280',
                        margin: 0,
                        fontWeight: '500',
                      }}
                    >
                      {emailStatus.status_message}
                    </p>
                  </div>
                )}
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
                      Driver
                    </label>
                    <p
                      style={{
                        fontSize: 'var(--sap-font-body)',
                        color: 'var(--auth-gray-600)',
                      }}
                    >
                      {emailStatus.driver || 'Not configured'}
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
                      Host
                    </label>
                    <p
                      style={{
                        fontSize: 'var(--sap-font-body)',
                        color: 'var(--auth-gray-600)',
                      }}
                    >
                      {emailStatus.host || 'Not configured'}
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
                      Port
                    </label>
                    <p
                      style={{
                        fontSize: 'var(--sap-font-body)',
                        color: 'var(--auth-gray-600)',
                      }}
                    >
                      {emailStatus.port || 'Not configured'}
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
                      Encryption
                    </label>
                    <p
                      style={{
                        fontSize: 'var(--sap-font-body)',
                        color: 'var(--auth-gray-600)',
                      }}
                    >
                      {emailStatus.encryption || 'None'}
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
                      From Address
                    </label>
                    <p
                      style={{
                        fontSize: 'var(--sap-font-body)',
                        color: 'var(--auth-gray-600)',
                      }}
                    >
                      {emailStatus.from_address || 'Not configured'}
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
                      Queue Enabled
                    </label>
                    <p
                      style={{
                        fontSize: 'var(--sap-font-body)',
                        color: 'var(--auth-gray-600)',
                      }}
                    >
                      {emailStatus.queue_enabled ? 'Yes' : 'No'}
                    </p>
                  </div>
                </div>
              </SAPCard>

              {recentChanges.length > 0 && (
                <SAPCard
                  title='Recent Changes'
                  subtitle='Configuration change history'
                  icon={<Clock size={20} />}
                >
                  <div
                    style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}
                  >
                    {recentChanges.map((change, index) => (
                      <div
                        key={index}
                        style={{
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'flex-start',
                          padding: 'var(--sap-space-md)',
                          backgroundColor: 'var(--sap-background-color)',
                          borderRadius: 'var(--sap-border-radius)',
                          border: '1px solid var(--sap-border-color)',
                        }}
                      >
                        <div>
                          <p
                            style={{
                              fontSize: 'var(--sap-font-body)',
                              fontWeight: '500',
                              color: 'var(--auth-gray-900)',
                              margin: '0 0 var(--sap-space-xs) 0',
                            }}
                          >
                            {change.key}
                          </p>
                          <p
                            style={{
                              fontSize: 'var(--sap-font-caption)',
                              color: 'var(--auth-gray-600)',
                              margin: 0,
                            }}
                          >
                            {change.reason}
                          </p>
                        </div>
                        <div style={{ textAlign: 'right' }}>
                          <p
                            style={{
                              fontSize: 'var(--sap-font-caption)',
                              color: 'var(--auth-gray-600)',
                              margin: '0 0 var(--sap-space-xs) 0',
                            }}
                          >
                            {change.changed_by}
                          </p>
                          <p
                            style={{
                              fontSize: 'var(--sap-font-caption)',
                              color: 'var(--auth-gray-500)',
                              margin: 0,
                            }}
                          >
                            {new Date(change.changed_at).toLocaleString()}
                          </p>
                        </div>
                      </div>
                    ))}
                  </div>
                </SAPCard>
              )}
            </div>
          </SAPTabsContent>

          <SAPTabsContent value='templates'>
            <MailTemplatesTab templates={mailTemplates} />
          </SAPTabsContent>
        </SAPTabs>
      </div>
    </DashboardLayout>
  );
}
