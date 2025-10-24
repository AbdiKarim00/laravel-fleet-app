# CompletionForm Component

A reusable React component for work order completion with quality rating interface, built using the SAP Design System.

## Features

- **Quality Rating System**: Interactive star rating with labels (Poor, Fair, Good, Very Good, Excellent)
- **Document Upload**: Multiple file upload with progress tracking and preview
- **Cost Variance Detection**: Automatic alerts when actual cost differs significantly from estimated cost
- **Form Validation**: Built-in validation for required fields
- **Responsive Design**: Works across different screen sizes
- **Accessibility**: Full keyboard navigation and screen reader support

## Props

### Required Props

- `onSubmit: (data: CompletionData & { documents: File[] }) => void` - Callback function called when form is submitted

### Optional Props

- `workOrder?: WorkOrder` - Work order information to display in summary
- `initialData?: Partial<CompletionData>` - Initial form values
- `onCancel?: () => void` - Callback for cancel button (if not provided, cancel button is hidden)
- `processing?: boolean` - Shows loading state when true
- `errors?: Record<string, string>` - Form validation errors
- `showWorkOrderSummary?: boolean` - Whether to show work order summary (default: true)
- `className?: string` - Additional CSS classes

## Data Types

```typescript
interface CompletionData {
  actual_completion_date: string;
  actual_cost: string;
  quality_rating: number;
  completion_notes: string;
  issues_encountered: string;
  documents: File[];
}

interface WorkOrder {
  id: number;
  work_order_number: string;
  work_description: string;
  estimated_cost?: number;
  vehicle?: {
    registration_number: string;
    make: string;
    model: string;
  };
}
```

## Basic Usage

```tsx
import { CompletionForm } from '@/components/sap';

function MyComponent() {
  const handleSubmit = (data) => {
    console.log('Form submitted:', data);
    // Handle form submission
  };

  return (
    <CompletionForm
      onSubmit={handleSubmit}
      workOrder={workOrder}
      showWorkOrderSummary={true}
    />
  );
}
```

## Usage with Modal

```tsx
import { CompletionForm, SAPModal } from '@/components/sap';

function CompletionModal({ isOpen, onClose, workOrder }) {
  const [processing, setProcessing] = useState(false);
  const [errors, setErrors] = useState({});

  const handleSubmit = async (data) => {
    setProcessing(true);
    try {
      // Submit to backend
      await submitCompletion(data);
      onClose();
    } catch (error) {
      setErrors(error.response.data.errors);
    } finally {
      setProcessing(false);
    }
  };

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={onClose}
      title="Complete Work Order"
      size="lg"
    >
      <CompletionForm
        workOrder={workOrder}
        onSubmit={handleSubmit}
        onCancel={onClose}
        processing={processing}
        errors={errors}
      />
    </SAPModal>
  );
}
```

## Usage with Initial Data

```tsx
<CompletionForm
  workOrder={workOrder}
  onSubmit={handleSubmit}
  initialData={{
    actual_completion_date: '2024-02-10',
    actual_cost: '1500.00',
    quality_rating: 4,
    completion_notes: 'Work completed successfully',
    issues_encountered: 'Minor delay due to parts availability'
  }}
/>
```

## Standalone Usage (No Work Order)

```tsx
<CompletionForm
  onSubmit={handleSubmit}
  showWorkOrderSummary={false}
  className="my-custom-class"
/>
```

## Form Validation

The component includes built-in validation for:

- **Completion Date**: Required, cannot be in the future
- **Actual Cost**: Required, must be a positive number
- **Quality Rating**: Required, must be between 1-5

Additional validation can be provided through the `errors` prop:

```tsx
const errors = {
  actual_cost: 'Cost cannot exceed budget limit',
  quality_rating: 'Rating is required',
  completion_notes: 'Please provide completion details'
};

<CompletionForm
  onSubmit={handleSubmit}
  errors={errors}
/>
```

## File Upload

The component supports multiple file uploads with:

- **Accepted formats**: PDF, JPG, JPEG, PNG, DOC, DOCX, XLS, XLSX
- **Maximum file size**: 10MB per file
- **Progress tracking**: Visual progress indicators during upload
- **File management**: Add/remove files before submission

Files are included in the submission data as a `documents` array of File objects.

## Cost Variance Detection

When both estimated and actual costs are available, the component automatically:

- Calculates the percentage difference
- Shows an alert if variance exceeds 20%
- Provides different alert types for over/under budget scenarios
- Suggests adding explanation in completion notes

## Accessibility Features

- Full keyboard navigation support
- Screen reader compatible
- ARIA labels and descriptions
- Focus management
- High contrast support

## Styling

The component uses SAP Design System variables and follows the established design patterns. Custom styling can be applied through the `className` prop or by overriding CSS custom properties.

## Dependencies

- `@inertiajs/react` - For form handling
- `lucide-react` - For icons
- SAP Design System components:
  - `SAPButton`
  - `SAPInput`
  - `SAPTextarea`
  - `SAPFileUpload`
  - `SAPQualityRating`
  - `SAPAlert`

## Browser Support

- Modern browsers with ES6+ support
- Mobile browsers (iOS Safari, Chrome Mobile)
- Responsive design for tablets and desktop