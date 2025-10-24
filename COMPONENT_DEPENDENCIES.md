# Component Dependencies and Relationships

This document outlines the dependencies and relationships between components in the fleet management application.

## Component Hierarchy

### SAP Components
The SAP components form the core UI library of the application. These components are custom-built and follow a consistent design language.

#### Form Components
- SAPForm → SAPFormField → SAPInput/SAPSelect/SAPTextarea/SAPCheckbox/SAPDatePicker
- SAPFormField → SAPLabel (internal)
- SAPAsyncSelect → External dependencies (react-query for data fetching)
- SAPFileUpload → External dependencies (browser File API)

#### Data Display Components
- SAPCard → SAPCardComponents
- SAPTable → SAPTableComponents
- SAPTabs → SAPTabsNew (replacement)
- SAPMetricTile → None (standalone)
- SAPWorkflowStatus → SAPBadge (internal)

#### Modal/Dialog Components
- SAPModal → Radix UI Dialog primitives
- SAPPartsModal → SAPModal (extends)
- ReportGenerationModal → SAPModal (extends)
- DriverQuickActionModal → SAPModal (extends)
- WorkOrderCompletionModal → SAPModal (extends)

#### Dashboard Widgets
- EmergencyResponseWidget → SAPCard, SAPButton
- FuelCardManagementWidget → SAPCard, SAPButton
- NotificationsWidget → SAPCard
- RouteOptimizationWidget → SAPCard
- TelematicsDashboardWidget → SAPCard
- TrainingManagementWidget → SAPCard

### UI Components (shadcn-inspired)
These components are based on Radix UI primitives with custom styling:

- Button → Radix UI Button
- Card → Radix UI Card
- Dialog → Radix UI Dialog
- DropdownMenu → Radix UI DropdownMenu
- Input → Radix UI Input
- etc.

### Component Relationships Diagram

```mermaid
graph TD
    A[SAP Components] --> B[Form Components]
    A --> C[Data Display Components]
    A --> D[Modal/Dialog Components]
    A --> E[Dashboard Widgets]
    
    B --> B1[SAPForm]
    B --> B2[SAPInput]
    B --> B3[SAPSelect]
    B --> B4[SAPTextarea]
    B --> B5[SAPCheckbox]
    B --> B6[SAPDatePicker]
    
    C --> C1[SAPCard]
    C --> C2[SAPTable]
    C --> C3[SAPTabs]
    C --> C4[SAPMetricTile]
    
    D --> D1[SAPModal]
    D --> D2[SAPPartsModal]
    D --> D3[ReportGenerationModal]
    
    E --> E1[EmergencyResponseWidget]
    E --> E2[FuelCardManagementWidget]
    E --> E3[NotificationsWidget]
    
    F[UI Components] --> G[Radix UI Primitives]
    
    H[External Dependencies] --> I[React]
    H --> J[TypeScript]
    H --> K[Tailwind CSS]
    H --> L[Radix UI]
    H --> M[Zod]
    H --> N[React Hook Form]
```

## External Dependencies Mapping

### Core Framework Dependencies
- **React/React DOM**: All components
- **TypeScript**: All components
- **Inertia.js**: Page components and routing

### UI Dependencies
- **Radix UI**: UI components (dialog, dropdown, select, etc.)
- **Tailwind CSS**: All components
- **Lucide React**: Icons throughout components
- **clsx/tailwind-merge**: Conditional styling in all components

### Form Dependencies
- **React Hook Form**: Form components (SAPForm, SAPInput, etc.)
- **Zod**: Form validation (SAPForm, SAPInput, etc.)
- **@hookform/resolvers**: Zod resolver integration

### Data Management Dependencies
- **@tanstack/react-query**: SAPAsyncSelect for data fetching
- **@tanstack/react-table**: SAPTable for data display
- **date-fns**: SAPDatePicker, SAPDateRangePicker

### Specialized Dependencies
- **recharts**: Charting components (not in SAP but used in dashboard)
- **cmdk**: Command components (currently unused)
- **sonner**: Toast notifications
- **next-themes**: Theme management
- **laravel-echo/pusher-js**: Real-time features

## Component Import Relationships

### SAP Components Importing Other SAP Components
1. SAPBulkActionToolbar → SAPButton
2. SAPFilterCard → SAPFilters
3. SAPForm → SAPFormField
4. SAPFormField → SAPInput, SAPSelect, SAPTextarea, SAPCheckbox, SAPDatePicker
5. SAPModal → SAPButton
6. SAPPartsModal → SAPModal, SAPTable
7. ReportGenerationModal → SAPModal, SAPForm
8. DriverQuickActionModal → SAPModal, SAPForm
9. WorkOrderCompletionModal → SAPModal, SAPForm

### SAP Components Importing UI Components
1. SAPAlert → Alert (from ui/alert)
2. SAPBadge → Badge (from ui/badge)
3. SAPButton → Button (from ui/button)
4. Various components import Card, Dialog, Input, etc. from ui components

### SAP Components Importing External Libraries
1. SAPAsyncSelect → @tanstack/react-query
2. SAPDatePicker, SAPDateRangePicker → date-fns
3. SAPFileUpload → browser File API
4. SAPQualityRating → lucide-react icons
5. SAPResourceSearch → @tanstack/react-query
6. SAPTable → @tanstack/react-table
7. Various components → clsx, tailwind-merge for styling

## Dependency Flow Analysis

### Critical Paths
1. **Form Handling**: SAPForm → SAPFormField → Input/Select components → React Hook Form → Zod
2. **Data Display**: SAPTable → @tanstack/react-table → React
3. **Modals**: SAPModal → Radix UI Dialog → React DOM
4. **Styling**: All components → Tailwind CSS → clsx/tailwind-merge

### Circular Dependencies
No circular dependencies detected in the component structure.

### Optional Dependencies
1. **recharts**: Only used in specific dashboard pages
2. **sonner**: Used for notifications but not critical for core functionality
3. **next-themes**: Used for theme management but has fallbacks
4. **laravel-echo/pusher-js**: Used for real-time features but has fallbacks

## Component Groupings

### By Functionality
1. **Forms**: SAPForm, SAPInput, SAPSelect, SAPTextarea, SAPCheckbox, SAPDatePicker, SAPDateRangePicker, SAPAsyncSelect, SAPFileUpload
2. **Data Display**: SAPTable, SAPCard, SAPMetricTile, SAPBadge, SAPWorkflowStatus, SAPDetailItem, SAPSection
3. **Navigation**: SAPTabs, SAPTabsNew, SAPBulkActionToolbar, SAPPagination, SAPResourceSearch
4. **Feedback**: SAPAlert, SAPLoading, SAPProgress, SAPQualityRating
5. **Modals**: SAPModal, SAPPartsModal, ReportGenerationModal, DriverQuickActionModal, WorkOrderCompletionModal
6. **Layout**: SAPPageHeader, SAPFilterCard, SAPFilters, SAPClearFiltersButton
7. **Dashboard**: EmergencyResponseWidget, FuelCardManagementWidget, NotificationsWidget, RouteOptimizationWidget, TelematicsDashboardWidget, TrainingManagementWidget

### By Complexity
1. **Simple**: SAPBadge, SAPButton, SAPInput, SAPTextarea, SAPLoading
2. **Medium**: SAPCard, SAPAlert, SAPProgress, SAPDetailItem, SAPSection, SAPPageHeader
3. **Complex**: SAPForm, SAPTable, SAPModal, SAPAsyncSelect, SAPDateRangePicker, SAPBulkActionToolbar

## Recommendations

1. **Dependency Management**: 
   - Consider lazy loading for heavy dependencies like recharts
   - Remove unused cmdk dependency
   - Move @eslint/js to devDependencies

2. **Component Organization**:
   - Create clearer separation between SAP components and UI components
   - Consider consolidating similar components (SAPTabs vs SAPTabsNew)
   - Establish clear import hierarchies to avoid circular dependencies

3. **Documentation**:
   - Document component relationships in a visual diagram
   - Create import maps for easier dependency tracking
   - Establish guidelines for when to create new components vs. extend existing ones

4. **Performance**:
   - Audit large components for code splitting opportunities
   - Consider memoization for frequently rendered components
   - Evaluate bundle impact of external dependencies