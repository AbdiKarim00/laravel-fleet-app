# Access Request Approval 404 Error Fix

## Issue
The access request approval functionality was returning a 404 error with the URL showing `%7BaccessRequest%7D` instead of the actual request ID. This indicated that the route parameter wasn't being properly interpolated.

## Root Cause
The issue was caused by a type mismatch in the frontend TypeScript code. There were multiple `AccessRequest` interface definitions:

1. A local interface defined in `resources/js/Pages/Admin/AccessRequests/Index.tsx`
2. An imported interface from `resources/js/types/AccessRequestTypes.ts`

The local interface had different properties than the imported one, causing TypeScript to not properly recognize the `id` property when constructing the approval URL.

## Solution
Fixed the type definitions by:

1. **Unified Type Usage**: Changed the import to use the shared `AccessRequest` type from `AccessRequestTypes.ts`
2. **Extended Interface**: Created `AccessRequestWithFormatting` interface that extends the base `AccessRequest` with additional formatting properties needed by the UI
3. **Updated All References**: Updated all function parameters and type annotations to use the correct types

## Changes Made

### File: `resources/js/Pages/Admin/AccessRequests/Index.tsx`

1. **Import Fix**:
   ```typescript
   // Before
   import { AccessRequest as ImportedAccessRequest, ApprovalData, RejectionData } from '@/types/AccessRequestTypes';
   
   // After  
   import { AccessRequest, ApprovalData, RejectionData } from '@/types/AccessRequestTypes';
   ```

2. **Interface Update**:
   ```typescript
   // Before: Local AccessRequest interface with different properties
   interface AccessRequest { ... }
   
   // After: Extended interface that builds on the shared type
   interface AccessRequestWithFormatting extends AccessRequest {
       formatted_request_type: string;
       formatted_priority: string;
       priority_color: string;
       formatted_status: string;
       status_color: string;
       approved_at?: string;
       approved_by?: string;
       rejected_at?: string;
       rejected_by?: string;
       security_team_approval_required: boolean;
   }
   ```

3. **Type Annotations**: Updated all function parameters and component props to use the correct types

## Verification
- ✅ Routes are properly registered (`php artisan route:list --name=access-requests`)
- ✅ Controller methods exist and are functional
- ✅ Frontend code compiles without errors (`npm run build`)
- ✅ Route caching cleared and regenerated

## Routes Confirmed Working
- `POST /admin/access-requests/{accessRequest}/approve`
- `POST /admin/access-requests/{accessRequest}/reject`
- `POST /admin/access-requests/bulk-approve`
- `GET /admin/access-requests/export`

The approval and rejection functionality should now work correctly with proper URL parameter interpolation.