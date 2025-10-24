import React, { useState, useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import { 
  X, 
  Shield, 
  Monitor,
  Smartphone,
  Tablet,
  MapPin,
  Clock,
  AlertTriangle,
  Trash2,
  RefreshCw,
  Activity
} from 'lucide-react';
import { SAPButton } from '@/components/sap/SAPButton';

interface Session {
  id: string;
  device_type: 'desktop' | 'mobile' | 'tablet';
  browser: string;
  platform: string;
  ip_address: string;
  location: string;
  last_activity: string;
  is_current: boolean;
}

interface ActiveSessionsModalProps {
  isOpen: boolean;
  onClose: () => void;
  sessions?: Session[];
}

export default function ActiveSessionsModal({ isOpen, onClose, sessions = [] }: ActiveSessionsModalProps) {
  const [loading, setLoading] = useState(false);
  const [showSuccess, setShowSuccess] = useState(false);
  const { post, processing } = useForm();

  const terminateSession = (sessionId: string) => {
    post(`/sessions/${sessionId}/terminate`, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        setShowSuccess(true);
        setTimeout(() => setShowSuccess(false), 3000);
      }
    });
  };

  const terminateAllOtherSessions = () => {
    post('/sessions/terminate-others', {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        setShowSuccess(true);
        setTimeout(() => setShowSuccess(false), 3000);
      }
    });
  };

  const refreshSessions = () => {
    setLoading(true);
    // In a real app, this would refetch session data
    setTimeout(() => setLoading(false), 1000);
  };

  const getDeviceIcon = (deviceType: string) => {
    switch (deviceType) {
      case 'mobile':
        return <Smartphone size={20} />;
      case 'tablet':
        return <Tablet size={20} />;
      default:
        return <Monitor size={20} />;
    }
  };

  const formatLastActivity = (dateString: string) => {
    const date = new Date(dateString);
    const now = new Date();
    const diffInMinutes = Math.floor((now.getTime() - date.getTime()) / (1000 * 60));
    
    if (diffInMinutes < 1) {
      return 'Active now';
    } else if (diffInMinutes < 60) {
      return `${diffInMinutes} minutes ago`;
    } else if (diffInMinutes < 1440) {
      const hours = Math.floor(diffInMinutes / 60);
      return `${hours} hour${hours > 1 ? 's' : ''} ago`;
    } else {
      const days = Math.floor(diffInMinutes / 1440);
      return `${days} day${days > 1 ? 's' : ''} ago`;
    }
  };

  // Use actual sessions data or empty array
  const activeSessions = sessions || [];

  if (!isOpen) return null;

  return (
    <div className="modal-overlay">
      <div className="modal-container sessions-modal">
        <div className="sap-form-container">
          <div className="sap-form-header">
            <h2 className="sap-form-title">
              <Shield size={20} />
              Active Sessions
            </h2>
            <div className="sap-form-header-actions">
              <button
                onClick={refreshSessions}
                disabled={loading}
                className="sap-icon-btn"
                title="Refresh sessions"
              >
                <RefreshCw size={16} className={loading ? 'spinning' : ''} />
              </button>
              <button onClick={onClose} className="modal-close-btn">
                <X size={20} />
              </button>
            </div>
          </div>

          <div className="sap-form-content" style={{ maxHeight: '60vh', overflowY: 'auto' }}>
            {/* Success Message */}
            {showSuccess && (
              <div className="sap-alert sap-alert-success">
                <div className="sap-alert-content">
                  <div className="sap-alert-icon">✓</div>
                  <div className="sap-alert-message">
                    Sessions terminated successfully!
                  </div>
                </div>
              </div>
            )}

            {/* Security Notice */}
            <div className="sap-alert sap-alert-info">
              <div className="sap-alert-content">
                <div className="sap-alert-icon">
                  <AlertTriangle size={16} />
                </div>
                <div className="sap-alert-message">
                  <strong>Security Information</strong><br />
                  Review your active sessions and terminate any that you don't recognize. Each session represents a device or browser where you're signed in.
                </div>
              </div>
            </div>

            {/* Sessions List */}
            <div className="sessions-list-container">
              <h3 className="sap-section-title">Active Sessions ({activeSessions.length})</h3>
              {activeSessions.length === 0 ? (
                <div className="empty-sessions">
                  <Shield size={48} />
                  <h3>No active sessions</h3>
                  <p>You don't have any active sessions at the moment.</p>
                </div>
              ) : (
                <div className="sessions-list">
                  {activeSessions.map((session) => (
                  <div key={session.id} className={`session-item ${session.is_current ? 'current' : ''}`}>
                    <div className="session-icon">
                      {getDeviceIcon(session.device_type)}
                    </div>
                    
                    <div className="session-details">
                      <div className="session-header">
                        <div className="session-browser">
                          {session.browser} on {session.platform}
                          {session.is_current && (
                            <span className="current-session-badge">Current Session</span>
                          )}
                        </div>
                        <div className="session-activity">
                          <Clock size={12} />
                          {formatLastActivity(session.last_activity)}
                        </div>
                      </div>
                      
                      <div className="session-location">
                        <MapPin size={12} />
                        {session.location} • {session.ip_address}
                      </div>
                    </div>

                    {!session.is_current && (
                      <SAPButton
                        variant="danger"
                        size="sm"
                        onClick={() => terminateSession(session.id)}
                        disabled={processing}
                        icon={<Trash2 size={14} />}
                        title="Terminate this session"
                      >
                        Terminate
                      </SAPButton>
                    )}
                    </div>
                  ))}
                </div>
              )}
            </div>

            {/* Security Tips */}
            <div className="security-tips-container">
              <h3 className="sap-section-title">Security Best Practices</h3>
              <div className="security-tips">
                <ul className="security-tips-list">
                  <li>
                    <Activity size={14} />
                    Regularly review your active sessions
                  </li>
                  <li>
                    <MapPin size={14} />
                    Terminate sessions from unfamiliar locations
                  </li>
                  <li>
                    <Shield size={14} />
                    Use strong, unique passwords
                  </li>
                  <li>
                    <AlertTriangle size={14} />
                    Enable two-factor authentication when available
                  </li>
                </ul>
              </div>
            </div>
          </div>

          <div className="sap-form-actions">
            <SAPButton
              variant="danger"
              onClick={terminateAllOtherSessions}
              disabled={processing || activeSessions.filter(s => !s.is_current).length === 0}
              loading={processing}
              icon={<Trash2 size={16} />}
            >
              Terminate All Other Sessions
            </SAPButton>
            <SAPButton
              variant="secondary"
              onClick={onClose}
              disabled={processing}
            >
              Close
            </SAPButton>
          </div>
        </div>
      </div>
    </div>
  );
}