# Access Request Dependencies Audit Report

## Executive Summary

This document provides a comprehensive audit of all AccessRequest dependencies across the codebase. The audit identifies all files that need modification or removal, and establishes the correct removal order to prevent broken dependencies.

## Files to Remove Completely

### Models
- `app/Models/AccessRequest.php` - Core access request model
- `app/Models/AccessRequestAuditLog.php` - Audit logging for access requests

### Controllers
- `app/Http/Controllers/AccessRequestController.php` - User-facing access request controller
- `app/Http/Controllers/Admin/AccessRequestController.php` - Admin access request management

### Services
- `app/Services/AccessRequestService.php` - Core business logic for approval/rejection workflow
- `app/Services/AccessRequestEmailService.php` - Email notifications for access requests
- `app/Services/AccessRequestAuditService.php` - Audit logging service
- `app/Services/AccessRequestRateLimitService.php` - Rate limiting for submissions
- `app/Services/AccessRequestErrorHandler.php` - Error handling service
- `app/Services/ManualUserProvisioningService.php` - Manual user provisioning

### Middleware
- `app/Http/Middleware/AccessRequestMiddleware.php` - Access request specific middleware
- `app/Http/Middleware/AccessRequestRateLimitMiddleware.php` - Rate limiting middleware

### Request Classes
- `app/Http/Requests/AccessRequestApprovalRequest.php` - Approval request validation
- `app/Http/Requests/AccessRequestRejectionRequest.php` - Rejection request validation
- `app/Http/Requests/AccessRequestSubmissionRequest.php` - Submission request validation

### Test Files
- `tests/Feature/AccessRequestControllerDuplicatePreventionTest.php`
- `tests/Feature/AccessRequestCoreIntegrationTest.php`
- `tests/Feature/AccessRequestControllerEnhancedTest.php`
- `tests/Feature/SimpleAccessRequestTest.php`
- `tests/Feature/AccessRequestUserJourneyIntegrationTest.php`
- `tests/Feature/AccessRequestRateLimitTest.php`
- `tests/Feature/AccessRequestWorkflowIntegrationTest.php`
- `tests/Feature/AccessRequestWorkflowTest.php`
- `tests/Feature/AccessRequestEmailTemplateValidationTest.php`
- `tests/Feature/AccessRequestEdgeCasesIntegrationTest.php`
- `tests/Unit/Services/AccessRequestErrorHandlerTest.php`
- `tests/Unit/Services/AccessRequestRateLimitServiceTest.php`
- `tests/Unit/Services/AccessRequestAuditServiceTest.php`
- `tests/Unit/Services/AccessRequestEmailServiceTest.php`
- `tests/Unit/Http/Requests/AccessRequestSubmissionRequestTest.php`

### Factories
- `database/factories/AccessRequestFactory.php`
- `database/factories/AccessRequestAuditLogFactory.php`

### Console Commands
- `app/Console/Commands/CleanupRateLimitRecords.php` - Access request rate limit cleanup

### Frontend Components
- `resources/js/Pages/Auth/AccessRequest.tsx` - Main access request form
- `resources/js/Pages/Admin/AccessRequests/Index.vue` - Admin access request listing
- `resources/js/Pages/Admin/AccessRequests/Components/ApprovalModal.vue` - Approval modal
- `resources/js/Pages/Admin/AccessRequests/Components/RejectionModal.vue` - Rejection modal
- `resources/js/Pages/Admin/Security/Access/Show.tsx` - Access request details view

### Documentation Files
- `docs/access-request-fix-summary.md`
- `docs/access-request-admin-flow.md`
- `ACCESS_REQUEST_SECURITY_GAPS_REPORT.md`
- `ACCESS_REQUEST_FIXES_TODO.md`
- `ACCESS_REQUEST_FIXES_COMPLETED.md`
- `ACCESS_REQUEST_ROBUST_SOLUTION.md`

## Files to Modify (Partial Removal)

### Models
- `app/Models/User.php`
  - Remove `created_from_access_request_id` from fillable array
  - Remove `accessRequestsReviewed()` relationship method
  - Remove `createdFromAccessRequest()` relationship method
  - Remove `getAccessRequestOrigin()` method

### Services (Partial Cleanup)
- `app/Services/EmailRetryService.php` - Remove AccessRequest references
- `app/Services/EmailFailureMonitoringService.php` - Remove AccessRequest references
- `app/Services/WorkflowMonitoringService.php` - Remove AccessRequest references
- `app/Services/UserProvisioningService.php` - Remove AccessRequest references
- `app/Services/DuplicateRequestService.php` - Remove AccessRequest references

### Middleware
- `app/Http/Middleware/AdminAccessControlMiddleware.php`
  - Remove `isAccessRequestManagement()` method
  - Remove `canManageAccessRequests()` method
  - Remove access request related logic from `handle()` method

### Routes
- `routes/web.php`
  - Remove all `/access-request` routes
  - Remove admin access request management routes
  - Remove manual provisioning routes

### Configuration
- `.env.example`
  - Remove `ADMIN_ACCESS_REQUEST_EMAILS` configuration

### Test Files (Partial Cleanup)
- `tests/Feature/ExportSystemTest.php` - Remove AccessRequest import and usage
- `tests/Unit/Services/UserProvisioningServiceTest.php` - Remove AccessRequest references
- `tests/Unit/Services/WorkflowMonitoringServiceTest.php` - Remove AccessRequest references
- `tests/Unit/Services/EmailFailureMonitoringServiceTest.php` - Remove AccessRequest references
- `tests/Unit/Services/DuplicateRequestServiceTest.php` - Remove AccessRequest references
- `tests/Unit/Services/ManualUserProvisioningServiceTest.php` - Remove AccessRequest references

### Generated Files (Auto-regenerated)
- `resources/js/ziggy.js` - Contains route definitions (will be regenerated)

## Dependency Removal Order

To prevent broken dependencies, files should be removed in the following order:

### Phase 1: Remove Test Files
1. Remove all test files that import AccessRequest classes
2. Remove test factories
3. Update remaining test files to remove AccessRequest references

### Phase 2: Remove Frontend Components
1. Remove frontend route references and data fetching logic
2. Remove Vue.js and React components
3. Clean up frontend imports and references

### Phase 3: Remove Routes and Middleware
1. Remove routes from `routes/web.php`
2. Remove middleware registration from `bootstrap/app.php`
3. Remove AccessRequest-specific middleware files
4. Update AdminAccessControlMiddleware to remove AccessRequest logic

### Phase 4: Remove Controllers and Requests
1. Remove AccessRequest controllers
2. Remove AccessRequest request validation classes

### Phase 5: Remove Services
1. Remove AccessRequest-specific services
2. Update partial services to remove AccessRequest references
3. Remove service provider bindings

### Phase 6: Remove Models and Update Relationships
1. Update User model to remove AccessRequest relationships
2. Remove AccessRequest model files

### Phase 7: Remove Console Commands and Documentation
1. Remove console commands
2. Remove documentation files
3. Clean up configuration files

### Phase 8: Final Cleanup
1. Remove any remaining imports or references
2. Run syntax validation
3. Test that removed functionality is inaccessible

## Critical Dependencies Identified

### High Priority (Must be removed first)
- Test files importing AccessRequest classes
- Frontend components with data fetching logic
- Route definitions in web.php

### Medium Priority (Remove after high priority)
- Controller files
- Service files with AccessRequest dependencies
- Middleware files

### Low Priority (Remove last)
- Model files
- Documentation files
- Configuration cleanup

## Verification Checklist

After removal, verify:
- [ ] No PHP syntax errors in remaining files
- [ ] No broken imports or use statements
- [ ] Service container can resolve all dependencies
- [ ] Frontend components render without errors
- [ ] Removed routes return 404 errors
- [ ] Test suite passes (excluding removed tests)
- [ ] No AccessRequest references remain in codebase

## Notes

- Database tables and migrations are preserved as per requirements
- Frontend layout structures are maintained while removing functionality
- All AccessRequest-related permissions and roles need to be cleaned up
- Generated files like ziggy.js will be automatically updated after route removal