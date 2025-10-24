# Phase 2: Driver Management Workflow Plan

## Current State Analysis
Based on the navigation config, I can see that Driver Management still has the redundant "Add Driver" navigation item that we need to remove, similar to what we did for vehicles.

## Issues to Fix

### 1. Navigation Config Issues
- ❌ "Add Driver" navigation item is redundant (should be button-only)
- ❌ Need to clean up navigation structure

### 2. Driver Pages Need Updates
- ❌ Driver Index page likely needs transport navigation
- ❌ Driver Edit page likely uses old DashboardLayout
- ❌ Driver Show page likely uses old components
- ❌ Driver Create page likely uses old components
- ❌ Action buttons may not work properly

## Implementation Plan

### Step 1: Update Navigation Config
- [ ] Remove "Add Driver" from transport navigation
- [ ] Keep only essential navigation items

### Step 2: Fix Driver Index Page
- [ ] Ensure it uses transport DashboardLayout
- [ ] Verify action buttons work correctly
- [ ] Add proper breadcrumbs

### Step 3: Fix Driver Edit Page
- [ ] Update to use transport DashboardLayout with proper navigation
- [ ] Add proper breadcrumbs: Transport > Driver Management > Driver Name > Edit
- [ ] Add back navigation to drivers list
- [ ] Update to use SAP components
- [ ] Fix form submission handling

### Step 4: Fix Driver Show Page
- [ ] Update to use transport DashboardLayout with proper navigation
- [ ] Add proper breadcrumbs: Transport > Driver Management > Driver Name
- [ ] Convert to SAP components
- [ ] Add back navigation and edit button

### Step 5: Fix Driver Create Page
- [ ] Update to use transport DashboardLayout with proper navigation
- [ ] Add proper breadcrumbs: Transport > Driver Management > Add Driver
- [ ] Update to use SAP components
- [ ] Add back navigation to drivers list

### Step 6: Verify Action Buttons
- [ ] Ensure View button navigates to `/transport/drivers/{id}`
- [ ] Ensure Edit button navigates to `/transport/drivers/{id}/edit`
- [ ] Implement proper delete confirmation

## Expected Navigation Flow
```
Driver Management → View Driver → Edit Driver
                 ↘ Add Driver (via button)
```

## Success Criteria
- [ ] All driver pages use consistent transport navigation
- [ ] Proper breadcrumbs on all pages
- [ ] Back navigation works correctly
- [ ] Action buttons are fully functional
- [ ] Delete confirmation works properly
- [ ] No redundant navigation items
- [ ] Consistent SAP design system usage