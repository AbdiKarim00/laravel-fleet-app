import React, { useState, useRef, useEffect } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { 
  User as UserIcon, 
  Settings, 
  Shield, 
  Bell, 
  LogOut, 
  X,
  Edit,
  Key,
  HelpCircle,
  Info
} from 'lucide-react';
import { User } from '@/types';
import EditProfileModal from './modals/EditProfileModal';
import ChangePasswordModal from './modals/ChangePasswordModal';
import SettingsModal from './modals/SettingsModal';
import ActiveSessionsModal from './modals/ActiveSessionsModal';
import NotificationsModal from './modals/NotificationsModal';
import HelpSupportModal from './modals/HelpSupportModal';
import NotificationBadge from '@/components/ui/NotificationBadge';

interface Notification {
  id: string;
  type: string;
  data: {
    title?: string;
    message?: string;
    type?: 'info' | 'success' | 'warning' | 'error';
    action_url?: string;
    [key: string]: any;
  };
  read_at: string | null;
  created_at: string;
}

interface SAPProfileSectionProps {
  user: User | null;
  className?: string;
  onLogoutClick?: () => void;
}

export default function SAPProfileSection({ 
  user, 
  className = "",
  onLogoutClick
}: SAPProfileSectionProps) {
  const [profileOpen, setProfileOpen] = useState(false);
  const [activeModal, setActiveModal] = useState<string | null>(null);
  const [notifications, setNotifications] = useState<Notification[]>([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [loadingNotifications, setLoadingNotifications] = useState(false);
  const containerRef = useRef<HTMLDivElement>(null);

  // Fetch initial unread count on mount
  useEffect(() => {
    const fetchUnreadCount = async () => {
      try {
        const response = await axios.get('/notifications/unread');
        setUnreadCount(response.data.count || 0);
      } catch (error) {
        console.error('Failed to fetch unread count:', error);
      }
    };

    if (user) {
      fetchUnreadCount();
    }
  }, [user]);

  const openProfile = () => {
    setProfileOpen(true);
  };

  const closeProfile = () => {
    setProfileOpen(false);
  };

  const openModal = (modalName: string) => {
    setActiveModal(modalName);
    setProfileOpen(false);
    
    // Fetch notifications when opening notifications modal
    if (modalName === 'notifications') {
      fetchNotifications();
    }
  };

  const fetchNotifications = async () => {
    if (loadingNotifications) return;
    
    setLoadingNotifications(true);
    
    try {
      const response = await axios.get('/notifications/all');
      const notificationData = response.data.notifications || [];
      setNotifications(notificationData);
      setUnreadCount(response.data.unread_count || 0);
    } catch (error) {
      console.error('Failed to fetch notifications:', error);
      setNotifications([]);
    } finally {
      setLoadingNotifications(false);
    }
  };

  const closeModal = () => {
    setActiveModal(null);
  };

  // Close dropdown when clicking outside
  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (containerRef.current && !containerRef.current.contains(event.target as Node)) {
        if (profileOpen) {
          closeProfile();
        }
      }
    };

    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, [profileOpen]);

  // Keyboard shortcuts
  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      // Ctrl+P or Cmd+P to open profile
      if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        e.preventDefault();
        openProfile();
      }
      // Escape to close profile
      if (e.key === 'Escape' && profileOpen) {
        closeProfile();
      }
    };

    document.addEventListener('keydown', handleKeyDown);
    return () => document.removeEventListener('keydown', handleKeyDown);
  }, [profileOpen]);

  const handleLogout = () => {
    // Close the profile dropdown first for better UX
    closeProfile();
    
    if (onLogoutClick) {
      onLogoutClick();
    } else {
      // Fallback to direct logout if no handler provided
      router.post('/logout');
    }
  };

  const getInitials = (name: string): string => {
    return name
      .split(' ')
      .map(word => word.charAt(0))
      .join('')
      .toUpperCase()
      .slice(0, 2);
  };

  const getRoleDisplayName = (user: any): string => {
    return user?.role_display_name || user?.role
      ?.split('_')
      .map((word: string) => word.charAt(0).toUpperCase() + word.slice(1))
      .join(' ') || 'User';
  };

  if (!user) {
    return null;
  }

  return (
    <>
      <div ref={containerRef} className={`profile-center ${className}`}>
        {!profileOpen ? (
          <div className="flex items-center gap-4">
            <button
              className="sap-header-action profile-trigger relative"
              onClick={openProfile}
              aria-label="Profile (Ctrl+P)"
              title="Profile (Ctrl+P)"
            >
              <UserIcon size={20} />
              {unreadCount > 0 && (
                <NotificationBadge count={unreadCount} size="sm" position="top-right" />
              )}
            </button>
          </div>
        ) : (
          <div className="profile-dropdown">
            <div className="profile-dropdown-header">
              <h3 className="profile-dropdown-title">Profile</h3>
              <button
                onClick={closeProfile}
                className="profile-close-btn"
                aria-label="Close profile"
              >
                <X size={16} />
              </button>
            </div>
            
            <div className="profile-dropdown-content">
              {/* User Info */}
              <div className="profile-user-section">
                <div className="profile-avatar-large">
                  {user?.avatar_url ? (
                    <img 
                      src={user.avatar_url} 
                      alt={user.name} 
                      className="avatar-image"
                      onError={(e) => {
                        e.currentTarget.style.display = 'none';
                        e.currentTarget.nextElementSibling?.classList.remove('hidden');
                      }}
                    />
                  ) : null}
                  <div className={`avatar-initials ${user?.avatar_url ? 'hidden' : ''}`}>
                    {getInitials(user?.name || 'User')}
                  </div>
                </div>
                <div className="profile-user-info">
                  <div className="profile-user-name">{user?.name || 'User'}</div>
                  <div className="profile-user-email">{user?.email || ''}</div>
                  <div className="profile-user-role">{getRoleDisplayName(user)}</div>
                </div>
              </div>

              {/* Profile Menu */}
              <div className="profile-menu">
                <button 
                  onClick={() => openModal('editProfile')} 
                  className="profile-menu-item"
                >
                  <Edit size={16} />
                  <span>Edit Profile</span>
                </button>
                <button 
                  onClick={() => openModal('changePassword')} 
                  className="profile-menu-item"
                >
                  <Key size={16} />
                  <span>Change Password</span>
                </button>
                <button 
                  onClick={() => openModal('settings')} 
                  className="profile-menu-item"
                >
                  <Settings size={16} />
                  <span>Settings</span>
                </button>
                <button 
                  onClick={() => openModal('activeSessions')} 
                  className="profile-menu-item"
                >
                  <Shield size={16} />
                  <span>Active Sessions</span>
                </button>
                <button 
                  onClick={() => openModal('notifications')} 
                  className="profile-menu-item"
                >
                  <div className="flex items-center gap-2">
                    <Bell size={16} />
                    {unreadCount > 0 && (
                      <NotificationBadge count={unreadCount} size="sm" position="inline" />
                    )}
                  </div>
                  <span>Notifications</span>
                </button>
                <button 
                  onClick={() => openModal('helpSupport')} 
                  className="profile-menu-item"
                >
                  <HelpCircle size={16} />
                  <span>Help & Support</span>
                </button>
              </div>
            </div>
            
            <div className="profile-dropdown-footer">
              <button onClick={handleLogout} className="profile-logout-btn">
                <LogOut size={16} />
                Sign Out
              </button>
            </div>
          </div>
        )}
      </div>

      {/* Modals */}
      {user && (
        <EditProfileModal
          isOpen={activeModal === 'editProfile'}
          onClose={closeModal}
          user={user}
        />
      )}
      <ChangePasswordModal
        isOpen={activeModal === 'changePassword'}
        onClose={closeModal}
      />
      <SettingsModal
        isOpen={activeModal === 'settings'}
        onClose={closeModal}
      />
      <ActiveSessionsModal
        isOpen={activeModal === 'activeSessions'}
        onClose={closeModal}
      />
      <NotificationsModal
        isOpen={activeModal === 'notifications'}
        onClose={closeModal}
        notifications={notifications}
        onRefresh={fetchNotifications}
      />
      <HelpSupportModal
        isOpen={activeModal === 'helpSupport'}
        onClose={closeModal}
      />
    </>
  );
}