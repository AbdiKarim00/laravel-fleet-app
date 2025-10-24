import React, { useState, useEffect } from 'react';
import { 
  CheckCircle, 
  Clock, 
  XCircle, 
  Play, 
  Pause, 
  AlertTriangle,
  Star,
  FileText,
  Calendar,
  DollarSign
} from 'lucide-react';
import SAPModal from '../sap/SAPModal';
import SAPButton from '../sap/SAPButton';
import SAPTextarea from '../sap/SAPTextarea';
import SAPInput from '../sap/SAPInput';
import SAPSelect from '../sap/SAPSelect';
import SAPAlert from '../sap/SAPAlert';
import SAPBadge from '../sap/SAPBadge';

interface WorkOrder {
  id: number;
  work_order_number: string;
  status: string;
  status_label: string;
  work_description: string;
  estimated_cost?: number;
  actual_cost?: number;
  quality_rating?: number;
  is_overdue: boolean;
  expected_completion_date: string;
  vehicle: {
    registration_number: string;
    make_model: string;
  };
  serviceProvider: {
    name: string;
  };
}

interface StatusTransition {
  status: string;
  label: string;
  validation_requirements: string[];
  business_rules: string[];
  can_transition: boolean;
}

interface StatusUpdateData {
  status: string;
  actual_completion_date?: string;
  actual_cost?: number;
  quality_rating?: number;
  completion_notes?: string;
  issues_encountered?: string;
  cancellation_reason?: string;
  hold_reason?: string;
  resume_reason?: string;
  overdue_explanation?: string;
  confirmed?: boolean;
}

interface FormErrors {
  [key: string]: string | undefined;
}

interface StatusUpdateModalProps {
  isOpen: boolean;
  onClose: () => void;
  workOrder: WorkOrder;
  availableTransitions: Record<string, StatusTransition>;
  onStatusUpdate: (data: StatusUpdateData) => Promise<void>;
  loading?: boolean;
}

export function StatusUpdateModal({
  isOpen,
  onClose,
  workOrder,
  availableTransitions,
  onStatusUpdate,
  loading = false
}: StatusUpdateModalProps) {
  const [selectedStatus, setSelectedStatus] = useState<string>('');
  const [formData, setFormData] = useState<StatusUpdateData>({
    status: ''
  });
  const [errors, setErrors] = useState<FormErrors>({});
  const [isSubmitting, setIsSubmitting] = useState(false);

  // Reset form when modal opens/closes or work order changes
  useEffect(() => {
    if (isOpen) {
      setSelectedStatus('');
      setFormData({ status: '' });
      setErrors({});
    }
  }, [isOpen, workOrder.id]);

  // Update form data when status selection changes
  useEffect(() => {
    if (selectedStatus) {
      setFormData(prev => ({
        ...prev,
        status: selectedStatus,
        // Set default values for completion
        ...(selectedStatus === 'completed' && {
          actual_completion_date: new Date().toISOString().split('T')[0],
          quality_rating: 3
        })
      }));
    }
  }, [selectedStatus]);

  const handleInputChange = (field: keyof StatusUpdateData, value: any) => {
    setFormData(prev => ({
      ...prev,
      [field]: value
    }));
    
    // Clear field error when user starts typing
    if (errors[field]) {
      setErrors(prev => ({
        ...prev,
        [field]: undefined
      }));
    }
  };

  const validateForm = (): boolean => {
    const newErrors: FormErrors = {};
    const transition = availableTransitions[selectedStatus];
    
    if (!selectedStatus) {
      newErrors.status = 'Please select a status to transition to';
      setErrors(newErrors);
      return false;
    }

    if (!transition) {
      newErrors.status = 'Invalid status transition';
      setErrors(newErrors);
      return false;
    }

    // Validate based on requirements
    const requirements = transition.validation_requirements;
    
    if (requirements.includes('completion_data')) {
      if (!formData.actual_completion_date) {
        newErrors.actual_completion_date = 'Completion date is required';
      }
    }
    
    if (requirements.includes('quality_rating')) {
      if (!formData.quality_rating || formData.quality_rating < 1 || formData.quality_rating > 5) {
        newErrors.quality_rating = 'Quality rating (1-5) is required';
      }
    }
    
    if (requirements.includes('cancellation_reason')) {
      if (!formData.cancellation_reason?.trim()) {
        newErrors.cancellation_reason = 'Cancellation reason is required';
      }
    }
    
    if (requirements.includes('hold_reason')) {
      if (!formData.hold_reason?.trim()) {
        newErrors.hold_reason = 'Reason for hold is required';
      }
    }
    
    if (requirements.includes('resume_reason')) {
      if (!formData.resume_reason?.trim()) {
        newErrors.resume_reason = 'Reason for resuming is required';
      }
    }
    
    if (requirements.includes('user_confirmation')) {
      if (!formData.confirmed) {
        newErrors.confirmed = 'Please confirm this action';
      }
    }

    // Business rule validations
    const businessRules = transition.business_rules;
    
    if (businessRules.includes('overdue_explanation_required') && workOrder.is_overdue) {
      if (!formData.overdue_explanation?.trim()) {
        newErrors.overdue_explanation = 'Explanation required for overdue work order';
      }
    }

    // Cost validation for completion
    if (selectedStatus === 'completed' && formData.actual_cost !== undefined) {
      if (formData.actual_cost < 0) {
        newErrors.actual_cost = 'Actual cost cannot be negative';
      }
    }
    
    setErrors(newErrors);
    return Object.keys(newErrors).length === 0;
  };

  const handleSubmit = async () => {
    if (!validateForm()) {
      return;
    }

    setIsSubmitting(true);
    setErrors({});

    try {
      await onStatusUpdate(formData);
      
      // Reset form on successful submission
      setSelectedStatus('');
      setFormData({ status: '' });
      onClose();
    } catch (error: any) {
      // Handle different types of errors
      if (error.name === 'NetworkError' || error.code === 'NETWORK_ERROR') {
        setErrors({
          network: 'Network error. Please check your connection and try again.'
        });
      } else if (error.status === 422 || error.response?.status === 422) {
        // Validation errors from server
        const validationErrors = error.response?.data?.errors || {};
        const newErrors: FormErrors = {};
        
        Object.keys(validationErrors).forEach(key => {
          newErrors[key] = validationErrors[key]?.[0];
        });
        
        setErrors({
          ...newErrors,
          validation: error.response?.data?.message || 'Validation failed'
        });
      } else if (error.status === 403 || error.response?.status === 403) {
        setErrors({
          general: 'You do not have permission to update this work order status.'
        });
      } else if (error.status === 404 || error.response?.status === 404) {
        setErrors({
          general: 'Work order not found. It may have been updated by another user.'
        });
      } else {
        setErrors({
          general: error.message || error.response?.data?.message || 'Failed to update status. Please try again.'
        });
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleClose = () => {
    if (!isSubmitting && !loading) {
      setSelectedStatus('');
      setFormData({ status: '' });
      setErrors({});
      onClose();
    }
  };

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'completed': return <CheckCircle size={16} />;
      case 'in_progress': return <Play size={16} />;
      case 'on_hold': return <Pause size={16} />;
      case 'cancelled': return <XCircle size={16} />;
      default: return <Clock size={16} />;
    }
  };

  const getStatusVariant = (status: string) => {
    switch (status) {
      case 'completed': return 'success';
      case 'in_progress': return 'primary';
      case 'on_hold': return 'warning';
      case 'cancelled': return 'error';
      default: return 'neutral';
    }
  };

  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-KE', {
      style: 'currency',
      currency: 'KES'
    }).format(amount);
  };

  const getQualityRatingLabel = (rating: number) => {
    const labels = {
      1: 'Poor',
      2: 'Below Average', 
      3: 'Average',
      4: 'Good',
      5: 'Excellent'
    };
    return labels[rating as keyof typeof labels] || 'Unknown';
  };

  const selectedTransition = selectedStatus ? availableTransitions[selectedStatus] : null;
  const canProceed = selectedTransition?.can_transition !== false;

  const modalActions = (
    <div className="flex gap-3 justify-end">
      <SAPButton
        variant="secondary"
        onClick={handleClose}
        disabled={isSubmitting || loading}
      >
        Cancel
      </SAPButton>
      <SAPButton
        variant="primary"
        onClick={handleSubmit}
        loading={isSubmitting}
        disabled={loading || !selectedStatus || !canProceed}
        icon={!isSubmitting && selectedStatus ? getStatusIcon(selectedStatus) : undefined}
      >
        Update Status
      </SAPButton>
    </div>
  );

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={handleClose}
      title="Update Work Order Status"
      subtitle={`${workOrder.work_order_number} - ${workOrder.serviceProvider.name}`}
      variant="default"
      size="lg"
      actions={modalActions}
      loading={loading}
      closeOnOverlayClick={!isSubmitting && !loading}
      closeOnEscape={!isSubmitting && !loading}
    >
      <div className="space-y-6">
        {/* Error Alerts */}
        {errors.general && (
          <SAPAlert variant="error" title="Update Failed">
            {errors.general}
          </SAPAlert>
        )}
        
        {errors.network && (
          <SAPAlert variant="error" title="Network Error">
            {errors.network}
          </SAPAlert>
        )}
        
        {errors.validation && (
          <SAPAlert variant="warning" title="Validation Error">
            {errors.validation}
          </SAPAlert>
        )}

        {/* Current Status */}
        <div className="bg-gray-50 p-4 rounded-lg border">
          <h4 className="font-medium text-gray-900 mb-3">Current Work Order</h4>
          <div className="grid grid-cols-1 gap-3 text-sm">
            <div className="flex justify-between items-center">
              <span className="font-medium text-gray-700">Status:</span>
              <SAPBadge variant={getStatusVariant(workOrder.status)}>
                {workOrder.status_label}
              </SAPBadge>
            </div>
            <div className="flex justify-between items-center">
              <span className="font-medium text-gray-700">Vehicle:</span>
              <span className="text-gray-900">{workOrder.vehicle.registration_number} - {workOrder.vehicle.make_model}</span>
            </div>
            <div>
              <span className="font-medium text-gray-700">Description:</span>
              <p className="text-gray-900 mt-1">{workOrder.work_description}</p>
            </div>
            {workOrder.is_overdue && (
              <div className="flex items-center gap-2 text-red-600">
                <AlertTriangle size={16} />
                <span className="font-medium">This work order is overdue</span>
              </div>
            )}
          </div>
        </div>

        {/* Status Selection */}
        <div>
          <label className="block text-sm font-medium text-gray-700 mb-3">
            Select New Status
          </label>
          <div className="grid grid-cols-1 gap-3">
            {Object.entries(availableTransitions).map(([status, transition]) => (
              <div
                key={status}
                className={`border rounded-lg p-4 cursor-pointer transition-all ${
                  selectedStatus === status
                    ? 'border-blue-500 bg-blue-50'
                    : transition.can_transition
                    ? 'border-gray-200 hover:border-gray-300'
                    : 'border-gray-100 bg-gray-50 cursor-not-allowed opacity-60'
                }`}
                onClick={() => {
                  if (transition.can_transition) {
                    setSelectedStatus(status);
                  }
                }}
              >
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-3">
                    <div className={`${selectedStatus === status ? 'text-blue-600' : 'text-gray-500'}`}>
                      {getStatusIcon(status)}
                    </div>
                    <div>
                      <div className="font-medium text-gray-900">{transition.label}</div>
                      {transition.validation_requirements.length > 0 && (
                        <div className="text-xs text-gray-500 mt-1">
                          Requires: {transition.validation_requirements.join(', ').replace(/_/g, ' ')}
                        </div>
                      )}
                    </div>
                  </div>
                  {!transition.can_transition && (
                    <div className="text-xs text-red-600">
                      Cannot transition
                    </div>
                  )}
                </div>
              </div>
            ))}
          </div>
          {errors.status && (
            <p className="text-red-600 text-sm mt-1">{errors.status}</p>
          )}
        </div>

        {/* Status-specific fields */}
        {selectedStatus && selectedTransition && (
          <div className="space-y-4 border-t pt-4">
            <h4 className="font-medium text-gray-900">Additional Information</h4>
            
            {/* Completion fields */}
            {selectedStatus === 'completed' && (
              <div className="space-y-4">
                <div className="grid grid-cols-2 gap-4">
                  <SAPInput
                    label="Completion Date"
                    type="date"
                    value={formData.actual_completion_date || ''}
                    onChange={(e) => handleInputChange('actual_completion_date', e.target.value)}
                    disabled={isSubmitting || loading}
                    error={errors.actual_completion_date}
                    required
                  />
                  <SAPInput
                    label="Actual Cost (KES)"
                    type="number"
                    step="0.01"
                    min="0"
                    value={formData.actual_cost || ''}
                    onChange={(e) => handleInputChange('actual_cost', parseFloat(e.target.value) || undefined)}
                    disabled={isSubmitting || loading}
                    error={errors.actual_cost}
                    placeholder={workOrder.estimated_cost ? formatCurrency(workOrder.estimated_cost) : 'Enter actual cost'}
                  />
                </div>
                
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-2">
                    Quality Rating <span className="text-red-500">*</span>
                  </label>
                  <div className="flex gap-2">
                    {[1, 2, 3, 4, 5].map((rating) => (
                      <button
                        key={rating}
                        type="button"
                        onClick={() => handleInputChange('quality_rating', rating)}
                        disabled={isSubmitting || loading}
                        className={`flex items-center gap-1 px-3 py-2 rounded-md border transition-colors ${
                          formData.quality_rating === rating
                            ? 'border-blue-500 bg-blue-50 text-blue-700'
                            : 'border-gray-200 hover:border-gray-300'
                        }`}
                      >
                        <Star 
                          size={16} 
                          className={formData.quality_rating === rating ? 'fill-current' : ''} 
                        />
                        <span className="text-sm">{rating}</span>
                      </button>
                    ))}
                  </div>
                  {formData.quality_rating && (
                    <p className="text-xs text-gray-500 mt-1">
                      {getQualityRatingLabel(formData.quality_rating)}
                    </p>
                  )}
                  {errors.quality_rating && (
                    <p className="text-red-600 text-sm mt-1">{errors.quality_rating}</p>
                  )}
                </div>

                <SAPTextarea
                  label="Completion Notes"
                  placeholder="Describe the work completed, any observations, or recommendations..."
                  value={formData.completion_notes || ''}
                  onChange={(e) => handleInputChange('completion_notes', e.target.value)}
                  rows={3}
                  disabled={isSubmitting || loading}
                  error={errors.completion_notes}
                />

                <SAPTextarea
                  label="Issues Encountered (Optional)"
                  placeholder="Describe any issues or challenges encountered during the work..."
                  value={formData.issues_encountered || ''}
                  onChange={(e) => handleInputChange('issues_encountered', e.target.value)}
                  rows={2}
                  disabled={isSubmitting || loading}
                  error={errors.issues_encountered}
                />
              </div>
            )}

            {/* Cancellation fields */}
            {selectedStatus === 'cancelled' && (
              <SAPTextarea
                label="Cancellation Reason"
                placeholder="Explain why this work order is being cancelled..."
                value={formData.cancellation_reason || ''}
                onChange={(e) => handleInputChange('cancellation_reason', e.target.value)}
                rows={3}
                disabled={isSubmitting || loading}
                error={errors.cancellation_reason}
                required
              />
            )}

            {/* Hold fields */}
            {selectedStatus === 'on_hold' && (
              <SAPTextarea
                label="Reason for Hold"
                placeholder="Explain why this work order is being put on hold..."
                value={formData.hold_reason || ''}
                onChange={(e) => handleInputChange('hold_reason', e.target.value)}
                rows={3}
                disabled={isSubmitting || loading}
                error={errors.hold_reason}
                required
              />
            )}

            {/* Resume fields */}
            {selectedStatus === 'in_progress' && workOrder.status === 'on_hold' && (
              <SAPTextarea
                label="Reason for Resuming"
                placeholder="Explain why this work order is being resumed..."
                value={formData.resume_reason || ''}
                onChange={(e) => handleInputChange('resume_reason', e.target.value)}
                rows={2}
                disabled={isSubmitting || loading}
                error={errors.resume_reason}
                required
              />
            )}

            {/* Overdue explanation */}
            {workOrder.is_overdue && selectedTransition.business_rules.includes('overdue_explanation_required') && (
              <SAPTextarea
                label="Overdue Explanation"
                placeholder="Explain the reason for the delay and any corrective actions taken..."
                value={formData.overdue_explanation || ''}
                onChange={(e) => handleInputChange('overdue_explanation', e.target.value)}
                rows={3}
                disabled={isSubmitting || loading}
                error={errors.overdue_explanation}
                required
              />
            )}

            {/* Confirmation checkbox for critical actions */}
            {selectedTransition.validation_requirements.includes('user_confirmation') && (
              <div className="flex items-start gap-3 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                <input
                  type="checkbox"
                  id="confirmation"
                  checked={formData.confirmed || false}
                  onChange={(e) => handleInputChange('confirmed', e.target.checked)}
                  disabled={isSubmitting || loading}
                  className="mt-1"
                />
                <label htmlFor="confirmation" className="text-sm text-gray-700">
                  I confirm that I want to {selectedTransition.label.toLowerCase()} this work order.
                  {selectedStatus === 'completed' && ' This action will update the service provider\'s performance metrics.'}
                  {selectedStatus === 'cancelled' && ' This action cannot be easily undone.'}
                </label>
                {errors.confirmed && (
                  <p className="text-red-600 text-sm mt-1">{errors.confirmed}</p>
                )}
              </div>
            )}
          </div>
        )}

        {/* Business rules warnings */}
        {selectedTransition && selectedTransition.business_rules.length > 0 && (
          <div className="bg-blue-50 border border-blue-200 rounded-lg p-3">
            <div className="flex items-start gap-2">
              <AlertTriangle className="text-blue-600 mt-0.5 flex-shrink-0" size={16} />
              <div className="text-sm">
                <p className="text-blue-800 font-medium mb-1">
                  Important Notes
                </p>
                <ul className="text-blue-700 space-y-1">
                  {selectedTransition.business_rules.includes('completion_documents_required') && (
                    <li>• Completion documents may be required</li>
                  )}
                  {selectedTransition.business_rules.includes('quality_rating_required') && (
                    <li>• Quality rating is required for completion</li>
                  )}
                  {selectedTransition.business_rules.includes('overdue_explanation_required') && workOrder.is_overdue && (
                    <li>• Explanation required for overdue work order</li>
                  )}
                </ul>
              </div>
            </div>
          </div>
        )}
      </div>
    </SAPModal>
  );
}

export default StatusUpdateModal;