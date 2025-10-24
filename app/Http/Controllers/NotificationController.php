<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class NotificationController extends Controller
{
    public function __construct(
        private NotificationService $notificationService
    ) {}

    /**
     * Get unread notifications for the authenticated user.
     */
    public function getUnread(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            throw ValidationException::withMessages(['user' => 'Authentication required.']);
        }

        $limit = $request->query('limit', 10);
        $notifications = $this->notificationService->getUnreadNotifications($user, $limit);
        return response()->json($notifications);
    }

    /**
     * Get all notifications for the authenticated user.
     */
    public function getAll(): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            throw ValidationException::withMessages(['user' => 'Authentication required.']);
        }

        $notifications = $user->notifications()->paginate(15); // Using paginate for all notifications
        return response()->json($notifications);
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead(string $notificationId): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            throw ValidationException::withMessages(['user' => 'Authentication required.']);
        }

        $success = $this->notificationService->markAsRead($user, $notificationId);
        if (!$success) {
            return response()->json(['message' => 'Notification not found or already read.'], 404);
        }
        return response()->json(['message' => 'Notification marked as read.']);
    }

    /**
     * Mark all unread notifications as read for the authenticated user.
     */
    public function markAllAsRead(): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            throw ValidationException::withMessages(['user' => 'Authentication required.']);
        }

        $count = $this->notificationService->markAllAsRead($user);
        return response()->json(['message' => "{$count} notifications marked as read."]);
    }

    /**
     * Delete a specific notification.
     */
    public function delete(string $notificationId): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            throw ValidationException::withMessages(['user' => 'Authentication required.']);
        }

        $success = $this->notificationService->deleteNotification($user, $notificationId);
        if (!$success) {
            return response()->json(['message' => 'Notification not found.'], 404);
        }
        return response()->json(['message' => 'Notification deleted.']);
    }

    /**
     * Get notification preferences for the authenticated user.
     */
    public function preferences(): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            throw ValidationException::withMessages(['user' => 'Authentication required.']);
        }

        $preferences = $this->notificationService->getNotificationPreferences($user);
        return response()->json($preferences);
    }

    /**
     * Update notification preferences for the authenticated user.
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            throw ValidationException::withMessages(['user' => 'Authentication required.']);
        }

        $request->validate([
            '*.notification_type' => 'required|string',
            '*.channels' => 'required|array',
            '*.is_enabled' => 'required|boolean',
            '*.settings' => 'nullable|array',
        ]);

        try {
            $updatedPreferences = $this->notificationService->updatePreferences($user, $request->all());
            return response()->json($updatedPreferences);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Failed to update notification preferences', ['error' => $e->getMessage(), 'user_id' => $user->id]);
            return response()->json(['message' => 'Failed to update preferences.'], 500);
        }
    }
}