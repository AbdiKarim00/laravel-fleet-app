import React, { useState, useEffect } from 'react';
import AlertCard from './AlertCard';
import AlertBadge from './AlertBadge';
import { Bell, Filter, CheckCircle, X, RefreshCw } from 'lucide-react';

interface Alert {
  id: string;
  type: 'maintenance_due' | 'license_expiring' | 'booking_overdue' | 'vehicle_unavailable' | 'system_notification';
  severity: 'low' | 'medium' | 'high' | 'critical';
  title: string;
  message: string;
  actionRequired: boolean;
  dueDate?: string;
  relatedEntity?: {
    type: 'vehicle' | 'driver' | 'booking' | 'pool';
    id: string;
    name: string;
  };
  isRead: boolean;
  createdAt: string;
}

interface AlertPanelProps {
  alerts: Alert[];
  onAlertClick?: (alert: Alert) => void;
  onMarkAsRead?: (alertId: string) => void;
  onDismiss?: (alertId: string) => void;
  onBulkMarkAsRead?: (alertIds: string[]) => void;
  onRefresh?: () => void;
  maxVisible?: number;
  showFilters?: boolean;
  isLoading?: boolean;
}

const AlertPanel: React.FC<AlertPanelProps> = ({
  alerts,
  onAlertClick,
  onMarkAsRead,
  onDismiss,
  onBulkMarkAsRead,
  onRefresh,
  maxVisible = 10,
  showFilters = true,
  isLoading = false
}) => {
  const [isOpen, setIsOpen] = useState(false);
  const [filterSeverity, setFilterSeverity] = useState<string>('all');
  const [filterType, setFilterType] = useState<string>('all');
  const [showUnreadOnly, setShowUnreadOnly] = useState(false);

  // Filter alerts based on current filters
  const filteredAlerts = alerts.filter(alert => {
    if (filterSeverity !== 'all' && alert.severity !== filterSeverity) return false;
    if (filterType !== 'all' && alert.type !== filterType) return false;
    if (showUnreadOnly && alert.isRead) return false;
    return true;
  });

  const displayedAlerts = filteredAlerts.slice(0, maxVisible);
  const unreadCount = alerts.filter(alert => !alert.isRead).length;
  const criticalCount = alerts.filter(alert => alert.severity === 'critical' && !alert.isRead).length;
  const highestSeverity = criticalCount > 0 ? 'critical' : 
                         alerts.some(a => a.severity === 'high' && !a.isRead) ? 'high' :
                         alerts.some(a => a.severity === 'medium' && !a.isRead) ? 'medium' : 'low';

  const handleMarkAllAsRead = () => {
    const unreadIds = filteredAlerts.filter(alert => !alert.isRead).map(alert => alert.id);
    if (unreadIds.length > 0 && onBulkMarkAsRead) {
      onBulkMarkAsRead(unreadIds);
    }
  };

  return (
    <div style={{ position: 'relative' }}>
      {/* Alert Badge Trigger */}
      <AlertBadge
        count={unreadCount}
        severity={highestSeverity}
        onClick={() => setIsOpen(!isOpen)}
      />

      {/* Alert Panel Dropdown */}
      {isOpen && (
        <>
          {/* Backdrop */}
          <div
            style={{
              position: 'fixed',
              top: 0,
              left: 0,
              right: 0,
              bottom: 0,
              zIndex: 999
            }}
            onClick={() => setIsOpen(false)}
          />

          {/* Panel */}
          <div
            style={{
              position: 'absolute',
              top: '100%',
              right: 0,
              width: '400px',
              maxHeight: '600px',
              backgroundColor: 'var(--sap-background-color)',
              border: '1px solid var(--sap-border-color)',
              borderRadius: 'var(--sap-border-radius)',
              boxShadow: 'var(--sap-shadow-level-3)',
              zIndex: 1000,
              overflow: 'hidden',
              marginTop: 'var(--sap-space-xs)'
            }}
          >
            {/* Header */}
            <div style={{
              padding: 'var(--sap-space-md)',
              borderBottom: '1px solid var(--sap-border-color)',
              backgroundColor: 'var(--sap-background-color-secondary)'
            }}>
              <div style={{
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                marginBottom: showFilters ? 'var(--sap-space-sm)' : 0
              }}>
                <div style={{
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-sm)'
                }}>
                  <Bell size={16} color="var(--sap-icon-color)" />
                  <h3 style={{
                    margin: 0,
                    fontSize: 'var(--sap-font-size-medium)',
                    fontWeight: 'var(--sap-font-weight-semibold)',
                    color: 'var(--sap-text-color)'
                  }}>
                    Alerts ({unreadCount} unread)
                  </h3>
                </div>

                <div style={{ display: 'flex', gap: 'var(--sap-space-xs)' }}>
                  {onRefresh && (
                    <button
                      onClick={onRefresh}
                      disabled={isLoading}
                      style={{
                        background: 'none',
                        border: 'none',
                        cursor: isLoading ? 'not-allowed' : 'pointer',
                        padding: 'var(--sap-space-xs)',
                        borderRadius: 'var(--sap-border-radius)',
                        color: 'var(--sap-icon-color)',
                        opacity: isLoading ? 0.6 : 1
                      }}
                      title="Refresh alerts"
                    >
                      <RefreshCw 
                        size={14} 
                        style={{ 
                          animation: isLoading ? 'spin 1s linear infinite' : 'none' 
                        }} 
                      />
                    </button>
                  )}

                  {unreadCount > 0 && onBulkMarkAsRead && (
                    <button
                      onClick={handleMarkAllAsRead}
                      style={{
                        background: 'none',
                        border: 'none',
                        cursor: 'pointer',
                        padding: 'var(--sap-space-xs)',
                        borderRadius: 'var(--sap-border-radius)',
                        color: 'var(--sap-status-success)'
                      }}
                      title="Mark all as read"
                    >
                      <CheckCircle size={14} />
                    </button>
                  )}

                  <button
                    onClick={() => setIsOpen(false)}
                    style={{
                      background: 'none',
                      border: 'none',
                      cursor: 'pointer',
                      padding: 'var(--sap-space-xs)',
                      borderRadius: 'var(--sap-border-radius)',
                      color: 'var(--sap-icon-color)'
                    }}
                  >
                    <X size={14} />
                  </button>
                </div>
              </div>

              {/* Filters */}
              {showFilters && (
                <div style={{
                  display: 'flex',
                  gap: 'var(--sap-space-sm)',
                  alignItems: 'center',
                  flexWrap: 'wrap'
                }}>
                  <Filter size={14} color="var(--sap-icon-color)" />
                  
                  <select
                    value={filterSeverity}
                    onChange={(e) => setFilterSeverity(e.target.value)}
                    style={{
                      padding: '2px 6px',
                      border: '1px solid var(--sap-border-color)',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-small)',
                      backgroundColor: 'var(--sap-background-color)'
                    }}
                  >
                    <option value="all">All Severity</option>
                    <option value="critical">Critical</option>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                  </select>

                  <select
                    value={filterType}
                    onChange={(e) => setFilterType(e.target.value)}
                    style={{
                      padding: '2px 6px',
                      border: '1px solid var(--sap-border-color)',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-small)',
                      backgroundColor: 'var(--sap-background-color)'
                    }}
                  >
                    <option value="all">All Types</option>
                    <option value="maintenance_due">Maintenance</option>
                    <option value="license_expiring">License</option>
                    <option value="booking_overdue">Booking</option>
                    <option value="vehicle_unavailable">Vehicle</option>
                    <option value="system_notification">System</option>
                  </select>

                  <label style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-size-small)',
                    color: 'var(--sap-text-color)',
                    cursor: 'pointer'
                  }}>
                    <input
                      type="checkbox"
                      checked={showUnreadOnly}
                      onChange={(e) => setShowUnreadOnly(e.target.checked)}
                      style={{ width: '12px', height: '12px' }}
                    />
                    Unread only
                  </label>
                </div>
              )}
            </div>

            {/* Alerts List */}
            <div style={{
              maxHeight: '400px',
              overflowY: 'auto',
              padding: 'var(--sap-space-sm)'
            }}>
              {isLoading ? (
                <div style={{
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  padding: 'var(--sap-space-xl)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  <RefreshCw size={16} style={{ animation: 'spin 1s linear infinite', marginRight: '8px' }} />
                  Loading alerts...
                </div>
              ) : displayedAlerts.length === 0 ? (
                <div style={{
                  textAlign: 'center',
                  padding: 'var(--sap-space-xl)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  <Bell size={32} color="var(--sap-icon-color)" style={{ marginBottom: '8px' }} />
                  <p style={{ margin: 0, fontSize: 'var(--sap-font-size-small)' }}>
                    {alerts.length === 0 ? 'No alerts' : 'No alerts match your filters'}
                  </p>
                </div>
              ) : (
                <>
                  {displayedAlerts.map(alert => (
                    <AlertCard
                      key={alert.id}
                      alert={alert}
                      onView={onAlertClick}
                      onMarkAsRead={onMarkAsRead}
                      onDismiss={onDismiss}
                      compact={true}
                    />
                  ))}
                  
                  {filteredAlerts.length > maxVisible && (
                    <div style={{
                      textAlign: 'center',
                      padding: 'var(--sap-space-sm)',
                      fontSize: 'var(--sap-font-size-small)',
                      color: 'var(--sap-text-color-secondary)',
                      borderTop: '1px solid var(--sap-border-color)',
                      marginTop: 'var(--sap-space-sm)'
                    }}>
                      Showing {maxVisible} of {filteredAlerts.length} alerts
                    </div>
                  )}
                </>
              )}
            </div>
          </div>
        </>
      )}

      <style>{`
        @keyframes spin {
          from { transform: rotate(0deg); }
          to { transform: rotate(360deg); }
        }
      `}</style>
    </div>
  );
};

export default AlertPanel;