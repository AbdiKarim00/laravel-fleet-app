import React, { useState } from 'react';
import { useForm } from '@inertiajs/react';
import { X, Settings, Globe, Bell, Save, Shield, Clock } from 'lucide-react';
import { SAPInputField, SAPSelectField } from '@/components/sap/SAPFormField';
import { SAPButton } from '@/components/sap/SAPButton';
import { getCurrentTheme, setTheme, type ThemeMode } from '@/utils/themeManager';

interface SettingsModalProps {
  isOpen: boolean;
  onClose: () => void;
  settings?: {
    theme?: ThemeMode;
    language: string;
    timezone: string;
    notifications: {
      email: boolean;
      push: boolean;
      sms: boolean;
    };
    privacy: {
      profileVisible: boolean;
      activityVisible: boolean;
    };
  };
}

export default function SettingsModal({ isOpen, onClose, settings }: SettingsModalProps) {
  const [showSuccess, setShowSuccess] = useState(false);

  const { data, setData, put, processing } = useForm({
    theme: settings?.theme || getCurrentTheme(),
    language: settings?.language || 'en',
    timezone: settings?.timezone || 'UTC',
    notifications: {
      email: settings?.notifications?.email ?? true,
      push: settings?.notifications?.push ?? true,
      sms: settings?.notifications?.sms ?? false,
    },
    privacy: {
      profileVisible: settings?.privacy?.profileVisible ?? true,
      activityVisible: settings?.privacy?.activityVisible ?? true,
    },
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();

    // Apply theme change immediately
    if (data.theme !== getCurrentTheme()) {
      setTheme(data.theme);
    }

    put('/profile/settings', {
      onSuccess: () => {
        setShowSuccess(true);
        setTimeout(() => {
          onClose();
        }, 2000);
      },
    });
  };

  const themeOptions = [
    { value: 'light', label: '☀️ Light Theme' },
    { value: 'dark', label: '🌙 Dark Theme' },
    { value: 'system', label: '🖥️ System Theme' },
  ];

  const languageOptions = [
    { value: 'en', label: 'English' },
    { value: 'es', label: 'Español' },
    { value: 'fr', label: 'Français' },
    { value: 'de', label: 'Deutsch' },
    { value: 'it', label: 'Italiano' },
    { value: 'pt', label: 'Português' },
  ];

  const timezoneOptions = [
    { value: 'UTC', label: 'UTC (Coordinated Universal Time)' },
    { value: 'America/New_York', label: 'Eastern Time (ET)' },
    { value: 'America/Chicago', label: 'Central Time (CT)' },
    { value: 'America/Denver', label: 'Mountain Time (MT)' },
    { value: 'America/Los_Angeles', label: 'Pacific Time (PT)' },
    { value: 'Europe/London', label: 'Greenwich Mean Time (GMT)' },
    { value: 'Europe/Paris', label: 'Central European Time (CET)' },
    { value: 'Asia/Tokyo', label: 'Japan Standard Time (JST)' },
  ];

  if (!isOpen) return null;

  return (
    <div className='modal-overlay'>
      <div className='modal-container settings-modal'>
        <div className='sap-form-container'>
          <div className='sap-form-header'>
            <h2 className='sap-form-title'>
              <Settings size={20} />
              Settings
            </h2>
            <button onClick={onClose} className='modal-close-btn'>
              <X size={20} />
            </button>
          </div>

          <form onSubmit={handleSubmit} className='sap-form'>
            <div className='sap-form-content'>
              {/* Success Message */}
              {showSuccess && (
                <div className='sap-alert sap-alert-success'>
                  <div className='sap-alert-content'>
                    <div className='sap-alert-icon'>✓</div>
                    <div className='sap-alert-message'>Settings updated successfully!</div>
                  </div>
                </div>
              )}

              {/* Theme Settings */}
              <SAPSelectField
                label='Theme'
                name='theme'
                required
                value={data.theme}
                onChange={e => setData('theme', e.target.value as ThemeMode)}
                options={themeOptions}
                placeholder='Select theme'
                helperText='Choose your preferred color theme'
              />

              {/* Regional Settings */}
              <div
                style={{
                  display: 'grid',
                  gridTemplateColumns: '1fr 1fr',
                  gap: 'var(--sap-space-lg)',
                }}
              >
                <SAPSelectField
                  label='Language'
                  name='language'
                  required
                  value={data.language}
                  onChange={e => setData('language', e.target.value)}
                  options={languageOptions}
                  placeholder='Select language'
                />

                <SAPSelectField
                  label='Timezone'
                  name='timezone'
                  required
                  value={data.timezone}
                  onChange={e => setData('timezone', e.target.value)}
                  options={timezoneOptions}
                  placeholder='Select timezone'
                />
              </div>

              {/* Notification Preferences */}
              <div className='sap-form-field'>
                <label className='sap-form-label'>
                  <Bell size={16} />
                  Notification Preferences
                </label>
                <div className='checkbox-list'>
                  <label className='checkbox-item'>
                    <input
                      type='checkbox'
                      checked={data.notifications.email}
                      onChange={e =>
                        setData('notifications', {
                          ...data.notifications,
                          email: e.target.checked,
                        })
                      }
                      className='checkbox-input'
                    />
                    <div className='checkbox-item-content'>
                      <span className='checkbox-label'>Email notifications</span>
                      <span className='checkbox-description'>Receive system updates via email</span>
                    </div>
                  </label>

                  <label className='checkbox-item'>
                    <input
                      type='checkbox'
                      checked={data.notifications.push}
                      onChange={e =>
                        setData('notifications', {
                          ...data.notifications,
                          push: e.target.checked,
                        })
                      }
                      className='checkbox-input'
                    />
                    <div className='checkbox-item-content'>
                      <span className='checkbox-label'>Browser notifications</span>
                      <span className='checkbox-description'>
                        Show notifications in your browser
                      </span>
                    </div>
                  </label>

                  <label className='checkbox-item'>
                    <input
                      type='checkbox'
                      checked={data.notifications.sms}
                      onChange={e =>
                        setData('notifications', {
                          ...data.notifications,
                          sms: e.target.checked,
                        })
                      }
                      className='checkbox-input'
                    />
                    <div className='checkbox-item-content'>
                      <span className='checkbox-label'>SMS alerts</span>
                      <span className='checkbox-description'>Receive critical alerts via SMS</span>
                    </div>
                  </label>
                </div>
              </div>

              {/* Privacy Settings */}
              <div className='sap-form-field'>
                <label className='sap-form-label'>
                  <Shield size={16} />
                  Privacy Settings
                </label>
                <div className='checkbox-list'>
                  <label className='checkbox-item'>
                    <input
                      type='checkbox'
                      checked={data.privacy.profileVisible}
                      onChange={e =>
                        setData('privacy', {
                          ...data.privacy,
                          profileVisible: e.target.checked,
                        })
                      }
                      className='checkbox-input'
                    />
                    <div className='checkbox-item-content'>
                      <span className='checkbox-label'>Profile visibility</span>
                      <span className='checkbox-description'>
                        Allow others to view your profile
                      </span>
                    </div>
                  </label>

                  <label className='checkbox-item'>
                    <input
                      type='checkbox'
                      checked={data.privacy.activityVisible}
                      onChange={e =>
                        setData('privacy', {
                          ...data.privacy,
                          activityVisible: e.target.checked,
                        })
                      }
                      className='checkbox-input'
                    />
                    <div className='checkbox-item-content'>
                      <span className='checkbox-label'>Activity status</span>
                      <span className='checkbox-description'>
                        Show when you're online or active
                      </span>
                    </div>
                  </label>
                </div>
              </div>
            </div>

            <div className='sap-form-actions'>
              <SAPButton variant='secondary' onClick={onClose} disabled={processing}>
                Cancel
              </SAPButton>
              <SAPButton
                variant='primary'
                type='submit'
                disabled={processing}
                loading={processing}
                icon={<Save size={16} />}
              >
                {processing ? 'Saving...' : 'Save Settings'}
              </SAPButton>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}
