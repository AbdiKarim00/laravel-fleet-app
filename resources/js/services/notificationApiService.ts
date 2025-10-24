import { NotificationLog, NotificationPreference } from "@/types";

interface NotificationResponse extends NotificationLog {}
interface PreferenceUpdateResponse extends NotificationPreference {}

export class NotificationApiService {
  private static instance: NotificationApiService;
  private baseUrl = '/api/notifications';

  static getInstance(): NotificationApiService {
    if (!NotificationApiService.instance) {
      NotificationApiService.instance = new NotificationApiService();
    }
    return NotificationApiService.instance;
  }

  private async fetchApi<T>(url: string, options?: RequestInit): Promise<T> {
    const response = await fetch(url, {
      ...options,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': this.getCsrfToken(),
        ...(options?.headers || {}),
      },
      credentials: 'same-origin',
    });

    if (!response.ok) {
      const errorData = await response.json();
      throw new Error(errorData.message || `API request failed with status ${response.status}`);
    }
    return response.json();
  }

  /**
   * Get unread notifications for the current user.
   */
  async getUnreadNotifications(limit: number = 10): Promise<NotificationResponse[]> {
    return this.fetchApi<NotificationResponse[]>(`${this.baseUrl}/unread?limit=${limit}`);
  }

  /**
   * Get all notifications for the current user.
   */
  async getAllNotifications(): Promise<NotificationResponse[]> {
    return this.fetchApi<NotificationResponse[]>(`${this.baseUrl}/all`);
  }

  /**
   * Mark a specific notification as read.
   */
  async markAsRead(notificationId: string): Promise<{ message: string }> {
    return this.fetchApi<{ message: string }>(`${this.baseUrl}/${notificationId}/read`, {
      method: 'POST',
    });
  }

  /**
   * Mark all unread notifications as read.
   */
  async markAllAsRead(): Promise<{ message: string }> {
    return this.fetchApi<{ message: string }>(`${this.baseUrl}/mark-all-read`, {
      method: 'POST',
    });
  }

  /**
   * Delete a specific notification.
   */
  async deleteNotification(notificationId: string): Promise<{ message: string }> {
    return this.fetchApi<{ message: string }>(`${this.baseUrl}/${notificationId}/delete`, {
      method: 'DELETE',
    });
  }

  /**
   * Get current user's notification preferences.
   */
  async getNotificationPreferences(): Promise<NotificationPreference[]> {
    return this.fetchApi<NotificationPreference[]>(`${this.baseUrl}/preferences`);
  }

  /**
   * Update current user's notification preferences.
   */
  async updateNotificationPreferences(preferences: any): Promise<PreferenceUpdateResponse[]> {
    return this.fetchApi<PreferenceUpdateResponse[]>(`${this.baseUrl}/preferences`, {
      method: 'POST',
      body: JSON.stringify(preferences),
    });
  }

  private getCsrfToken(): string {
    const tokenElement = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');
    return tokenElement ? tokenElement.content : '';
  }
}

export const notificationApiService = NotificationApiService.getInstance();
