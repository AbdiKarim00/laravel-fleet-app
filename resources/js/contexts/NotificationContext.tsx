import { createContext, useContext, useState, ReactNode } from 'react';
import ExportNotification from '@/components/ui/ExportNotification';

interface Notification {
  id: string;
  type: 'success' | 'error' | 'warning' | 'info';
  title: string;
  message: string;
  filename?: string;
  downloadUrl?: string;
  autoClose?: boolean;
  duration?: number;
}

interface NotificationContextType {
  notifications: Notification[];
  addNotification: (notification: Omit<Notification, 'id'>) => void;
  removeNotification: (id: string) => void;
  showExportSuccess: (message: string, filename?: string, downloadUrl?: string) => void;
  showExportError: (message: string) => void;
  showExportWarning: (message: string) => void;
  clearAll: () => void;
}

const NotificationContext = createContext<NotificationContextType | undefined>(undefined);

export function useNotifications() {
  const context = useContext(NotificationContext);
  if (!context) {
    throw new Error('useNotifications must be used within a NotificationProvider');
  }
  return context;
}

// Export alias for compatibility
export const useNotification = useNotifications;

interface NotificationProviderProps {
  children: ReactNode;
}

export function NotificationProvider({ children }: NotificationProviderProps) {
  const [notifications, setNotifications] = useState<Notification[]>([]);

  const addNotification = (notification: Omit<Notification, 'id'>) => {
    const id = Math.random().toString(36).substr(2, 9);
    const newNotification = { ...notification, id };
    
    setNotifications(prev => [...prev, newNotification]);
    
    // Auto-remove after duration if autoClose is true
    if (notification.autoClose !== false) {
      setTimeout(() => {
        removeNotification(id);
      }, notification.duration || 5000);
    }
  };

  const removeNotification = (id: string) => {
    setNotifications(prev => prev.filter(notification => notification.id !== id));
  };

  const showExportSuccess = (message: string, filename?: string, downloadUrl?: string) => {
    addNotification({
      type: 'success',
      title: 'Export Successful',
      message,
      filename,
      downloadUrl,
      autoClose: true,
      duration: 7000 // Longer duration for success with download option
    });
  };

  const showExportError = (message: string) => {
    addNotification({
      type: 'error',
      title: 'Export Failed',
      message,
      autoClose: true,
      duration: 8000 // Longer duration for errors so users can read suggestions
    });
  };

  const showExportWarning = (message: string) => {
    addNotification({
      type: 'warning',
      title: 'Export Warning',
      message,
      autoClose: true,
      duration: 6000
    });
  };

  const clearAll = () => {
    setNotifications([]);
  };

  const value = {
    notifications,
    addNotification,
    removeNotification,
    showExportSuccess,
    showExportError,
    showExportWarning,
    clearAll
  };

  return (
    <NotificationContext.Provider value={value}>
      {children}
      
      {/* Render notifications */}
      <div className="notification-container">
        {notifications.map((notification) => (
          <ExportNotification
            key={notification.id}
            type={notification.type}
            title={notification.title}
            message={notification.message}
            filename={notification.filename}
            downloadUrl={notification.downloadUrl}
            onClose={() => removeNotification(notification.id)}
            autoClose={notification.autoClose}
            duration={notification.duration}
          />
        ))}
      </div>
    </NotificationContext.Provider>
  );
}