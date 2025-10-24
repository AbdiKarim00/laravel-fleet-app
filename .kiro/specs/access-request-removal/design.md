# Design Document

## Overview

This design outlines the systematic removal of all access request management functionality from the backend Laravel application while preserving database integrity and frontend layout structures. The removal will be comprehensive, targeting models, controllers, services, middleware, routes, tests, and frontend logic while maintaining the visual structure of components.

## Architecture

The access request system currently spans multiple layers of the application:

1. **Data Layer**: Models (AccessRequest, AccessRequestAuditLog) and their relationships
2. **Service Layer**: Business logic services for request processing, email handling, and workflow management
3. **Controller Layer**: HTTP controllers for both user-facing and admin functionality
4. **Middleware Layer**: Access control and rate limiting middleware
5. **Route Layer**: Web routes for access request endpoints
6. **Frontend Layer**: Vue.js and React components for user interfaces
7. **Test Layer**: Comprehensive test suite covering all functionality

## Components and Interfaces

### Backend Components to Remove

#### Models
- `app/Models/AccessRequest.php` - Core access request model
- `app/Models/AccessRequestAuditLog.php` - Audit logging for access requests

#### Controllers
- `app/Http/Controllers/AccessRequestController.php` - User-facing access request controller
- `app/Http/Controllers/Admin/AccessRequestController.php` - Admin access request management
- `app/Http/Controllers/Admin/ManualProvisioningController.php` - Manual user provisioning from requests

#### Services
- `app/Services/AccessRequestService.php` - Core business logic for approval/rejection workflow
- `app/Services/AccessRequestEmailService.php` - Email notifications for access requests
- `app/Services/AccessRequestAuditService.php` - Audit logging service
- `app/Services/AccessRequestRateLimitService.php` - Rate limiting for submissions
- `app/Services/AccessRequestErrorHandler.php` - Error handling service
- `app/Services/EmailRetryService.php` - Email retry functionality (partial removal)
- `app/Services/EmailFailureMonitoringService.php` - Email failure monitoring (partial removal)
- `app/Services/WorkflowMonitoringService.php` - Workflow monitoring (partial removal)
- `app/Services/ManualUserProvisioningService.php` - Manual user provisioning

#### Middleware
- `app/Http/Middleware/AccessRequestMiddleware.php` - Access request specific middleware
- Partial removal from `app/Http/Middleware/AdminAccessControlMiddleware.php` - Remove access request management logic

#### Routes
- All access request related routes in `routes/web.php`
- Admin access request management routes
- Manual provisioning routes

### Frontend Components to Modify

#### Vue.js Components
- `resources/js/Pages/Admin/AccessRequests/Index.vue` - Remove data fetching and form logic, preserve layout
- `resources/js/Pages/Admin/AccessRequests/Components/ApprovalModal.vue` - Remove functionality, preserve structure
- `resources/js/Pages/Admin/AccessRequests/Components/RejectionModal.vue` - Remove functionality, preserve structure

#### React Components
- `resources/js/Pages/Admin/Security/Access/Index.tsx` - Remove access request logic, preserve layout
- Any other React components handling access requests

### Test Files to Remove

#### Feature Tests
- `tests/Feature/AccessRequestControllerDuplicatePreventionTest.php`
- `tests/Feature/AccessRequestCoreIntegrationTest.php`
- `tests/Feature/AccessRequestControllerEnhancedTest.php`
- `tests/Feature/SimpleAccessRequestTest.php`
- `tests/Feature/AccessRequestUserJourneyIntegrationTest.php`
- `tests/Feature/AccessRequestRateLimitTest.php`
- `tests/Feature/AccessRequestWorkflowIntegrationTest.php`
- `tests/Feature/AccessRequestWorkflowTest.php`

#### Factories
- `database/factories/AccessRequestFactory.php`
- `database/factories/AccessRequestAuditLogFactory.php`

## Data Models

### Models to Remove Completely
- **AccessRequest**: Main model handling access request data and workflow
- **AccessRequestAuditLog**: Audit trail for access request actions

### Models to Modify
- **User**: Remove access request related fields and relationships:
  - `created_from_access_request_id` field reference
  - `accessRequest()` relationship method
  - Any access request related scopes or methods

### Database Considerations
- **No database changes**: Tables and migrations will be preserved as per requirements
- **Foreign key references**: Remove code references but leave database constraints intact

## Error Handling

### Cleanup Strategy
1. **Dependency Analysis**: Identify all files that import or reference access request classes
2. **Gradual Removal**: Remove files in dependency order to avoid broken imports
3. **Reference Updates**: Update remaining files to remove broken references
4. **Route Cleanup**: Remove routes and update any route references
5. **Configuration Cleanup**: Remove access request related configuration

### Error Prevention
- Remove imports before removing files
- Update middleware registration before removing middleware files
- Clean up service provider bindings
- Remove route references from other controllers

## Testing Strategy

### Removal Verification
1. **Syntax Check**: Ensure no syntax errors after removal
2. **Import Validation**: Verify no broken imports remain
3. **Route Testing**: Confirm removed routes return 404
4. **Frontend Testing**: Verify frontend components render without errors
5. **Service Container**: Check no unresolvable dependencies

### Test Suite Updates
- Remove all access request related tests
- Update any integration tests that reference access request functionality
- Verify remaining test suite passes after cleanup

### Manual Testing
- Verify admin panels load without access request sections
- Confirm no broken links or references in the UI
- Test that removed routes properly return 404 errors

## Implementation Phases

### Phase 1: Preparation and Analysis
- Audit all access request references across the codebase
- Identify dependencies and removal order
- Create backup of current state

### Phase 2: Backend Service and Model Removal
- Remove service classes and their bindings
- Remove model files and relationships
- Update User model to remove access request references

### Phase 3: Controller and Route Removal
- Remove controller files
- Clean up route definitions
- Update middleware to remove access request logic

### Phase 4: Frontend Logic Removal
- Remove data fetching logic from components
- Remove form submission handlers
- Replace with placeholder content or disabled states
- Preserve component structure and styling

### Phase 5: Test and Configuration Cleanup
- Remove test files and factories
- Clean up configuration files
- Remove environment variables and documentation

### Phase 6: Verification and Cleanup
- Run syntax checks and test suite
- Verify no broken references remain
- Test frontend components render properly
- Confirm removed functionality is inaccessible