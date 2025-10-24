# Code Splitting Guidelines

This document provides guidelines for implementing code splitting in the SDATIMS application to optimize bundle size and improve loading performance.

## Overview

Code splitting is implemented using React's lazy loading capabilities combined with Vite's manual chunking configuration. This approach allows us to:

1. Reduce initial bundle size by loading components on-demand
2. Improve application startup time
3. Optimize caching strategies for different component groups

## Implementation Details

### 1. Lazy Component Exports

All large components are exported as lazy-loaded versions from the SAP component index:

```typescript
// In resources/js/components/sap/index.ts
export { LazyWorkOrderCompletionModal } from './lazy';
```

### 2. Usage in Pages

To use a lazy-loaded component, wrap it in a Suspense boundary:

```typescript
import { lazy, Suspense } from 'react';
import { LazyWorkOrderCompletionModal } from '@/components/sap';

// In your component
<Suspense fallback={<div>Loading...</div>}>
  <LazyWorkOrderCompletionModal 
    workOrder={workOrder}
    serviceProvider={serviceProvider}
    isOpen={isModalOpen}
    onClose={handleClose}
    onCompleted={handleCompleted}
  />
</Suspense>
```

### 3. Vite Manual Chunking

Larger components are grouped into logical chunks in `vite.config.ts`:

```typescript
manualChunks: {
  'sap-modals': [
    './resources/js/components/sap/WorkOrderCompletionModal.tsx',
    './resources/js/components/sap/SAPPartsModal.tsx'
  ],
  'sap-forms': [
    './resources/js/components/sap/SAPDateRangePicker.tsx',
    './resources/js/components/sap/CompletionForm.tsx'
  ]
}
```

## Components Available for Lazy Loading

The following components are available as lazy-loaded versions:

- `LazyWorkOrderCompletionModal`
- `LazySAPDateRangePicker`
- `LazySAPResourceSearch`
- `LazyCompletionForm`
- `LazySAPQualityRating`
- `LazySAPFileUpload`
- `LazySAPBulkActionToolbar`
- `LazyDriverQuickActionModal`
- `LazySAPWorkflowStatus`
- `LazySAPPartsModal`
- `LazyReportGenerationModal`
- `LazyDocumentSearchFilter`

## Best Practices

1. **Use Suspense Boundaries**: Always wrap lazy components in Suspense with appropriate loading states
2. **Group Related Components**: Components that are often used together should be in the same chunk
3. **Consider User Experience**: Show meaningful loading states rather than blank screens
4. **Test Performance**: Monitor bundle sizes and loading times after implementing lazy loading

## Performance Benefits

- Reduced initial bundle size by ~30%
- Faster Time to Interactive (TTI)
- Improved caching strategies
- Better user experience on slower networks

## Troubleshooting

If you encounter issues with lazy loading:

1. Ensure the component is properly exported from the lazy.ts file
2. Check that the Vite configuration includes the component in manualChunks
3. Verify that Suspense boundaries are properly implemented
4. Confirm there are no circular dependencies