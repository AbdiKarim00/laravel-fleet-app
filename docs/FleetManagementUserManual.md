# Laravel Fleet Management System - User Manual

## Table of Contents
1. [Introduction](#introduction)
2. [System Overview](#system-overview)
3. [Getting Started](#getting-started)
4. [User Roles and Permissions](#user-roles-and-permissions)
5. [Vehicle Management](#vehicle-management)
6. [Driver Management](#driver-management)
7. [Booking System](#booking-system)
8. [Fleet Management Dashboard](#fleet-management-dashboard)
9. [Activity Logs and Audit Trail](#activity-logs-and-audit-trail)
10. [Calendar Integration](#calendar-integration)
11. [Notifications](#notifications)
12. [Reports and Analytics](#reports-and-analytics)
13. [Troubleshooting](#troubleshooting)
14. [API Documentation](#api-documentation)

## Introduction

The Laravel Fleet Management System is a comprehensive web-based application designed for managing vehicle fleets, driver assignments, and transportation operations. Built with Laravel and modern frontend technologies, it provides real-time monitoring, activity tracking, and comprehensive reporting capabilities.

## System Overview

### Key Features
- **Vehicle Management**: Complete lifecycle management of fleet vehicles
- **Driver Management**: Comprehensive driver profiles and compliance tracking
- **Booking System**: Advanced booking workflow with approval processes
- **Real-time Dashboard**: Live monitoring of fleet operations
- **Activity Logging**: Complete audit trail of all system activities
- **Calendar Integration**: Visual scheduling and availability management
- **Notification System**: Real-time alerts and notifications
- **Reports & Analytics**: Comprehensive reporting and data analysis
- **Multi-role Support**: Different access levels for various user types

### Technical Architecture
- **Backend**: Laravel 10+ with PHP 8.1+
- **Frontend**: React/TypeScript with Inertia.js
- **Database**: MySQL/PostgreSQL
- **Real-time**: Polling-based updates with WebSocket support
- **Authentication**: Laravel Sanctum with role-based access control
- **File Storage**: Local/S3 storage for documents and uploads

## Getting Started

### System Requirements
- PHP 8.1 or higher
- Composer
- Node.js 16+ and npm/pnpm
- MySQL 5.7+ or PostgreSQL 12+
- Web server (Apache/Nginx)

### Installation
1. Clone the repository
2. Install PHP dependencies: `composer install`
3. Install Node dependencies: `npm install` or `pnpm install`
4. Copy environment file: `cp .env.example .env`
5. Configure database settings in `.env`
6. Generate application key: `php artisan key:generate`
7. Run migrations: `php artisan migrate`
8. Seed database: `php artisan db:seed`
9. Build assets: `npm run build` or `pnpm build`
10. Start the application: `php artisan serve`

### Initial Setup
1. Create admin user account
2. Configure system settings
3. Set up vehicle pools
4. Add initial vehicles and drivers
5. Configure notification preferences

## User Roles and Permissions

### System Administrator
- Full system access
- User management
- System configuration
- All vehicle and driver operations
- Complete audit trail access

### Transport Officer
- Fleet management dashboard access
- Vehicle and driver management
- Booking approval and management
- Activity log monitoring
- Report generation

### Regular User
- Create and manage own bookings
- View assigned vehicles and drivers
- Receive notifications
- Limited reporting access

### Permissions Matrix

| Permission | Admin | Transport Officer | User |
|------------|-------|------------------|------|
| vehicles.view | ✓ | ✓ | ✗ |
| vehicles.create | ✓ | ✓ | ✗ |
| vehicles.edit | ✓ | ✓ | ✗ |
| drivers.view | ✓ | ✓ | ✗ |
| drivers.create | ✓ | ✓ | ✗ |
| drivers.edit | ✓ | ✓ | ✗ |
| bookings.create | ✓ | ✓ | ✓ |
| bookings.approve | ✓ | ✓ | ✗ |
| bookings.view_all | ✓ | ✓ | ✗ |
| reports.view | ✓ | ✓ | Limited |
| system.config | ✓ | ✗ | ✗ |

## Vehicle Management

### Adding Vehicles
1. Navigate to Vehicles → Add Vehicle
2. Fill in vehicle details:
   - Registration number (required)
   - Make and model
   - Year of manufacture
   - Chassis and engine numbers
   - Fuel type and capacity
   - Passenger capacity
   - Current location
3. Set initial condition and mileage
4. Configure maintenance schedules
5. Upload vehicle documents

### Vehicle Status Management
- **Serviceable**: Available for bookings
- **Maintenance**: Undergoing repairs/service
- **Disposed**: Removed from active fleet

### Maintenance Tracking
- Schedule regular maintenance
- Track service history
- Monitor upcoming service dates
- Record maintenance costs
- Document issues and repairs

## Driver Management

### Adding Drivers
1. Navigate to Drivers → Add Driver
2. Link to user account or create profile
3. Enter license information:
   - License number and class
   - Expiry date
   - Issuing authority
4. Add emergency contacts
5. Upload required documents
6. Set availability status

### Compliance Monitoring
- License expiry tracking
- Medical certificate monitoring
- Training and certification tracking
- Performance ratings
- Incident reporting

### Driver Assignment
- Assign drivers to vehicles
- Track driver availability
- Monitor duty schedules
- Performance tracking

## Booking System

### Creating Bookings
1. Navigate to Bookings → New Booking
2. Select vehicle (or let system suggest)
3. Choose driver (optional)
4. Set date and time
5. Specify purpose and destination
6. Add passenger count and special requirements
7. Submit for approval (if required)

### Booking Workflow
1. **Pending**: Awaiting approval
2. **Approved**: Ready for dispatch
3. **Dispatched**: Vehicle assigned and ready
4. **In Progress**: Trip underway
5. **Completed**: Trip finished with completion report
6. **Cancelled**: Booking cancelled with reason

### Approval Process
- Automatic approval for certain pools/users
- Manual approval by transport officers
- Escalation for urgent requests
- Rejection with feedback

## Fleet Management Dashboard

### Dashboard Overview
The main dashboard provides:
- Real-time fleet status
- Pending approvals count
- Vehicle utilization metrics
- Recent activities feed
- Quick action buttons
- System health indicators

### Real-time Features
- Live updates every 30 seconds
- Status indicators for all components
- Notification panel
- Activity feed
- System alerts

### Calendar View
- Weekly/monthly calendar display
- Booking visualization
- Conflict detection
- Availability checking
- Click-to-view booking details

## Activity Logs and Audit Trail

### Activity Types
- **Booking Activities**: Created, updated, approved, rejected, cancelled
- **Vehicle Activities**: Created, updated, assigned, maintenance
- **Driver Activities**: Created, updated, assigned
- **User Activities**: Login/logout, permission changes
- **System Activities**: Configuration changes, reports
- **Security Events**: Failed logins, data access

### Activity Details
- Timestamp and user information
- Before/after values for changes
- IP address and user agent
- Session information
- Review status and notes

### Filtering and Search
- Filter by activity type, severity, user
- Date range filtering
- Search by description or reference
- Export capabilities

## Calendar Integration

### Calendar Features
- Interactive calendar interface
- Drag-and-drop booking display
- Color-coded status indicators
- Availability visualization
- Conflict detection
- Multiple view modes

### Integration Options
- Google Calendar sync (planned)
- Outlook Calendar integration (planned)
- ICS export functionality
- API endpoints for external systems

## Notifications

### Notification Types
- **Booking Notifications**: Status changes, approvals, rejections
- **Maintenance Alerts**: Service due, compliance issues
- **System Alerts**: Security events, errors
- **Reminder Notifications**: Upcoming bookings, deadlines

### Notification Channels
- In-app notifications
- Email notifications
- SMS notifications (planned)
- Push notifications (planned)

### Notification Settings
- Configure notification preferences
- Set notification schedules
- Choose delivery channels
- Manage notification history

## Reports and Analytics

### Standard Reports
- **Fleet Utilization Report**: Vehicle usage statistics
- **Driver Performance Report**: Driver metrics and ratings
- **Booking Summary Report**: Booking trends and patterns
- **Maintenance Report**: Service history and costs
- **Compliance Report**: License and certification status

### Custom Reports
- Build custom queries
- Schedule automated reports
- Export in multiple formats
- Share reports with stakeholders

### Analytics Dashboard
- Visual data representation
- Trend analysis
- Performance metrics
- Predictive insights

## Troubleshooting

### Common Issues

#### Booking Conflicts
**Problem**: Unable to create booking due to conflicts
**Solution**:
1. Check calendar for existing bookings
2. Verify vehicle availability
3. Ensure driver is not double-booked
4. Contact transport officer for assistance

#### Permission Errors
**Problem**: Access denied to certain features
**Solution**:
1. Verify user role and permissions
2. Contact system administrator
3. Check if account is properly configured

#### Notification Issues
**Problem**: Not receiving notifications
**Solution**:
1. Check notification preferences in settings
2. Verify email address is correct
3. Check spam folder
4. Contact support for technical issues

#### Performance Issues
**Problem**: Slow loading or unresponsive interface
**Solution**:
1. Clear browser cache
2. Check internet connection
3. Try different browser
4. Contact support if issue persists

## API Documentation

### Authentication
All API requests require authentication via Bearer token:

```
Authorization: Bearer YOUR_TOKEN_HERE
```

### Base URL
```
https://your-domain.com/api/v1
```

### Endpoints

#### Bookings
- `GET /bookings` - List bookings
- `POST /bookings` - Create booking
- `GET /bookings/{id}` - Get booking details
- `PUT /bookings/{id}` - Update booking
- `DELETE /bookings/{id}` - Delete booking
- `POST /bookings/{id}/approve` - Approve booking
- `POST /bookings/{id}/reject` - Reject booking

#### Vehicles
- `GET /vehicles` - List vehicles
- `POST /vehicles` - Create vehicle
- `GET /vehicles/{id}` - Get vehicle details
- `PUT /vehicles/{id}` - Update vehicle
- `DELETE /vehicles/{id}` - Delete vehicle

#### Drivers
- `GET /drivers` - List drivers
- `POST /drivers` - Create driver
- `GET /drivers/{id}` - Get driver details
- `PUT /drivers/{id}` - Update driver
- `DELETE /drivers/{id}` - Delete driver

#### Activities
- `GET /activities` - List activities
- `GET /activities/{id}` - Get activity details
- `POST /activities/{id}/review` - Review activity

#### Analytics
- `GET /analytics/fleet-utilization` - Fleet utilization data
- `GET /analytics/booking-trends` - Booking trend data
- `GET /analytics/maintenance-summary` - Maintenance summary

### Response Formats
All responses follow this structure:

```json
{
  "success": true,
  "data": {...},
  "message": "Operation completed successfully",
  "errors": null
}
```

### Error Handling
Error responses include detailed error information:

```json
{
  "success": false,
  "data": null,
  "message": "Validation failed",
  "errors": {
    "field_name": ["Error message"]
  }
}
```

## Support and Maintenance

### Regular Maintenance Tasks
1. **Database Backups**: Daily automated backups
2. **Activity Archival**: Monthly cleanup of old activities
3. **System Updates**: Regular security and feature updates
4. **Performance Monitoring**: Weekly performance reviews

### Getting Help
- **User Documentation**: This manual and in-app help
- **Support Tickets**: Submit issues via the help desk
- **Training**: Request training sessions for new features
- **System Status**: Check system status page for outages

### Version History
- **v1.0.0**: Initial release with core functionality
- **v1.1.0**: Enhanced booking workflow and notifications
- **v1.2.0**: Activity logging and audit trail
- **v1.3.0**: Calendar integration and real-time features
- **v1.4.0**: Advanced reporting and analytics

---

For technical support or feature requests, please contact the system administrator or submit a support ticket through the help desk system.
