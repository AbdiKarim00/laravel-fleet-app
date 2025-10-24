# Laravel Reverb Real-Time Features Documentation

## 🚫 **Current Status: DISABLED**

**Date Disabled:** October 3, 2025  
**Reason:** Simplifying deployment and reducing complexity while real-time features are not fully implemented.

## 📋 **What Was Disabled**

Laravel Reverb WebSocket server has been disabled by changing the broadcast connection from `reverb` to `log` in the `.env` file:

```env
# BEFORE (Real-time enabled)
BROADCAST_CONNECTION=reverb

# AFTER (Real-time disabled)  
BROADCAST_CONNECTION=log
```

## 🔧 **Current Implementation Status**

### ✅ **Backend Components (Ready for Re-activation)**

1. **Events & Broadcasting**
   - `App\Events\RealTimeNotification` - User notifications
   - `App\Events\AuditLogCreated` - Audit trail events
   - Export progress events in `App\Services\Export\ProgressTracker`

2. **Services**
   - `App\Services\Export\RealTimeNotificationService` - Export progress updates
   - `App\Services\NotificationService` - Real-time user notifications
   - `App\Services\DashboardService::getRealtimeNotifications()` - Live dashboard updates

3. **Controllers**
   - `App\Http\Controllers\Export\ProgressController` - Export progress API
   - Real-time notification endpoints

4. **Configuration**
   - Reverb configuration in `config/broadcasting.php`
   - Environment variables already set up
   - Routes configured for WebSocket connections

### ⚠️ **Frontend Components (Needs Implementation)**

1. **Placeholder Code**
   - `resources/js/hooks/useRealTimeUpdates.ts` - Contains placeholder WebSocket logic
   - Dashboard components have real-time update hooks but use polling fallbacks

2. **Missing Implementation**
   - Actual WebSocket connection setup
   - Event listeners for real-time updates
   - Progress bar components for exports
   - Live notification components

## 🚀 **How to Re-Enable Real-Time Features**

### Step 1: Update Environment Configuration

```bash
# In .env file
BROADCAST_CONNECTION=reverb

# Reverb configuration (already set)
REVERB_APP_ID=398849
REVERB_APP_KEY=cpd0ueijdwalossixwes
REVERB_APP_SECRET=mqbsjwx6sfrpahuhxcz4
REVERB_HOST="localhost"
REVERB_PORT=8080
REVERB_SCHEME=http

# Frontend configuration (already set)
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

### Step 2: Start Reverb Server

```bash
# Start the WebSocket server
php artisan reverb:start

# Or run in background
php artisan reverb:start --host=0.0.0.0 --port=8080 &
```

### Step 3: Install Frontend Dependencies (if needed)

```bash
# Laravel Echo and Pusher JS should already be installed
npm install laravel-echo pusher-js
```

### Step 4: Implement Frontend WebSocket Connection

Update `resources/js/hooks/useRealTimeUpdates.ts`:

```typescript
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Initialize Echo with Reverb
window.Pusher = Pusher;
window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT,
    wssPort: import.meta.env.VITE_REVERB_PORT,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});
```

### Step 5: Implement Real-Time Features

1. **Export Progress Updates**
   ```typescript
   Echo.private(`exports.${exportId}`)
       .listen('ExportProgressUpdated', (e) => {
           updateProgressBar(e.progress);
       });
   ```

2. **User Notifications**
   ```typescript
   Echo.private(`users.${userId}.notifications`)
       .listen('realtime-notification', (e) => {
           showNotification(e.data);
       });
   ```

3. **Dashboard Live Updates**
   ```typescript
   Echo.channel('dashboard.metrics')
       .listen('MetricsUpdated', (e) => {
           updateDashboardMetrics(e.metrics);
       });
   ```

## 🎯 **Recommended Implementation Priority**

When you're ready to implement real-time features, tackle them in this order:

### Phase 1: Basic Notifications
- ✅ User notifications (login alerts, system messages)
- ✅ Assignment status updates
- ✅ Maintenance alerts

### Phase 2: Export Progress
- ✅ Real-time progress bars for data exports
- ✅ Export completion notifications
- ✅ Error handling for failed exports

### Phase 3: Dashboard Updates
- ✅ Live vehicle metrics
- ✅ Real-time assignment status
- ✅ Live maintenance alerts

### Phase 4: Advanced Features
- ✅ Live driver location updates (if GPS implemented)
- ✅ Real-time fuel consumption tracking
- ✅ Live maintenance scheduling updates

## 🔧 **Production Deployment Notes**

When deploying with Reverb enabled:

1. **Process Management**
   ```bash
   # Use supervisor or similar to manage Reverb process
   # Example supervisor config needed
   ```

2. **Load Balancing**
   - Configure sticky sessions for WebSocket connections
   - Consider Redis for scaling across multiple servers

3. **Security**
   - Configure proper CORS settings
   - Use WSS (secure WebSockets) in production
   - Implement proper authentication for private channels

## 📊 **Performance Impact**

**With Reverb Disabled:**
- ✅ Lower memory usage
- ✅ Fewer server processes
- ✅ Simpler deployment
- ✅ No WebSocket connection overhead

**With Reverb Enabled:**
- ⚠️ Additional 50-100MB memory usage
- ⚠️ Extra server process to monitor
- ⚠️ WebSocket connection management
- ✅ Better user experience
- ✅ Real-time updates
- ✅ Modern application feel

## 🐛 **Common Issues & Solutions**

### Issue: WebSocket Connection Failed
```bash
# Check if Reverb is running
php artisan reverb:start

# Check port availability
netstat -an | grep 8080
```

### Issue: Authentication Errors
```php
// Ensure proper channel authorization in routes/channels.php
Broadcast::channel('users.{id}.notifications', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
```

### Issue: Events Not Broadcasting
```bash
# Check queue worker is running
php artisan queue:work

# Check broadcast connection
php artisan tinker
>>> broadcast(new App\Events\RealTimeNotification([], '1'));
```

## 📝 **Testing Real-Time Features**

```bash
# Test WebSocket connection
php artisan tinker
>>> App\Events\RealTimeNotification::dispatch(['message' => 'test'], '1');

# Monitor Reverb logs
php artisan reverb:start --debug

# Test from browser console
Echo.private('users.1.notifications')
    .listen('realtime-notification', console.log);
```

## 🔄 **Migration Path**

Current state → Real-time enabled:

1. ✅ **Backend is ready** - All events and services implemented
2. ⚠️ **Frontend needs work** - Replace polling with WebSocket listeners
3. ✅ **Configuration exists** - Just change `BROADCAST_CONNECTION=reverb`
4. ⚠️ **Testing required** - Verify all real-time features work correctly

---

**Last Updated:** October 3, 2025  
**Next Review:** When real-time features are prioritized for implementation  
**Contact:** Development Team for questions about re-enabling Reverb