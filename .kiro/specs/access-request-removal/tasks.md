# Implementation Plan

- [x] 1. Audit and identify all access request dependencies
  - Scan codebase for all AccessRequest imports and references
  - Create comprehensive list of files that need modification or removal
  - Identify the correct removal order to prevent broken dependencies
  - _Requirements: 3.1, 3.2, 3.3, 6.1, 6.2_

- [x] 2. Remove access request service classes and bindings
- [x] 2.1 Remove AccessRequestService and related services
  - Delete `app/Services/AccessRequestService.php`
  - Delete `app/Services/AccessRequestEmailService.php`
  - Delete `app/Services/AccessRequestAuditService.php`
  - Delete `app/Services/AccessRequestRateLimitService.php`
  - Delete `app/Services/AccessRequestErrorHandler.php`
  - Delete `app/Services/ManualUserProvisioningService.php`
  - _Requirements: 3.4_

- [x] 2.2 Clean up partial service dependencies
  - Remove AccessRequest references from `app/Services/EmailRetryService.php`
  - Remove AccessRequest references from `app/Services/EmailFailureMonitoringService.php`
  - Remove AccessRequest references from `app/Services/WorkflowMonitoringService.php`
  - _Requirements: 3.4, 6.2_

- [x] 2.3 Update service provider bindings
  - Remove AccessRequest service bindings from `app/Providers/RepositoryServiceProvider.php`
  - Remove any AccessRequest service bindings from other providers
  - _Requirements: 3.4, 6.2_

- [x] 3. Remove access request models and update relationships
- [x] 3.1 Remove AccessRequest model files
  - Delete `app/Models/AccessRequest.php`
  - Delete `app/Models/AccessRequestAuditLog.php`
  - _Requirements: 3.1, 3.2_

- [x] 3.2 Update User model to remove access request relationships
  - Remove `created_from_access_request_id` field references from User model
  - Remove `accessRequest()` relationship method from User model
  - Remove any access request related scopes or methods from User model
  - _Requirements: 6.4_

- [x] 4. Remove access request controllers
- [x] 4.1 Remove main access request controllers
  - Delete `app/Http/Controllers/AccessRequestController.php`
  - Delete `app/Http/Controllers/Admin/AccessRequestController.php`
  - Delete `app/Http/Controllers/Admin/ManualProvisioningController.php`
  - _Requirements: 3.3_

- [x] 4.2 Clean up controller references in other files
  - Remove AccessRequest controller imports from other controllers
  - Remove any method calls to AccessRequest controllers
  - _Requirements: 6.1, 6.2_

- [x] 5. Remove access request middleware and update existing middleware
- [x] 5.1 Remove AccessRequest specific middleware
  - Delete `app/Http/Middleware/AccessRequestMiddleware.php`
  - _Requirements: 3.5_

- [x] 5.2 Update AdminAccessControlMiddleware
  - Remove `isAccessRequestManagement()` method
  - Remove `canManageAccessRequests()` method
  - Remove access request related logic from `handle()` method
  - _Requirements: 3.5, 6.2_

- [x] 5.3 Update middleware registration
  - Remove AccessRequestMiddleware from `bootstrap/app.php` or kernel
  - Remove access request middleware aliases
  - _Requirements: 3.5_

- [-] 6. Clean up access request routes
- [x] 6.1 Remove access request routes from web.php
  - Remove `/access-request` routes
  - Remove admin access request management routes
  - Remove manual provisioning routes
  - _Requirements: 3.6_

- [-] 6.2 Update route references in other files
  - Remove access request route references from controllers
  - Remove access request route names from frontend components
  - _Requirements: 6.3_

- [x] 7. Remove access request test files and factories
- [x] 7.1 Remove feature test files
  - Delete `tests/Feature/AccessRequestControllerDuplicatePreventionTest.php`
  - Delete `tests/Feature/AccessRequestCoreIntegrationTest.php`
  - Delete `tests/Feature/AccessRequestControllerEnhancedTest.php`
  - Delete `tests/Feature/SimpleAccessRequestTest.php`
  - Delete `tests/Feature/AccessRequestUserJourneyIntegrationTest.php`
  - Delete `tests/Feature/AccessRequestRateLimitTest.php`
  - Delete `tests/Feature/AccessRequestWorkflowIntegrationTest.php`
  - Delete `tests/Feature/AccessRequestWorkflowTest.php`
  - _Requirements: 4.1, 4.2, 4.3, 4.4_

- [x] 7.2 Remove test factories
  - Delete `database/factories/AccessRequestFactory.php` if it exists
  - Delete `database/factories/AccessRequestAuditLogFactory.php` if it exists
  - _Requirements: 4.5_

- [x] 7.3 Clean up test references in other test files
  - Remove AccessRequest imports from other test files
  - Remove AccessRequest factory usage from other tests
  - Update integration tests that reference access request functionality
  - _Requirements: 4.1, 4.2, 4.3, 4.4_

- [x] 8. Update frontend components to remove access request logic
- [x] 8.1 Clean up Vue.js components
  - Remove data fetching logic from `resources/js/Pages/Admin/AccessRequests/Index.vue`
  - Remove form submission logic while preserving layout structure
  - Replace access request functionality with placeholder content
  - _Requirements: 2.1, 2.2, 2.4, 2.5_

- [x] 8.2 Clean up Vue.js modal components
  - Remove functionality from `resources/js/Pages/Admin/AccessRequests/Components/ApprovalModal.vue`
  - Remove functionality from `resources/js/Pages/Admin/AccessRequests/Components/RejectionModal.vue`
  - Preserve modal structure and styling
  - _Requirements: 2.1, 2.2, 2.4, 2.5_

- [x] 8.3 Clean up React components
  - Remove access request logic from `resources/js/Pages/Admin/Security/Access/Index.tsx`
  - Remove data fetching and state management for access requests
  - Preserve component layout and visual structure
  - _Requirements: 2.1, 2.3, 2.4, 2.5_

- [x] 9. Remove access request configuration and documentation
- [x] 9.1 Clean up environment variables
  - Remove `ADMIN_ACCESS_REQUEST_EMAILS` from `.env.example`
  - Remove access request related configuration variables
  - _Requirements: 5.1_

- [x] 9.2 Remove documentation files
  - Delete `docs/access-request-fix-summary.md`
  - Delete `docs/access-request-admin-flow.md`
  - Delete `ACCESS_REQUEST_SECURITY_GAPS_REPORT.md`
  - Delete other access request related documentation files
  - _Requirements: 5.3, 5.4_

- [ ] 10. Update role permissions and clean up references
- [x] 10.1 Remove access request permissions from roles
  - Remove `manage_access_requests` permission from role definitions
  - Remove `approve_requests` permission from role definitions
  - Update role seeder to remove access request permissions
  - _Requirements: 6.5_

- [x] 10.2 Clean up remaining imports and references
  - Search for any remaining AccessRequest imports across the codebase
  - Remove or update any remaining method calls to removed functionality
  - Fix any broken namespace imports
  - _Requirements: 6.1, 6.2_

- [ ] 11. Verification and testing
- [ ] 11.1 Run syntax and import validation
  - Execute PHP syntax check across all modified files
  - Verify no broken imports remain in the codebase
  - Check that service container can resolve all dependencies
  - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 1.6_

- [ ] 11.2 Test frontend components
  - Verify Vue.js components render without errors
  - Verify React components render without errors
  - Confirm preserved layouts display correctly
  - Test that removed routes return 404 errors
  - _Requirements: 2.4, 2.5_

- [ ] 11.3 Run remaining test suite
  - Execute PHPUnit test suite to ensure no broken tests
  - Verify all remaining tests pass after cleanup
  - Check that no access request related tests remain
  - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5_