import { lazy } from 'react';

// Lazy-loaded SAP Components
export const LazyWorkOrderCompletionModal = lazy(() => 
  import('./WorkOrderCompletionModal')
);

export const LazySAPDateRangePicker = lazy(() => 
  import('./SAPDateRangePicker')
);

export const LazySAPResourceSearch = lazy(() => 
  import('./SAPResourceSearch')
);

export const LazyCompletionForm = lazy(() => 
  import('./CompletionForm')
);

export const LazySAPQualityRating = lazy(() => 
  import('./SAPQualityRating')
);

export const LazySAPFileUpload = lazy(() => 
  import('./SAPFileUpload')
);

export const LazySAPBulkActionToolbar = lazy(() => 
  import('./SAPBulkActionToolbar')
);

export const LazySAPWorkflowStatus = lazy(() => 
  import('./SAPWorkflowStatus')
);

export const LazySAPPartsModal = lazy(() => 
  import('./SAPPartsModal')
);

export const LazyReportGenerationModal = lazy(() => 
  import('./ReportGenerationModal')
);

export const LazyDocumentSearchFilter = lazy(() => 
  import('./DocumentSearchFilter')
);