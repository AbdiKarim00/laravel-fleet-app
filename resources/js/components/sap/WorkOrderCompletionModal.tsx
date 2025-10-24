import React, { useState } from 'react';
import { useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import {
  SAPModal,
  SAPButton,
  SAPInput,
  SAPTextarea,
  SAPSelect,
  SAPFileUpload,
  SAPBadge
} from '@/components/sap';
import {
  CheckCircle,
  Upload,
  Star,
  FileText,
  AlertTriangle,
  X
} from 'lucide-react';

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

interface WorkOrderCompletionModalProps {
  workOrder: WorkOrder;
  serviceProvider: ServiceProvider;
  isOpen: boolean;
  onClose: () => void;
  onCompleted: () => void;
}

export default function WorkOrderCompletionModal({
  workOrder,
  serviceProvider,
  isOpen,
  onClose,
  onCompleted
}: WorkOrderCompletionModalProps) {
  const [uploadedDocuments, setUploadedDocuments] = useState<File[]>([]);
  const [uploadProgress, setUploadProgress] = useState<Record<string, number>>({});

  const { data, setData, post, processing, errors, reset } = useForm({
    status: 'completed',
    actual_completion_date: new Date().toISOString().split('T')[0],
    actual_cost: workOrder.estimated_cost || '',
    quality_rating: '',
    completion_notes: '',
    issues_encountered: '',
    documents: [] as File[]
  });

  const qualityRatings = [
    { value: '5', label: 'Excellent', color: 'var(--sap-success)' },
    { value: '4', label: 'Good', color: 'var(--sap-primary)' },
    { value: '3', label: 'Average', color: 'var(--sap-warning)' },
    { value: '2', label: 'Below Average', color: 'var(--sap-error)' },
    { value: '1', label: 'Poor', color: 'var(--sap-error)' }
  ];

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    const formData = new FormData();
    Object.entries(data).forEach(([key, value]) => {
      if (key === 'documents') {
        uploadedDocuments.forEach((file, index) => {
          formData.append(`documents[${index}]`, file);
        });
      } else {
        formData.append(key, value as string);
      }
    });

    post(`/transport/service-providers/${serviceProvider.id}/work-orders/${workOrder.id}/complete`, {
      data: formData,
      forceFormData: true,
      onSuccess: () => {
        toast.success('Work Order Completed', {
          description: `${workOrder.work_order_number} has been marked as completed with ${uploadedDocuments.length} documents uploaded.`
        });
        reset();
        setUploadedDocuments([]);
        setUploadProgress({});
        onCompleted();
        onClose();
      },
      onError: (errors) => {
        toast.error('Completion Failed', {
          description: 'Please check the form for errors and try again.'
        });
      }
    });
  };

  const handleFileUpload = (files: File[]) => {
    const newFiles = [...uploadedDocuments, ...files];
    setUploadedDocuments(newFiles);
    setData('documents', newFiles);
    
    // Simulate upload progress
    files.forEach(file => {
      setUploadProgress(prev => ({ ...prev, [file.name]: 0 }));
      const interval = setInterval(() => {
        setUploadProgress(prev => {
          const progress = (prev[file.name] || 0) + 10;
          if (progress >= 100) {
            clearInterval(interval);
            return { ...prev, [file.name]: 100 };
          }
          return { ...prev, [file.name]: progress };
        });
      }, 100);
    });
  };

  const removeDocument = (index: number) => {
    const newFiles = uploadedDocuments.filter((_, i) => i !== index);
    setUploadedDocuments(newFiles);
    setData('documents', newFiles);
  };

  const getRatingColor = (rating: string) => {
    const ratingObj = qualityRatings.find(r => r.value === rating);
    return ratingObj?.color || 'var(--auth-gray-500)';
  };

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={onClose}
      title="Complete Work Order"
      subtitle={`${workOrder.work_order_number} - ${workOrder.vehicle.registration_number}`}
      size="lg"
    >
      <form onSubmit={handleSubmit}>
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
          
          {/* Work Order Summary */}
          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--auth-gray-50)',
            borderRadius: 'var(--sap-border-radius)',
            border: '1px solid var(--sap-border-color)'
          }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 'var(--sap-space-sm)' }}>
              <div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)', fontSize: 'var(--sap-font-body)' }}>
                  {workOrder.work_description}
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  {workOrder.vehicle.make} {workOrder.vehicle.model} - {workOrder.vehicle.registration_number}
                </div>
              </div>
              <SAPBadge variant="primary">
                {workOrder.status.replace('_', ' ').toUpperCase()}
              </SAPBadge>
            </div>
            {workOrder.estimated_cost && (
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                Estimated Cost: KES {workOrder.estimated_cost.toLocaleString()}
              </div>
            )}
          </div>

          {/* Completion Details */}
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 'var(--sap-space-md)' }}>
            <div>
              <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
                Completion Date *
              </label>
              <SAPInput
                type="date"
                value={data.actual_completion_date}
                onChange={(e) => setData('actual_completion_date', e.target.value)}
                error={errors.actual_completion_date}
                max={new Date().toISOString().split('T')[0]}
              />
            </div>

            <div>
              <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
                Actual Cost (KES) *
              </label>
              <SAPInput
                type="number"
                step="0.01"
                min="0"
                value={data.actual_cost}
                onChange={(e) => setData('actual_cost', e.target.value)}
                placeholder="0.00"
                error={errors.actual_cost}
              />
            </div>
          </div>

          {/* Quality Rating */}
          <div>
            <label style={{ display: 'block', marginBottom: 'var(--sap-space-sm)', fontWeight: 'var(--auth-font-medium)' }}>
              Quality Rating *
            </label>
            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', flexWrap: 'wrap' }}>
              {qualityRatings.map((rating) => (
                <button
                  key={rating.value}
                  type="button"
                  onClick={() => setData('quality_rating', rating.value)}
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    padding: 'var(--sap-space-sm) var(--sap-space-md)',
                    border: `2px solid ${data.quality_rating === rating.value ? rating.color : 'var(--sap-border-color)'}`,
                    borderRadius: 'var(--sap-border-radius)',
                    backgroundColor: data.quality_rating === rating.value ? `${rating.color}15` : 'white',
                    cursor: 'pointer',
                    transition: 'all 0.2s ease'
                  }}
                >
                  <Star
                    size={16}
                    style={{
                      color: rating.color,
                      fill: data.quality_rating === rating.value ? rating.color : 'none'
                    }}
                  />
                  <span style={{ 
                    fontSize: 'var(--sap-font-body)',
                    color: data.quality_rating === rating.value ? rating.color : 'var(--auth-gray-700)'
                  }}>
                    {rating.label}
                  </span>
                </button>
              ))}
            </div>
            {errors.quality_rating && (
              <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                {errors.quality_rating}
              </div>
            )}
          </div>

          {/* Completion Notes */}
          <div>
            <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
              Completion Notes
            </label>
            <SAPTextarea
              value={data.completion_notes}
              onChange={(e) => setData('completion_notes', e.target.value)}
              placeholder="Describe the work completed, parts replaced, etc."
              rows={3}
              error={errors.completion_notes}
            />
          </div>

          {/* Issues Encountered */}
          <div>
            <label style={{ display: 'block', marginBottom: 'var(--sap-space-xs)', fontWeight: 'var(--auth-font-medium)' }}>
              Issues Encountered
            </label>
            <SAPTextarea
              value={data.issues_encountered}
              onChange={(e) => setData('issues_encountered', e.target.value)}
              placeholder="Any problems, delays, or additional work required"
              rows={2}
              error={errors.issues_encountered}
            />
          </div>

          {/* Document Upload */}
          <div>
            <label style={{ display: 'block', marginBottom: 'var(--sap-space-sm)', fontWeight: 'var(--auth-font-medium)' }}>
              Completion Documents
            </label>
            <div style={{ marginBottom: 'var(--sap-space-md)' }}>
              <SAPFileUpload
                onFilesSelected={handleFileUpload}
                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                multiple
                maxSize={10 * 1024 * 1024} // 10MB
                description="Upload invoices, receipts, photos, or other completion documents"
              />
            </div>

            {/* Uploaded Documents List */}
            {uploadedDocuments.length > 0 && (
              <div style={{ 
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                padding: 'var(--sap-space-md)'
              }}>
                <div style={{ 
                  fontSize: 'var(--sap-font-body)', 
                  fontWeight: 'var(--auth-font-semibold)', 
                  marginBottom: 'var(--sap-space-sm)',
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-xs)'
                }}>
                  <FileText size={16} />
                  Uploaded Documents ({uploadedDocuments.length})
                </div>
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                  {uploadedDocuments.map((file, index) => (
                    <div
                      key={index}
                      style={{
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        padding: 'var(--sap-space-sm)',
                        backgroundColor: 'var(--auth-gray-50)',
                        borderRadius: 'var(--sap-border-radius)',
                        border: '1px solid var(--sap-border-color)'
                      }}
                    >
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                        <FileText size={16} style={{ color: 'var(--auth-gray-600)' }} />
                        <div>
                          <div style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-medium)' }}>
                            {file.name}
                          </div>
                          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                            {(file.size / 1024 / 1024).toFixed(2)} MB
                          </div>
                        </div>
                      </div>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                        {uploadProgress[file.name] !== undefined && uploadProgress[file.name] < 100 && (
                          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                            {uploadProgress[file.name]}%
                          </div>
                        )}
                        {uploadProgress[file.name] === 100 && (
                          <CheckCircle size={16} style={{ color: 'var(--sap-success)' }} />
                        )}
                        <button
                          type="button"
                          onClick={() => removeDocument(index)}
                          style={{
                            background: 'none',
                            border: 'none',
                            cursor: 'pointer',
                            color: 'var(--sap-error)',
                            padding: '2px'
                          }}
                        >
                          <X size={16} />
                        </button>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            )}
          </div>

          {/* Cost Variance Warning */}
          {data.actual_cost && workOrder.estimated_cost && 
           parseFloat(data.actual_cost) > workOrder.estimated_cost * 1.2 && (
            <div style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-sm)',
              padding: 'var(--sap-space-md)',
              backgroundColor: 'rgba(245, 158, 11, 0.1)',
              border: '1px solid rgba(245, 158, 11, 0.3)',
              borderRadius: 'var(--sap-border-radius)',
              color: 'var(--auth-warning)'
            }}>
              <AlertTriangle size={20} />
              <div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>Cost Variance Alert</div>
                <div style={{ fontSize: 'var(--sap-font-caption)' }}>
                  Actual cost is {(((parseFloat(data.actual_cost) - workOrder.estimated_cost) / workOrder.estimated_cost) * 100).toFixed(1)}% 
                  higher than estimated. Please provide explanation in completion notes.
                </div>
              </div>
            </div>
          )}

          {/* Action Buttons */}
          <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 'var(--sap-space-md)', paddingTop: 'var(--sap-space-md)', borderTop: '1px solid var(--sap-border-color)' }}>
            <SAPButton
              variant="ghost"
              onClick={onClose}
              disabled={processing}
            >
              Cancel
            </SAPButton>
            <SAPButton
              type="submit"
              disabled={processing || !data.quality_rating || !data.actual_cost}
            >
              <CheckCircle size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
              {processing ? 'Completing...' : 'Complete Work Order'}
            </SAPButton>
          </div>
        </div>
      </form>
    </SAPModal>
  );
}