# Admin Access Control Implementation Summary

## Task 12: Add role-based access controls for admin functions

This implementation adds comprehensive role-based access controls for admin functions, specifically focusing on access request management.

## Components Implemented

### 1. AdminAccessControlMiddleware
**File:** `app/Http/Middleware/AdminAccessControlMiddleware.php`

**Features:**
- Verifies user authentication before allowing access
- Checks user roles against required permissions
- Provides different error responses for web and API requests
- Logs unauthorized access attempts for security monitoring
- Supports multiple required roles for flexible permission management

**Key Methods:**
- `handle()` - Main middleware logic
- `isAccessRequestManagement()` - Identifies access request related routes
- `canManageAccessRequests()` - Checks specific permissions for access request management
- `logUnauthorizedAccess()` - Security event logging
- `logAdminAccess()` - Audit trail for successful admin actions

### 2. Enhanced SecurityController Authorization
**File:** `app/Http/Controllers/Admin/SecurityController.php`

**Added Methods:**
- `authorizeAccessRequestAction()` - Validates permissions for approval/rejection actions
- `logUnauthorizedAccessAttempt()` - Logs security events for unauthorized attempts
- `authorizeAccessRequestView()` - Validates permissions for viewing access requests

**Enhanced Existing Methods:**
- `approveAccess()` - Added authorization check before processing
- `rejectAccess()` - Added authorization check before processing
- `accessControl()` - Added authorization check for viewing requests
- `showAccessRequest()` - Added authorization check for viewing request details

### 3. Route Protection
**File:** `routes/web.php`

**Changes:**
- Added `admin.access` middleware group for access request management routes
- Applied enhanced authorization to approval, rejection, and viewing endpoints
- Maintained existing `role:system_admin` middleware for general security routes

### 4. Middleware Registration
**File:** `bootstrap/app.php`

**Changes:**
- Registered `AdminAccessControlMiddleware` as `admin.access` alias
- Available for use throughout the application

## Security Features

### Authorization Levels
1. **System Admin** - Full access to all security functions
2. **Security Admin** - Access to access request management (configurable)
3. **Regular Users** - No access to admin functions

### Security Event Logging
- All unauthorized access attempts are logged to `security_events` table
- Includes user ID, IP address, attempted action, and reason for denial
- Provides audit trail for security monitoring

### Error Handling
- **Web Requests:** Returns 403 HTTP status with error page
- **API Requests:** Returns JSON response with error details
- **Unauthenticated:** Redirects to login page

### Audit Trail
- Successful admin actions are logged for compliance
- Failed authorization attempts trigger security events
- Comprehensive logging for all access request management actions

## Testing

### Feature Tests
**File:** `tests/Feature/AdminAccessControlTest.php`

**Test Coverage:**
- System admin access permissions
- Security admin access permissions  
- Regular user access denial
- Transport officer access denial
- Unauthenticated user handling
- API request error responses
- Security event logging
- Authorization for different endpoints

### Unit Tests
**File:** `tests/Unit/Middleware/AdminAccessControlMiddlewareTest.php`

**Test Coverage:**
- Middleware authorization logic
- Role-based access control
- Error response formatting
- Security event logging
- Edge cases and error handling

## Requirements Satisfied

### Requirement 9.1 ✅
**WHEN accessing the access request management interface THEN the system SHALL verify admin permissions**
- Implemented through `AdminAccessControlMiddleware` and controller authorization checks

### Requirement 9.2 ✅
**WHEN non-admin users attempt to access approval functions THEN they SHALL be denied with appropriate error messages**
- Implemented with proper error responses for web and API requests

### Requirement 9.3 ✅
**WHEN different admin roles exist THEN the system SHALL enforce role-specific approval permissions**
- Implemented support for `system_admin` and `security_admin` roles

### Requirement 9.4 ✅
**WHEN audit logs are created THEN they SHALL include the admin user who performed each action**
- Implemented comprehensive audit logging with user identification

### Requirement 9.5 ✅
**IF unauthorized access is attempted THEN the system SHALL log the security event**
- Implemented security event logging for all unauthorized access attempts

### Requirement 9.6 ✅
**WHEN admin permissions change THEN access to approval functions SHALL be updated immediately**
- Implemented real-time permission checking on each request

## Usage

### Applying Middleware to Routes
```php
Route::middleware('admin.access:system_admin,security_admin')->group(function () {
    Route::post('/access/{id}/approve', [SecurityController::class, 'approveAccess']);
    Route::post('/access/{id}/reject', [SecurityController::class, 'rejectAccess']);
});
```

### Controller Authorization
```php
public function approveAccess(AccessRequestApprovalRequest $request, int $id)
{
    // Verify admin permissions for access request approval
    $this->authorizeAccessRequestAction('approve', $id);
    
    // Continue with approval logic...
}
```

### Security Event Monitoring
Security events are automatically logged to the `security_events` table and can be monitored through the admin security dashboard.

## Configuration

### Supported Admin Roles
- `system_admin` - Full administrative access
- `security_admin` - Access request management access

### Customization
The middleware can be easily extended to support additional roles or more granular permissions by modifying the `canManageAccessRequests()` method.

## Deployment Notes

1. Ensure all routes are properly protected with the new middleware
2. Verify that admin users have the correct roles assigned
3. Monitor security events for any unauthorized access attempts
4. Test all admin functions with different user roles before deployment

## Security Considerations

1. **Defense in Depth:** Multiple layers of authorization (middleware + controller)
2. **Audit Trail:** Comprehensive logging for compliance and monitoring
3. **Fail Secure:** Denies access by default if authorization fails
4. **Real-time Validation:** Checks permissions on every request
5. **Security Event Monitoring:** Automatic logging of suspicious activities