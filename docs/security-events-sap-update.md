# Security Events SAP Design System Update

## Overview
Updated the Security Events page (`resources/js/Pages/Admin/Security/Events/Index.tsx`) to use the SAP design system for consistency with other admin pages.

## Changes Made

### ✅ **Component Migration**
- **Replaced UI Components**: Migrated from generic UI components to SAP design system components
  - `Card` → `SAPCard`
  - `Button` → `SAPButton`
  - `Badge` → `SAPBadge`
  - `Input` → Custom styled input with SAP variables
  - `Select` → Custom styled select with SAP variables
  - Added `SAPAlert` for error states

### ✅ **Design System Consistency**
- **Color Scheme**: Updated to use SAP CSS variables
  - `--auth-gray-800/900` for text (improved contrast)
  - `--sap-border-color` for borders
  - `--sap-background-color` for backgrounds
  - `--sap-hover-background` for hover states

- **Typography**: Applied SAP font variables
  - `--sap-font-body` for main text
  - `--sap-font-caption` for labels and metadata

- **Spacing**: Used SAP spacing variables
  - `--sap-space-xs/sm/md/lg/xl` for consistent spacing

### ✅ **Badge Variants Updated**
- **Severity Mapping**: Updated badge variants to match SAP design
  - `critical/high` → `error` (red)
  - `medium` → `warning` (yellow)
  - `low` → `info` (blue)
  - Default → `neutral` (gray)

### ✅ **Interactive Elements**
- **Hover Effects**: Added proper hover states using SAP variables
- **Button Icons**: Updated to use consistent 16px icons
- **Form Controls**: Styled with SAP design tokens

### ✅ **Layout Improvements**
- **Grid System**: Used CSS Grid with responsive design
- **Card Structure**: Consistent with other SAP pages
- **Empty States**: Improved styling for no-data scenarios

## Features Maintained
- ✅ Search functionality
- ✅ Filtering by event type, severity, and status
- ✅ Event list with badges and metadata
- ✅ Navigation to event details
- ✅ Refresh functionality
- ✅ Error handling and display
- ✅ Responsive design

## Technical Details
- **Build Status**: ✅ Successfully compiled
- **Component Consistency**: Matches Roles, Reports, and System Health pages
- **Accessibility**: Maintained proper contrast ratios and keyboard navigation
- **Performance**: No impact on bundle size or loading times

## Result
The Security Events page now provides a consistent user experience with the rest of the admin dashboard, following the established SAP design system patterns while maintaining all existing functionality.