# Fleet Management System - Deployment Notes

## 🚀 **Current Configuration Status**

### ✅ **Active Services**
- **Web Server**: Laravel application
- **Database**: PostgreSQL/MySQL
- **Queue Worker**: Redis-based job processing
- **File Storage**: Local filesystem
- **Session Management**: Database-based sessions

### ⚠️ **Disabled Services**
- **Laravel Reverb (WebSocket Server)**: Disabled for simplicity
  - **Status**: `BROADCAST_CONNECTION=log` (real-time features disabled)
  - **Documentation**: See `docs/REVERB_REAL_TIME_FEATURES.md`
  - **Impact**: No real-time notifications or live updates
  - **Alternative**: Page-based notifications and manual refresh

## 🔧 **Required Services for Production**

### Minimum Requirements
```bash
# 1. Web server (Apache/Nginx + PHP-FPM)
# 2. Database server (PostgreSQL recommended)
# 3. Redis server (for queues and caching)
# 4. Queue worker process
php artisan queue:work --daemon

# 5. Scheduler (add to crontab)
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

### Optional Services (Currently Disabled)
```bash
# Laravel Reverb (WebSocket server) - DISABLED
# php artisan reverb:start --host=0.0.0.0 --port=8080

# To enable: Change BROADCAST_CONNECTION=reverb in .env
# See docs/REVERB_REAL_TIME_FEATURES.md for full instructions
```

## 📋 **Environment Configuration**

### Critical Settings
```env
APP_ENV=production
APP_DEBUG=false
BROADCAST_CONNECTION=log  # Real-time disabled
QUEUE_CONNECTION=redis
CACHE_DRIVER=redis
SESSION_DRIVER=database
```

### Database
```env
DB_CONNECTION=pgsql  # or mysql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=fleet_management
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### Redis (Required for Queues)
```env
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

## 🚦 **Service Status Check**

```bash
# Check application status
php artisan about

# Check queue worker
php artisan queue:monitor

# Check database connection
php artisan migrate:status

# Check Redis connection
php artisan tinker
>>> Redis::ping()
```

## 📊 **Performance Optimization**

### Current Optimizations
- ✅ **Opcache enabled** (recommended for production)
- ✅ **Config cached**: `php artisan config:cache`
- ✅ **Routes cached**: `php artisan route:cache`
- ✅ **Views cached**: `php artisan view:cache`
- ✅ **Real-time disabled**: Reduced server overhead

### Memory Usage (Typical)
- **Web processes**: ~50-80MB per worker
- **Queue worker**: ~30-50MB
- **Total (without Reverb)**: ~200-400MB for small deployment

## 🔄 **Deployment Checklist**

### Pre-Deployment
- [ ] Run tests: `php artisan test`
- [ ] Check environment config
- [ ] Backup database
- [ ] Verify Redis connectivity

### Deployment Steps
```bash
# 1. Pull latest code
git pull origin main

# 2. Install dependencies
composer install --no-dev --optimize-autoloader

# 3. Run migrations
php artisan migrate --force

# 4. Clear and cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Restart services
sudo systemctl restart php-fpm
sudo systemctl restart nginx
sudo supervisorctl restart laravel-worker
```

### Post-Deployment
- [ ] Verify application loads
- [ ] Check queue worker status
- [ ] Test critical features (login, vehicle management)
- [ ] Monitor logs for errors

## 🚨 **Troubleshooting**

### Common Issues

**Queue Jobs Not Processing**
```bash
# Check worker status
php artisan queue:monitor

# Restart worker
sudo supervisorctl restart laravel-worker
```

**Database Connection Issues**
```bash
# Test connection
php artisan migrate:status

# Check credentials in .env
```

**Performance Issues**
```bash
# Check opcache status
php -i | grep opcache

# Monitor memory usage
htop
```

**Real-Time Features Not Working**
- ✅ **Expected**: Real-time features are disabled
- 📖 **Solution**: See `docs/REVERB_REAL_TIME_FEATURES.md` to re-enable

## 📞 **Support Information**

- **Application Logs**: `storage/logs/laravel.log`
- **Queue Logs**: Check supervisor logs
- **Web Server Logs**: `/var/log/nginx/` or `/var/log/apache2/`
- **Real-Time Features**: Currently disabled (see documentation)

---

**Last Updated**: October 3, 2025  
**Configuration**: Real-time features disabled for simplified deployment