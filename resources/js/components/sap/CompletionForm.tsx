import React, { useState } from 'react';
import { useForm } from '@inertiajs/react';
import {
  SAPButton,
  SAPInput,
  SAPTextarea,
  SAPFileUpload,
  SAPQualityRating,
  SAPAlert
} from '@/components/sap';
import {
  CheckCircle,
  FileText,
  AlertTriangle,
  X,
  Calendar,
  DollarSign
} from 'lucide-react';

interface CompletionData {
  actual_completion_date: string;
  actual_cost: string;
  quality_rating: number;
  completion_notes: string;
  issues_encountered: string;
  documents: File[];
}

interface CompletionFormProps {
  workOrder?: {
    id: number;
    work_order_number: string;
    work_description: string;
    estimated_cost?: number;
    vehicle?: {
      registration_number: string;
      make: string;
      model: string;
    };
  };
  initialData?: Partial<CompletionData>;
  onSubmit: (data: CompletionData & { documents: File[] }) => void;
  onCancel?: () => void;
  processing?: boolean;
  errors?: Record<string, string>;
  showWorkOrderSummary?: boolean;
  className?: string;
}

export default function CompletionForm({
  workOrder,
  initialData = {},
  onSubmit,
  onCancel,
  processing = false,
  errors = {},
  showWorkOrderSummary = true,
  className = ''
}: CompletionFormProps) {
  const [uploadedDocuments, setUploadedDocuments] = useState<File[]>(initialData.documents || []);
  const [uploadProgress, setUploadProgress] = useState<Record<string, number>>({});

  const { data, setData, reset } = useForm<CompletionData>({
    actual_completion_date: initialData.actual_completion_date || new Date().toISOString().split('T')[0],
    actual_cost: initialData.actual_cost || workOrder?.estimated_cost?.toString() || '',
    quality_rating: initialData.quality_rating || 0,
    completion_notes: initialData.completion_notes || '',
    issues_encountered: initialData.issues_encountered || '',
    documents: initialData.documents || []
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    onSubmit({
      ...data,
      documents: uploadedDocuments
    });
  };

  const handleFileUpload = (files: File[]) => {
    const newFiles = [...uploadedDocuments, ...files];
    setUploadedDocuments(newFiles);
    setData('documents', newFiles);
    
    // Simulate upload progress for UI feedback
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

  const getCostVariancePercentage = (): number | null => {
    if (!data.actual_cost || !workOrder?.estimated_cost) return null;
    const actualCost = parseFloat(data.actual_cost);
    const estimatedCost = workOrder.estimated_cost;
    return ((actualCost - estimatedCost) / estimatedCost) * 100;
  };

  const costVariance = getCostVariancePercentage();
  const hasSignificantCostVariance = costVariance !== null && Math.abs(costVariance) > 20;

  return (
    <div className={`completion-form ${className}`}>
      <form onSubmit={handleSubmit}>
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
          
          {/* Work Order Summary */}
          {showWorkOrderSummary && workOrder && (
            <div style={{
              padding: 'var(--sap-space-md)',
              backgroundColor: 'var(--auth-gray-50)',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid var(--sap-border-color)'
            }}>
              <div style={{ 
                fontWeight: 'var(--auth-font-semibold)', 
                fontSize: 'var(--sap-font-body)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {workOrder.work_order_number}
              </div>
              <div style={{ 
                fontSize: 'var(--sap-font-body)', 
                color: 'var(--auth-gray-700)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {workOrder.work_description}
              </div>
              {workOrder.vehicle && (
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  {workOrder.vehicle.make} {workOrder.vehicle.model} - {workOrder.vehicle.registration_number}
                </div>
              )}
              {workOrder.estimated_cost && (
                <div style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  color: 'var(--auth-gray-600)',
                  marginTop: 'var(--sap-space-xs)'
                }}>
                  Estimated Cost: KES {workOrder.estimated_cost.toLocaleString()}
                </div>
              )}
            </div>
          )}

          {/* Completion Details */}
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 'var(--sap-space-md)' }}>
            <div>
              <label style={{ 
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-xs)',
                marginBottom: 'var(--sap-space-sm)', 
                fontWeight: 'var(--auth-font-medium)',
                fontSize: 'var(--sap-font-body)'
              }}>
                <Calendar size={16} style={{ color: 'var(--auth-gray-600)' }} />
                Completion Date *
              </label>
              <SAPInput
                type="date"
                value={data.actual_completion_date}
                onChange={(e) => setData('actual_completion_date', e.target.value)}
                error={errors.actual_completion_date}
                max={new Date().toISOString().split('T')[0]}
                required
              />
            </div>

            <div>
              <label style={{ 
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-xs)',
                marginBottom: 'var(--sap-space-sm)', 
                fontWeight: 'var(--auth-font-medium)',
                fontSize: 'var(--sap-font-body)'
              }}>
                <DollarSign size={16} style={{ color: 'var(--auth-gray-600)' }} />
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
                required
              />
            </div>
          </div>

          {/* Cost Variance Alert */}
          {hasSignificantCostVariance && (
            <SAPAlert
              type={costVariance! > 0 ? 'warning' : 'info'}
              title="Cost Variance Detected"
              description={
                costVariance! > 0 
                  ? `Actual cost is ${costVariance!.toFixed(1)}% higher than estimated. Please provide explanation in completion notes.`
                  : `Actual cost is ${Math.abs(costVariance!).toFixed(1)}% lower than estimated.`
              }
              icon={AlertTriangle}
            />
          )}

          {/* Quality Rating */}
          <div>
            <SAPQualityRating
              label="Quality Rating *"
              rating={data.quality_rating}
              onRatingChange={(rating) => setData('quality_rating', rating)}
              showLabels={true}
              size="medium"
              helperText="Rate the overall quality of work completed"
              error={errors.quality_rating}
            />
          </div>

          {/* Completion Notes */}
          <div>
            <label style={{ 
              display: 'block', 
              marginBottom: 'var(--sap-space-sm)', 
              fontWeight: 'var(--auth-font-medium)',
              fontSize: 'var(--sap-font-body)'
            }}>
              Completion Notes
            </label>
            <SAPTextarea
              value={data.completion_notes}
              onChange={(e) => setData('completion_notes', e.target.value)}
              placeholder="Describe the work completed, parts replaced, methods used, etc."
              rows={4}
              error={errors.completion_notes}
            />
          </div>

          {/* Issues Encountered */}
          <div>
            <label style={{ 
              display: 'block', 
              marginBottom: 'var(--sap-space-sm)', 
              fontWeight: 'var(--auth-font-medium)',
              fontSize: 'var(--sap-font-body)'
            }}>
              Issues Encountered
            </label>
            <SAPTextarea
              value={data.issues_encountered}
              onChange={(e) => setData('issues_encountered', e.target.value)}
              placeholder="Any problems, delays, additional work required, or complications"
              rows={3}
              error={errors.issues_encountered}
            />
          </div>

          {/* Document Upload */}
          <div>
            <label style={{ 
              display: 'block', 
              marginBottom: 'var(--sap-space-sm)', 
              fontWeight: 'var(--auth-font-medium)',
              fontSize: 'var(--sap-font-body)'
            }}>
              Completion Documents
            </label>
            <div style={{ marginBottom: 'var(--sap-space-md)' }}>
              <SAPFileUpload
                onFilesSelected={handleFileUpload}
                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                multiple
                maxSize={10 * 1024 * 1024} // 10MB
                description="Upload invoices, receipts, photos, quality reports, or other completion documents"
              />
            </div>

            {/* Uploaded Documents List */}
            {uploadedDocuments.length > 0 && (
              <div style={{ 
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                padding: 'var(--sap-space-md)',
                backgroundColor: 'var(--auth-gray-50)'
              }}>
                <div style={{ 
                  fontSize: 'var(--sap-font-body)', 
                  fontWeight: 'var(--auth-font-semibold)', 
                  marginBottom: 'var(--sap-space-sm)',
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-xs)'
                }}>
                  <FileText size={16} style={{ color: 'var(--auth-gray-600)' }} />
                  Uploaded Documents ({uploadedDocuments.length})
                </div>
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                  {uploadedDocuments.map((file, index) => (
                    <div
                      key={`${file.name}-${index}`}
                      style={{
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'space-between',
                        padding: 'var(--sap-space-sm)',
                        backgroundColor: 'white',
                        borderRadius: 'var(--sap-border-radius)',
                        border: '1px solid var(--sap-border-color)'
                      }}
                    >
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                        <FileText size={16} style={{ color: 'var(--auth-gray-600)' }} />
                        <div>
                          <div style={{ 
                            fontSize: 'var(--sap-font-body)', 
                            fontWeight: 'var(--auth-font-medium)',
                            color: 'var(--auth-gray-900)'
                          }}>
                            {file.name}
                          </div>
                          <div style={{ 
                            fontSize: 'var(--sap-font-caption)', 
                            color: 'var(--auth-gray-600)' 
                          }}>
                            {(file.size / 1024 / 1024).toFixed(2)} MB
                          </div>
                        </div>
                      </div>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                        {uploadProgress[file.name] !== undefined && uploadProgress[file.name] < 100 && (
                          <div style={{ 
                            fontSize: 'var(--sap-font-caption)', 
                            color: 'var(--auth-gray-600)',
                            minWidth: '40px',
                            textAlign: 'right'
                          }}>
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
                            padding: '4px',
                            borderRadius: 'var(--sap-border-radius-small)',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center'
                          }}
                          title="Remove document"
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

          {/* Action Buttons */}
          <div style={{ 
            display: 'flex', 
            justifyContent: 'flex-end', 
            gap: 'var(--sap-space-md)', 
            paddingTop: 'var(--sap-space-md)', 
            borderTop: '1px solid var(--sap-border-color)' 
          }}>
            {onCancel && (
              <SAPButton
                variant="ghost"
                onClick={onCancel}
                disabled={processing}
                type="button"
              >
                Cancel
              </SAPButton>
            )}
            <SAPButton
              type="submit"
              disabled={processing || !data.quality_rating || !data.actual_cost || !data.actual_completion_date}
            >
              <CheckCircle size={16} style={{ marginRight: 'var(--sap-space-xs)' }} />
              {processing ? 'Submitting...' : 'Complete Work Order'}
            </SAPButton>
          </div>
        </div>
      </form>
    </div>
  );
}