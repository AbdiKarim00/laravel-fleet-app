import React, { useState } from 'react';
import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { CompletionForm, SAPModal } from '@/components/sap';

interface WorkOrder {
  id: number;
  work_order_number: string;
  work_description: string;
  status: string;
  estimated_cost?: number;
  vehicle: {
    registration_number: string;
    make: string;
    model: string;
  };
}

interface ServiceProvider {
  id: number;
  name: string;
}

interface CompletionFormExampleProps {
  workOrder: WorkOrder;
  serviceProvider: ServiceProvider;
  isOpen: boolean;
  onClose: () => void;
  onCompleted: () => void;
}

/**
 * Example component demonstrating how to use the CompletionForm component
 * This shows how the reusable CompletionForm can be integrated into different contexts
 */
export default function CompletionFormExample({
  workOrder,
  serviceProvider,
  isOpen,
  onClose,
  onCompleted
}: CompletionFormExampleProps) {
  const [processing, setProcessing] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});

  const handleSubmit = async (completionData: any) => {
    setProcessing(true);
    setErrors({});

    try {
      // Create FormData for file uploads
      const formData = new FormData();
      
      // Add all form fields
      Object.entries(completionData).forEach(([key, value]) => {
        if (key === 'documents' && Array.isArray(value)) {
          // Handle file uploads
          value.forEach((file: File, index: number) => {
            formData.append(`documents[${index}]`, file);
          });
        } else {
          formData.append(key, value as string);
        }
      });

      // Submit to backend
      router.post(
        `/transport/service-providers/${serviceProvider.id}/work-orders/${workOrder.id}/complete`,
        formData,
        {
          forceFormData: true,
          onSuccess: () => {
            toast.success('Work Order Completed', {
              description: `${workOrder.work_order_number} has been marked as completed successfully.`
            });
            onCompleted();
            onClose();
          },
          onError: (errors) => {
            setErrors(errors);
            toast.error('Completion Failed', {
              description: 'Please check the form for errors and try again.'
            });
          },
          onFinish: () => {
            setProcessing(false);
          }
        }
      );
    } catch (error) {
      console.error('Error completing work order:', error);
      toast.error('Unexpected Error', {
        description: 'An unexpected error occurred. Please try again.'
      });
      setProcessing(false);
    }
  };

  const handleCancel = () => {
    if (processing) {
      toast.warning('Cannot Cancel', {
        description: 'Please wait for the current operation to complete.'
      });
      return;
    }
    onClose();
  };

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={handleCancel}
      title="Complete Work Order"
      subtitle={`${workOrder.work_order_number} - ${serviceProvider.name}`}
      size="lg"
    >
      <CompletionForm
        workOrder={workOrder}
        onSubmit={handleSubmit}
        onCancel={handleCancel}
        processing={processing}
        errors={errors}
        showWorkOrderSummary={true}
        initialData={{
          actual_completion_date: new Date().toISOString().split('T')[0],
          actual_cost: workOrder.estimated_cost?.toString() || '',
          quality_rating: 0,
          completion_notes: '',
          issues_encountered: '',
          documents: []
        }}
      />
    </SAPModal>
  );
}