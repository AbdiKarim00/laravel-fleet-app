import React, { useEffect } from 'react';
import { SAPCard } from '@/components/sap/SAPCard';
import { SAPButton } from '@/components/sap/SAPButton';
import { SAPBadge } from '@/components/sap/SAPBadge';
import { Bell, AlertTriangle, Info, CheckCircle, XCircle } from 'lucide-react';
import { NotificationLog } from '@/types';
import { usePage } from '@inertiajs/react';

declare global {
  interface Window {
    Echo: any;
  }
}

interface NotificationsWidgetProps {
  notifications: NotificationLog[];
  onMarkAsRead: (id: string) => void;
  onMarkAllAsRead: () => void;
  onDeleteNotification: (id: string) => void;
  onViewAllNotifications: () => void;
  onNewNotification: (notification: NotificationLog) => void; // Added for real-time
}

export function NotificationsWidget({
  notifications,
  onMarkAsRead,
  onMarkAllAsRead,
  onDeleteNotification,
  onViewAllNotifications,
  onNewNotification, // Added for real-time
}: NotificationsWidgetProps) {
  const { auth } = usePage().props as any; // Get auth user from Inertia props

  useEffect(() => {
    if (auth?.user?.id && window.Echo) {
      console.log(`Subscribing to private-users.${auth.user.id}.notifications channel`);
      const channel = window.Echo.private(`users.${auth.user.id}.notifications`);

      channel.listen('realtime-notification', (e: NotificationLog) => {
        console.log('Real-time notification received:', e);
        onNewNotification(e);
      });

      return () => {
        console.log(`Unsubscribing from private-users.${auth.user.id}.notifications channel`);
        window.Echo.leave(`users.${auth.user.id}.notifications`);
      };
    }
  }, [auth?.user?.id, onNewNotification]);

  const getNotificationIcon = (type: string) => {
    switch (type) {
      case 'RequestStatusChanged':
      case 'RequestApprovalNeeded':
        return <Info className="h-4 w-4" />;
      case 'ConflictDetected':
      case 'LicenseExpiry':
        return <AlertTriangle className="h-4 w-4" />;
      case 'RequestApproved':
        return <CheckCircle className="h-4 w-4" />;
      case 'RequestRejected':
        return <XCircle className="h-4 w-4" />;
      default:
        return <Bell className="h-4 w-4" />;
    }
  };

  const getNotificationVariant = (status: string) => {
    switch (status) {
      case 'failed':
      case 'bounced':
        return 'destructive';
      case 'pending':
        return 'warning';
      case 'sent':
      case 'delivered':
        return 'success';
      default:
        return 'neutral';
    }
  };

  return (
    <SAPCard
      title="Notifications"
      subtitle="Your latest alerts and updates"
      icon={<Bell className="h-5 w-5" />}
      actions={
        <div className="flex gap-2">
          <SAPButton size="sm" variant="secondary" onClick={onMarkAllAsRead}>
            Mark All Read
          </SAPButton>
          <SAPButton size="sm" onClick={onViewAllNotifications}>
            View All
          </SAPButton>
        </div>
      }
    >
      <div className="space-y-4">
        {notifications.length === 0 ? (
          <p className="text-center text-gray-500">No new notifications.</p>
        ) : (
          notifications.map((notification) => (
            <div
              key={notification.id}
              className={`flex items-start gap-3 p-3 rounded-md 
                ${notification.read_at ? 'bg-gray-50 text-gray-600' : 'bg-blue-50 text-blue-800'}
                dark:${notification.read_at ? 'dark:bg-gray-800 dark:text-gray-400' : 'dark:bg-blue-950 dark:text-blue-200'}
              `}
            >
              <div className="mt-1 flex-shrink-0">
                {getNotificationIcon(notification.type)}
              </div>
              <div className="flex-grow">
                <p className="font-medium">{notification.data.title || 'New Notification'}</p>
                <p className="text-sm">{notification.data.message || notification.content}</p>
                <div className="flex items-center gap-2 mt-1 text-xs text-gray-500 dark:text-gray-400">
                  <span>{new Date(notification.created_at).toLocaleString()}</span>
                  <SAPBadge variant={getNotificationVariant(notification.status)} size="sm">
                    {notification.status.replace(/_/g, ' ').toUpperCase()}
                  </SAPBadge>
                  {!notification.read_at && (
                    <SAPButton variant="ghost" size="sm" onClick={() => onMarkAsRead(notification.id)} className="ml-auto">
                      Mark as Read
                    </SAPButton>
                  )}
                  <SAPButton variant="ghost" size="sm" onClick={() => onDeleteNotification(notification.id)}>
                    Delete
                  </SAPButton>
                </div>
              </div>
            </div>
          ))
        )}
      </div>
    </SAPCard>
  );
}
