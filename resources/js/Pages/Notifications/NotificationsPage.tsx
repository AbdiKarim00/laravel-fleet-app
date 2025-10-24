import React, { useState, useEffect } from 'react';
import SAPDashboardLayout from '@/layouts/SAPDashboardLayout';
import { Head } from '@inertiajs/react';
import { NotificationsWidget } from '@/components/sap/NotificationsWidget';
import { notificationApiService } from '@/services/notificationApiService';
import { NotificationLog } from '@/types';

export default function NotificationsPage() {
  const [notifications, setNotifications] = useState<NotificationLog[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);

  const fetchNotifications = async () => {
    setLoading(true);
    setError(null);
    try {
      const fetchedNotifications = await notificationApiService.getAllNotifications();
      setNotifications(fetchedNotifications.data);
    } catch (err: any) {
      setError(err.message || 'Failed to fetch notifications.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchNotifications();
  }, []);

  const handleMarkAsRead = async (id: string) => {
    try {
      await notificationApiService.markAsRead(id);
      fetchNotifications(); // Refresh notifications
    } catch (err: any) {
      setError(err.message || 'Failed to mark notification as read.');
    }
  };

  const handleMarkAllAsRead = async () => {
    try {
      await notificationApiService.markAllAsRead();
      fetchNotifications(); // Refresh notifications
    } catch (err: any) {
      setError(err.message || 'Failed to mark all notifications as read.');
    }
  };

  const handleDeleteNotification = async (id: string) => {
    try {
      await notificationApiService.deleteNotification(id);
      fetchNotifications(); // Refresh notifications
    } catch (err: any) {
      setError(err.message || 'Failed to delete notification.');
    }
  };

  const handleViewAllNotifications = () => {
    // This page already shows all notifications, so we might just refresh or filter if needed.
    fetchNotifications();
  };

  const handleNewNotification = (newNotification: NotificationLog) => {
    setNotifications(prevNotifications => [newNotification, ...prevNotifications]);
  };

  if (loading) {
    return (
      <SAPDashboardLayout
        title="Notifications"
        subtitle="Your latest alerts and updates"
        breadcrumbs={[{ label: 'Notifications'}]}
      >
        <Head title="Notifications" />
        <div className="p-6 text-center">Loading notifications...</div>
      </SAPDashboardLayout>
    );
  }

  if (error) {
    return (
      <SAPDashboardLayout
        title="Notifications"
        subtitle="Your latest alerts and updates"
        breadcrumbs={[{ label: 'Notifications'}]}
      >
        <Head title="Notifications" />
        <div className="p-6 text-red-500 text-center">Error: {error}</div>
      </SAPDashboardLayout>
    );
  }

  return (
    <SAPDashboardLayout
      title="Notifications"
      subtitle="Your latest alerts and updates"
      breadcrumbs={[{ label: 'Notifications'}]}
    >
      <Head title="Notifications" />
      <div className="p-6">
        <NotificationsWidget
          notifications={notifications}
          onMarkAsRead={handleMarkAsRead}
          onMarkAllAsRead={handleMarkAllAsRead}
          onDeleteNotification={handleDeleteNotification}
          onViewAllNotifications={handleViewAllNotifications}
          onNewNotification={handleNewNotification}
        />
      </div>
    </SAPDashboardLayout>
  );
}
