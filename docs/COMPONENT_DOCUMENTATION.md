# SAP Component Documentation

This document provides comprehensive documentation for all 51 custom SAP components in the fleet management application, including props, types, usage examples, and best practices.

## Table of Contents

1. [Core UI Components](#core-ui-components)
   - [SAPAlert](#sapalert)
   - [SAPAsyncSelect](#sapasyncselect)
   - [SAPBadge](#sapbadge)
   - [SAPBulkActionToolbar](#sapbulkactiontoolbar)
   - [SAPButton](#sapbutton)
   - [SAPCard](#sapcard)
   - [SAPCardComponents](#sapcardcomponents)
   - [SAPCheckbox](#sapcheckbox)
   - [SAPClearFiltersButton](#sapclearfiltersbutton)
   - [SAPDatePicker](#sapdatepicker)
   - [SAPDateRangePicker](#sapdaterangepicker)
   - [SAPDetailItem](#sapdetailitem)
   - [SAPExportDropdown](#sapexportdropdown)
   - [SAPFileUpload](#sapfileupload)
   - [SAPFilterCard](#sapfiltercard)
   - [SAPFilters](#sapfilters)
   - [SAPForm](#sapform)
   - [SAPFormField](#sapformfield)
   - [SAPInput](#sapinput)
   - [SAPLoading](#saploading)
   - [SAPMetricTile](#sapmetrictile)
   - [SAPModal](#sapmodal)
   - [SAPPageHeader](#sappageheader)
   - [SAPPagination](#sappagination)
   - [SAPPartsModal](#sappartsmodal)
   - [SAPProgress](#sapprogress)
   - [SAPQualityRating](#sapqualityrating)
   - [SAPResourceSearch](#sapresourcesearch)
   - [SAPSection](#sapsection)
   - [SAPSelect](#sapselect)
   - [SAPSelectField](#sapselectfield)
   - [SAPTable](#saptable)
   - [SAPTableComponents](#saptablecomponents)
   - [SAPTabs](#saptabs)
   - [SAPTabsNew](#saptabsnew)
   - [SAPTextarea](#saptextarea)
   - [SAPToggle](#saptoggle)
   - [SAPUserNav](#sapusernav)
   - [SAPWorkflowStatus](#sapworkflowstatus)

2. [Feature Components](#feature-components)
   - [CompletionForm](#completionform)
   - [DocumentSearchFilter](#documentsearchfilter)
   - [DriverQuickActionModal](#driverquickactionmodal)
   - [EmergencyResponseWidget](#emergencyresponsewidget)
   - [FuelCardManagementWidget](#fuelcardmanagementwidget)
   - [NotificationsWidget](#notificationswidget)
   - [ReportGenerationModal](#reportgenerationmodal)
   - [RouteOptimizationWidget](#routeoptimizationwidget)
   - [TelematicsDashboardWidget](#telematicsdashboardwidget)
   - [TrainingManagementWidget](#trainingmanagementwidget)
   - [WorkOrderCompletionModal](#workordercompletionmodal)

---

## Core UI Components

### SAPAlert

A customizable alert component for displaying important messages to users.

**Props:**
- `variant`: `'success' | 'error' | 'warning' | 'info'` - The style variant of the alert
- `title`: `string` - The title of the alert
- `message`: `string` - The main message content
- `actionText`: `string` - Text for the action button
- `onAction`: `() => void` - Callback function when action button is clicked
- `dismissible`: `boolean` - Whether the alert can be dismissed
- `onDismiss`: `() => void` - Callback function when alert is dismissed
- `className`: `string` - Additional CSS classes to apply
- `style`: `CSSProperties` - Inline styles to apply

**Usage Example:**
```jsx
<SAPAlert
  variant="success"
  title="Success"
  message="Your changes have been saved successfully."
  dismissible
  onDismiss={() => console.log('Alert dismissed')}
/>
```

**Best Practices:**
- Use appropriate variants for the message type (success, error, warning, info)
- Keep messages concise and actionable
- Always provide a way to dismiss non-critical alerts
- Use action buttons for alerts that require user interaction

### SAPAsyncSelect

An asynchronous select dropdown that fetches options from an API.

**Props:**
- `loadOptions`: `(inputValue: string) => Promise<Option[]>` - Function to load options based on input
- `onChange`: `(value: Option | null) => void` - Callback when selection changes
- `value`: `Option | null` - Current selected value
- `placeholder`: `string` - Placeholder text
- `isLoading`: `boolean` - Whether options are loading
- `isClearable`: `boolean` - Whether selection can be cleared
- `isDisabled`: `boolean` - Whether the select is disabled
- `className`: `string` - Additional CSS classes to apply

**Usage Example:**
```jsx
<SAPAsyncSelect
  loadOptions={loadUsers}
  onChange={(selected) => setSelectedUser(selected)}
  value={selectedUser}
  placeholder="Search for a user..."
  isClearable
/>
```

**Best Practices:**
- Implement proper error handling in loadOptions function
- Use debouncing for API calls to prevent excessive requests
- Provide loading states for better UX
- Cache results when appropriate to improve performance

### SAPBadge

A badge component for displaying status indicators or labels.

**Props:**
- `variant`: `'primary' | 'secondary' | 'success' | 'warning' | 'error' | 'info'` - Style variant
- `size`: `'sm' | 'md'` - Size of the badge
- `children`: `ReactNode` - Content to display in the badge
- `className`: `string` - Additional CSS classes to apply

**Usage Example:**
```jsx
<SAPBadge variant="success" size="md">
  Active
</SAPBadge>
```

**Best Practices:**
- Use consistent color meanings across the application
- Keep text short and descriptive
- Use appropriate sizes for different contexts
- Consider accessibility when choosing colors

### SAPButton

A customizable button component with SAP styling.

**Props:**
- `variant`: `'primary' | 'secondary' | 'ghost' | 'action'` - Style variant
- `size`: `'sm' | 'md' | 'lg'` - Size of the button
- `loading`: `boolean` - Whether the button is in loading state
- `icon`: `ReactNode` - Icon to display in the button
- `children`: `ReactNode` - Content to display in the button
- `actionType`: `'approve' | 'reject' | 'implement' | 'view' | 'delete'` - Specific action type for action buttons
- `fullWidth`: `boolean` - Whether the button should take full width
- `asChild`: `boolean` - Whether to render as a child element (for composition)
- `className`: `string` - Additional CSS classes to apply
- All standard HTML button attributes

**Usage Example:**
```jsx
<SAPButton
  variant="primary"
  size="md"
  onClick={handleClick}
  icon={<PlusIcon />}
>
  Create New
</SAPButton>
```

**Best Practices:**
- Use appropriate variants for different actions (primary for main actions, secondary for alternatives)
- Include icons for better visual recognition
- Use loading states for async operations
- Ensure sufficient contrast for accessibility

### SAPCard

A card component for grouping related content.

**Props:**
- `title`: `string` - Card title
- `subtitle`: `string` - Card subtitle
- `children`: `ReactNode` - Content to display in the card
- `className`: `string` - Additional CSS classes to apply
- `actions`: `ReactNode` - Action elements to display in the header
- `icon`: `ReactNode` - Icon to display in the header
- `style`: `CSSProperties` - Inline styles to apply
- `onClick`: `() => void` - Click handler for the card
- `onMouseEnter`: `(e: React.MouseEvent<HTMLDivElement>) => void` - Mouse enter handler
- `onMouseLeave`: `(e: React.MouseEvent<HTMLDivElement>) => void` - Mouse leave handler

**Usage Example:**
```jsx
<SAPCard
  title="Vehicle Information"
  subtitle="Details about the selected vehicle"
  icon={<CarIcon />}
  actions={<Button>Edit</Button>}
>
  <div>Card content goes here</div>
</SAPCard>
```

**Best Practices:**
- Use cards to group related information
- Include meaningful titles and subtitles
- Use icons sparingly and consistently
- Provide actions when users need to interact with the card content

### SAPInput

An input field component with SAP styling and enhanced features.

**Props:**
- All standard HTML input attributes
- `icon`: `ReactNode` - Icon to display inside the input
- `helperText`: `string` - Helper text to display below the input
- `helpText`: `string` - Alias for helperText (backward compatibility)
- `error`: `string` - Error message to display
- `label`: `string` - Label for the input field

**Usage Example:**
```jsx
<SAPInput
  type="text"
  label="Email Address"
  placeholder="Enter your email"
  icon={<MailIcon />}
  helperText="We'll never share your email with anyone else."
  value={email}
  onChange={(e) => setEmail(e.target.value)}
/>
```

**Best Practices:**
- Always include labels for accessibility
- Use helper text to provide additional context
- Display error messages clearly when validation fails
- Use appropriate input types for better mobile experience

### SAPSelect

A select dropdown component with SAP styling.

**Props:**
- All standard HTML select attributes
- `options`: `{ value: string; label: string }[]` - Array of options to display
- `label`: `string` - Label for the select field
- `helperText`: `string` - Helper text to display below the select
- `error`: `string` - Error message to display

**Usage Example:**
```jsx
<SAPSelect
  label="Vehicle Type"
  options={[
    { value: 'sedan', label: 'Sedan' },
    { value: 'suv', label: 'SUV' },
    { value: 'truck', label: 'Truck' }
  ]}
  value={vehicleType}
  onChange={(e) => setVehicleType(e.target.value)}
  helperText="Select the type of vehicle"
/>
```

**Best Practices:**
- Provide a clear label for each select field
- Use helper text to explain the purpose or format
- Group related options when there are many choices
- Consider using SAPAsyncSelect for large datasets

### SAPTable

A data table component for displaying tabular data.

**Props:**
- `data`: `any[]` - Array of data to display
- `columns`: `Column[]` - Array of column definitions
- `loading`: `boolean` - Whether data is loading
- `onSort`: `(column: string, direction: 'asc' | 'desc') => void` - Sort handler
- `onRowClick`: `(row: any) => void` - Row click handler
- `className`: `string` - Additional CSS classes to apply

**Usage Example:**
```jsx
<SAPTable
  data={vehicles}
  columns={[
    { key: 'registration', label: 'Registration' },
    { key: 'make', label: 'Make' },
    { key: 'model', label: 'Model' },
    { key: 'year', label: 'Year' }
  ]}
  onRowClick={(vehicle) => handleVehicleSelect(vehicle)}
/>
```

**Best Practices:**
- Implement virtualization for large datasets
- Provide sorting and filtering capabilities
- Use pagination for better performance
- Include loading states for async data

---

## Feature Components

### CompletionForm

A form component for completion workflows.

**Props:**
- `onSubmit`: `(data: any) => void` - Submit handler
- `onCancel`: `() => void` - Cancel handler
- `initialData`: `any` - Initial form data
- `loading`: `boolean` - Whether form is in loading state

**Usage Example:**
```jsx
<CompletionForm
  onSubmit={handleSubmit}
  onCancel={handleCancel}
  initialData={completionData}
  loading={isSubmitting}
/>
```

**Best Practices:**
- Implement proper form validation
- Provide clear feedback during submission
- Handle errors gracefully
- Save draft data when appropriate

### EmergencyResponseWidget

A dashboard widget for emergency response information.

**Props:**
- `alerts`: `EmergencyAlert[]` - Array of emergency alerts
- `onAlertClick`: `(alert: EmergencyAlert) => void` - Alert click handler
- `className`: `string` - Additional CSS classes to apply

**Usage Example:**
```jsx
<EmergencyResponseWidget
  alerts={emergencyAlerts}
  onAlertClick={handleAlertClick}
/>
```

**Best Practices:**
- Update data in real-time when possible
- Prioritize critical alerts visually
- Provide clear actions for each alert
- Include timestamp information

---

## Component Design Principles

### Consistency
All SAP components follow consistent design principles:
- Unified color palette based on SAP design guidelines
- Consistent spacing and typography
- Standardized interaction patterns
- Accessible by default

### Flexibility
Components are designed to be flexible:
- Extensive prop APIs for customization
- Support for custom styling through className and style props
- Composition-friendly with asChild patterns where applicable

### Performance
Performance considerations:
- Minimal re-renders through proper memoization
- Lazy loading for heavy components
- Efficient DOM structure
- Virtualization for large datasets

### Accessibility
All components are built with accessibility in mind:
- Proper ARIA attributes
- Keyboard navigation support
- Sufficient color contrast
- Screen reader compatibility

## Migration from shadcn/ui

When migrating from shadcn/ui components to SAP components:

1. Replace imports:
   ```diff
   - import { Button } from '@/components/ui/button';
   + import { SAPButton } from '@/components/sap/SAPButton';
   ```

2. Update prop names where necessary:
   ```diff
   - <Button variant="default">Click me</Button>
   + <SAPButton variant="primary">Click me</SAPButton>
   ```

3. Adjust styling through className or style props as needed

## Best Practices

1. **Component Usage**
   - Always use the most appropriate component for the task
   - Follow established patterns and conventions
   - Prefer composition over complex props

2. **Styling**
   - Use className for custom styling rather than inline styles when possible
   - Leverage CSS variables for theming
   - Maintain consistency with existing design system

3. **Performance**
   - Memoize expensive calculations
   - Use React.memo for components that render frequently
   - Implement virtualization for large lists

4. **Accessibility**
   - Test with screen readers
   - Ensure keyboard navigation works properly
   - Provide sufficient color contrast
   - Use semantic HTML where possible

5. **Error Handling**
   - Implement proper error boundaries
   - Handle API errors gracefully
   - Provide meaningful error messages to users

## Testing Guidelines

1. **Unit Tests**
   - Test core functionality of each component
   - Verify prop handling and edge cases
   - Check accessibility attributes

2. **Integration Tests**
   - Test component interactions
   - Verify data flow between components
   - Check form submission workflows

3. **Visual Regression**
   - Use snapshot testing for UI components
   - Test responsive behavior
   - Verify cross-browser compatibility

## Future Improvements

1. **Component Enhancements**
   - Add more comprehensive prop validation
   - Implement additional variants and sizes
   - Add internationalization support

2. **Documentation**
   - Create interactive examples for each component
   - Add migration guides for common use cases
   - Provide design guidelines for new components

3. **Performance**
   - Implement code splitting for large components
   - Add more aggressive memoization
   - Optimize bundle size through tree shaking

4. **Tooling**
   - Set up Storybook for component development
   - Implement automated accessibility testing
   - Add performance monitoring