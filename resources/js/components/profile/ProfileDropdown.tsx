import React, { useState, useRef, useEffect } from 'react';
import { router } from '@inertiajs/react';
import { getCurrentTheme, setTheme, addThemeListener, type ThemeMode } from '@/utils/themeManager';
import {
  Settings,
  Shield,
  Bell,
  Moon,
  Sun,
  Monitor,
  Key,
  Edit,
  Activity,
  Globe,
  HelpCircle,
  Info,
  LogOut,
  Palette,
} from 'lucide-react';

// Import modal components
import EditProfileModal from './modals/EditProfileModal';
import ChangePasswordModal from './modals/ChangePasswordModal';
import SettingsModal from './modals/SettingsModal';
import NotificationsModal from './modals/NotificationsModal';
import ActiveSessionsModal from './modals/ActiveSessionsModal';
import HelpSupportModal from './modals/HelpSupportModal';

// Utility: get CSS variable or fallback
function getBrandColor() {
  if (typeof window !== 'undefined') {
    const root = window.getComputedStyle(document.documentElement);
    return root.getPropertyValue('--brand-primary') || '#FFD700';
  }
  return '#FFD700';
}

interface UserProfile {
  id: number;
  name: string;
  email: string;
  role: string;
  role_display_name?: string;
  department?: string;
  avatar?: string;
}

interface ProfileDropdownProps {
  user: UserProfile;
  className?: string;
  onLogoutClick?: () => void;
}

export default function ProfileDropdown({
  user,
  className = '',
  onLogoutClick,
}: ProfileDropdownProps) {
  const [isOpen, setIsOpen] = useState(false);
  const [activeModal, setActiveModal] = useState<string | null>(null);
  const [theme, setThemeState] = useState<ThemeMode>(() => getCurrentTheme());
  const dropdownRef = useRef<HTMLDivElement>(null);

  // Close dropdown when clicking outside
  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (dropdownRef.current && !dropdownRef.current.contains(event.target as Node)) {
        setIsOpen(false);
      }
    };

    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  // Close dropdown on escape key
  useEffect(() => {
    const handleEscape = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        setIsOpen(false);
      }
    };

    document.addEventListener('keydown', handleEscape);
    return () => document.removeEventListener('keydown', handleEscape);
  }, []);

  const handleLogout = () => {
    if (onLogoutClick) {
      onLogoutClick();
    } else {
      // Fallback to direct logout if no handler provided
      router.post('/logout');
    }
  };

  const openModal = (modalName: string) => {
    setActiveModal(modalName);
    setIsOpen(false); // Close dropdown when opening modal
  };

  const closeModal = () => {
    setActiveModal(null);
  };

  const toggleTheme = (newTheme: ThemeMode) => {
    setTheme(newTheme);
    setThemeState(newTheme);
  };

  // Listen for theme changes from other components
  useEffect(() => {
    const removeListener = addThemeListener(newTheme => {
      setThemeState(newTheme);
    });

    return removeListener;
  }, []);

  const getInitials = (name: string): string => {
    return name
      .split(' ')
      .map(word => word.charAt(0))
      .join('')
      .toUpperCase()
      .slice(0, 2);
  };

  const getRoleDisplayName = (user: UserProfile): string => {
    return user.role_display_name || user.role
      .split('_')
      .map(word => word.charAt(0).toUpperCase() + word.slice(1))
      .join(' ');
  };

  return (
    <>
      <div
        ref={dropdownRef}
        className={`profile-dropdown-trigger ${className}`}
        style={{ display: 'inline-flex', alignItems: 'center', position: 'relative' }}
      >
        <button
          onClick={() => setIsOpen(!isOpen)}
          className='profile-trigger'
          aria-label='User menu'
          aria-expanded={isOpen}
          style={{
            outline: isOpen ? `2px solid ${getBrandColor()}` : undefined,
            background: 'none',
            border: 'none',
            padding: 0,
            margin: 0,
            boxShadow: 'none',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            minWidth: 0,
            minHeight: 0,
            cursor: 'pointer',
          }}
        >
          <div
            className={`profile-avatar${isOpen ? ' profile-avatar-active' : ''}`}
            style={{
              background: user.avatar
                ? '#fff'
                : `linear-gradient(135deg, ${getBrandColor()} 0%, #764ba2 100%)`,
              boxShadow: isOpen
                ? `0 0 0 3px ${getBrandColor()}, 0 2px 8px rgba(0,0,0,0.08)`
                : undefined,
              border: isOpen ? `2px solid ${getBrandColor()}` : undefined,
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              width: 36,
              height: 36,
              borderRadius: '50%',
              overflow: 'hidden',
              minWidth: 36,
              minHeight: 36,
              transition: 'box-shadow 0.2s, border 0.2s',
            }}
          >
            {user.avatar ? (
              <img
                src={user.avatar}
                alt={user.name}
                className='avatar-image'
                style={{ width: 36, height: 36, borderRadius: '50%' }}
              />
            ) : (
              <div
                className='avatar-initials'
                style={{
                  width: '100%',
                  height: '100%',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: '#fff',
                  fontWeight: 600,
                  fontSize: 16,
                  letterSpacing: 1,
                  textTransform: 'uppercase',
                  background: 'none',
                }}
              >
                {getInitials(user.name)}
              </div>
            )}
          </div>
        </button>

        {isOpen && (
          <div
            className='profile-dropdown-menu'
            style={{ position: 'absolute', top: 'calc(100% + 8px)', right: 0, zIndex: 1000 }}
          >
            {/* User Info Section */}
            <div className='profile-section'>
              <div className='profile-header'>
                <div className='profile-avatar-large'>
                  {user.avatar ? (
                    <img src={user.avatar} alt={user.name} className='avatar-image' />
                  ) : (
                    <div className='avatar-initials'>{getInitials(user.name)}</div>
                  )}
                </div>
                <div className='profile-details'>
                  <h3 className='profile-name-large'>{user.name}</h3>
                  <p className='profile-email'>{user.email}</p>
                  <p className='profile-role-badge'>
                    {getRoleDisplayName(user)}
                    {user.department && ` • ${user.department}`}
                  </p>
                </div>
              </div>
            </div>

            <div className='profile-divider'></div>

            {/* Quick Stats */}
            <div className='profile-section'>
              <div className='profile-stats'>
                <div className='stat-item'>
                  <Activity size={16} />
                  <span>Active session</span>
                </div>
              </div>
            </div>

            <div className='profile-divider'></div>

            {/* Account Management */}
            <div className='profile-section'>
              <h4 className='section-title'>Account</h4>
              <button
                onClick={() => openModal('editProfile')}
                className='profile-menu-item'
                type='button'
              >
                <Edit size={16} />
                <span>Edit Profile</span>
              </button>
              <button
                onClick={() => openModal('changePassword')}
                className='profile-menu-item'
                type='button'
              >
                <Key size={16} />
                <span>Change Password</span>
              </button>
              <button
                onClick={() => openModal('settings')}
                className='profile-menu-item'
                type='button'
              >
                <Settings size={16} />
                <span>Account Settings</span>
              </button>
              <button
                onClick={() => openModal('notifications')}
                className='profile-menu-item'
                type='button'
              >
                <Bell size={16} />
                <span>Notifications</span>
              </button>
            </div>

            <div className='profile-divider'></div>

            {/* Security & Sessions */}
            <div className='profile-section'>
              <h4 className='section-title'>Security</h4>
              <button
                onClick={() => openModal('activeSessions')}
                className='profile-menu-item'
                type='button'
              >
                <Shield size={16} />
                <span>Active Sessions</span>
              </button>
              <button
                onClick={() => openModal('settings')}
                className='profile-menu-item'
                type='button'
              >
                <Shield size={16} />
                <span>Security Settings</span>
              </button>
            </div>

            <div className='profile-divider'></div>

            {/* Personalization */}
            <div className='profile-section'>
              <h4 className='section-title'>Preferences</h4>

              {/* Theme Selector */}
              <div
                className='profile-menu-item theme-selector'
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'space-between',
                  padding: '8px 12px',
                  cursor: 'default',
                }}
              >
                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                  <Palette size={16} />
                  <span>Theme</span>
                </div>
                <div
                  className='theme-options'
                  style={{
                    display: 'flex',
                    gap: '4px',
                    border: '1px solid rgba(0, 0, 0, 0.1)',
                    borderRadius: '6px',
                    padding: '2px',
                  }}
                >
                  <button
                    onClick={e => {
                      e.stopPropagation();
                      toggleTheme('light');
                    }}
                    className={`theme-option ${theme === 'light' ? 'active' : ''}`}
                    title='Light theme'
                    type='button'
                    style={{
                      padding: '6px',
                      border: 'none',
                      borderRadius: '4px',
                      background:
                        theme === 'light' ? 'var(--sap-color-primary, #0078d4)' : 'transparent',
                      color: theme === 'light' ? '#fff' : 'currentColor',
                      cursor: 'pointer',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                      transition: 'all 0.2s ease',
                    }}
                  >
                    <Sun size={14} />
                  </button>
                  <button
                    onClick={e => {
                      e.stopPropagation();
                      toggleTheme('dark');
                    }}
                    className={`theme-option ${theme === 'dark' ? 'active' : ''}`}
                    title='Dark theme'
                    type='button'
                    style={{
                      padding: '6px',
                      border: 'none',
                      borderRadius: '4px',
                      background:
                        theme === 'dark' ? 'var(--sap-color-primary, #0078d4)' : 'transparent',
                      color: theme === 'dark' ? '#fff' : 'currentColor',
                      cursor: 'pointer',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                      transition: 'all 0.2s ease',
                    }}
                  >
                    <Moon size={14} />
                  </button>
                  <button
                    onClick={e => {
                      e.stopPropagation();
                      toggleTheme('system');
                    }}
                    className={`theme-option ${theme === 'system' ? 'active' : ''}`}
                    title='System theme'
                    type='button'
                    style={{
                      padding: '6px',
                      border: 'none',
                      borderRadius: '4px',
                      background:
                        theme === 'system' ? 'var(--sap-color-primary, #0078d4)' : 'transparent',
                      color: theme === 'system' ? '#fff' : 'currentColor',
                      cursor: 'pointer',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                      transition: 'all 0.2s ease',
                    }}
                  >
                    <Monitor size={14} />
                  </button>
                </div>
              </div>

              <button
                onClick={() => openModal('settings')}
                className='profile-menu-item'
                type='button'
              >
                <Globe size={16} />
                <span>Language</span>
                <span className='menu-item-badge'>English</span>
              </button>
              <button
                onClick={() => openModal('settings')}
                className='profile-menu-item'
                type='button'
              >
                <Settings size={16} />
                <span>Dashboard Layout</span>
              </button>
            </div>

            <div className='profile-divider'></div>

            {/* Help & Support */}
            <div className='profile-section'>
              <button
                onClick={() => openModal('helpSupport')}
                className='profile-menu-item'
                type='button'
              >
                <HelpCircle size={16} />
                <span>Help & Support</span>
              </button>
              <button
                onClick={() => openModal('helpSupport')}
                className='profile-menu-item'
                type='button'
              >
                <Info size={16} />
                <span>About</span>
                <span className='menu-item-badge'>v2.1.0</span>
              </button>
            </div>

            <div className='profile-divider'></div>

            {/* Logout */}
            <div className='profile-section'>
              <button
                onClick={handleLogout}
                className='profile-menu-item logout-item'
                type='button'
              >
                <LogOut size={16} />
                <span>Sign Out</span>
              </button>
            </div>
          </div>
        )}
      </div>

      {/* Modals */}
      <EditProfileModal isOpen={activeModal === 'editProfile'} onClose={closeModal} user={user} />
      <ChangePasswordModal isOpen={activeModal === 'changePassword'} onClose={closeModal} />
      <SettingsModal
        isOpen={activeModal === 'settings'}
        onClose={closeModal}
        settings={{
          theme: theme,
          language: 'en',
          timezone: 'UTC',
          notifications: {
            email: true,
            push: true,
            sms: false,
          },
          privacy: {
            profileVisible: true,
            activityVisible: true,
          },
        }}
      />
      <NotificationsModal isOpen={activeModal === 'notifications'} onClose={closeModal} />
      <ActiveSessionsModal isOpen={activeModal === 'activeSessions'} onClose={closeModal} />
      <HelpSupportModal isOpen={activeModal === 'helpSupport'} onClose={closeModal} />
    </>
  );
}
