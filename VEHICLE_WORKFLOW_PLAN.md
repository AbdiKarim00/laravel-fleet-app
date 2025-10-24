# Vehicle Workflow Action Plan

## Current Issues Identified
1. **Edit Vehicle Page** (`/transport/vehicles/{id}/edit`)
   - Uses old DashboardLayout without transport navigation
   - Missing proper breadcrumbs and back navigation
   - Should integrate with transport dashboard context

2. **Show Vehicle Page** (`/transport/vehicles/{id}`)
   - Exists but may not be using proper transport navigation
   - Needs to be updated for transport context

3. **Create Vehicle Page** (`/transport/vehicles/create`)
   - Needs to be created/updated for transport context
   - Should follow same pattern as Edit page

4. **Navigation Issues**
   - Redundant "Add Vehicle" navigation item when button exists
   - Need to remove from navigation config

5. **Action Button Functionality**
   - View button should navigate to show page
   - Edit button should navigate to edit page  
   - Delete button should show confirmation and handle deletion

## Implementation Plan

### Phase 1: Update Navigation Config
- [x] Remove redundant "Add Vehicle" from transport navigation
- [x] Keep only essential navigation items

### Phase 2: Fix Edit Vehicle Page
- [x] Update to use transport DashboardLayout with proper navigation
- [x] Add proper breadcrumbs: Transport > Fleet Management > Vehicle Name > Edit
- [x] Add back navigation to vehicles list
- [x] Update form to use proper SAP components
- [x] Fix asset condition options to match backend values

### Phase 3: Fix Show Vehicle Page  
- [x] Update to use transport DashboardLayout with proper navigation
- [x] Add proper breadcrumbs: Transport > Fleet Management > Vehicle Name
- [x] Add back navigation and edit button
- [x] Ensure all data displays correctly

### Phase 4: Create/Update Create Vehicle Page
- [x] Create new Create page following same pattern as Edit
- [x] Use transport DashboardLayout with proper navigation
- [x] Add proper breadcrumbs: Transport > Fleet Management > Add Vehicle
- [x] Add back navigation to vehicles list

### Phase 5: Fix Action Buttons in Index Page
- [x] Ensure View button navigates to `/transport/vehicles/{id}`
- [x] Ensure Edit button navigates to `/transport/vehicles/{id}/edit`
- [x] Implement proper delete confirmation modal
- [x] Handle delete action with proper error handling

### Phase 6: Update Routes (if needed)
- [x] Ensure all routes are properly configured for transport context
- [x] Verify route names match the navigation patterns

## Success Criteria
- [x] All vehicle pages use consistent transport navigation
- [x] Proper breadcrumbs on all pages
- [x] Back navigation works correctly
- [x] Action buttons are fully functional
- [x] Delete confirmation works properly
- [x] No redundant navigation items
- [x] Consistent SAP design system usage