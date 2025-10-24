import React, { useState } from 'react';
import { AlertTriangle } from 'lucide-react';
import SAPModal from '../sap/SAPModal';
import SAPButton from '../sap/SAPButton';
import SAPTextarea from '../sap/SAPTextarea';
import SAPAlert from '../sap/SAPAlert';
import { AccessRequest, RejectionData, FormErrors } from '../../types/AccessRequestTypes';

interface AccessRequestRejectionModalProps {
  isOpen: boolean;
  onClose: () => void;
  request: AccessRequest;
  onReject: (data: RejectionData) => Promise<void>;
  loading?: boolean;
}

interface FormData {
  rejectionReason: string;
  adminNotes: string;
}

export function AccessRequestRejectionModal({
  isOpen,
  onClose,
  request,
  onReject,
  loading = false
}: AccessRequestRejectionModalProps) {
  const [formData, setFormData] = useState<FormData>({
    rejectionReason: '',
    adminNotes: ''
  });
  
  const [errors, setErrors] = useState<FormErrors>({});
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleInputChange = (field: keyof FormData, value: string) => {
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
    
    // Rejection reason is required
    if (!formData.rejectionReason.trim()) {
      newErrors.rejectionReason = 'Rejection reason is required';
    } else if (formData.rejectionReason.trim().length < 10) {
      newErrors.rejectionReason = 'Rejection reason must be at least 10 characters';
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
      await onReject({
        rejectionReason: formData.rejectionReason.trim(),
        adminNotes: formData.adminNotes.trim() || undefined
      });
      
      // Reset form on successful submission
      setFormData({ rejectionReason: '', adminNotes: '' });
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
        setErrors({
          rejectionReason: validationErrors.rejection_reason?.[0],
          adminNotes: validationErrors.admin_notes?.[0],
          validation: error.response?.data?.message || 'Validation failed'
        });
      } else if (error.status === 403 || error.response?.status === 403) {
        setErrors({
          general: 'You do not have permission to reject this request.'
        });
      } else if (error.status === 404 || error.response?.status === 404) {
        setErrors({
          general: 'Request not found. It may have already been processed.'
        });
      } else {
        setErrors({
          general: error.message || error.response?.data?.message || 'Failed to reject request. Please try again.'
        });
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleClose = () => {
    if (!isSubmitting && !loading) {
      setFormData({ rejectionReason: '', adminNotes: '' });
      setErrors({});
      onClose();
    }
  };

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
        actionType="reject"
        onClick={handleSubmit}
        loading={isSubmitting}
        disabled={loading}
        icon={!isSubmitting ? <AlertTriangle size={16} /> : undefined}
      >
        Reject Request
      </SAPButton>
    </div>
  );

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={handleClose}
      title="Reject Access Request"
      subtitle={`Reject access request for ${request.name}`}
      variant="destructive"
      size="md"
      actions={modalActions}
      loading={loading}
      closeOnOverlayClick={!isSubmitting && !loading}
      closeOnEscape={!isSubmitting && !loading}
    >
      <div className="space-y-4">
        {/* Error Alerts */}
        {errors.general && (
          <SAPAlert variant="error" title="Rejection Failed">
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

        {/* Request Details */}
        <div className="bg-gray-50 p-4 rounded-lg border">
          <h4 className="font-medium text-gray-900 mb-3">Request Details</h4>
          <div className="grid grid-cols-1 gap-2 text-sm">
            <div>
              <span className="font-medium text-gray-700">Requester:</span>
              <span className="ml-2 text-gray-900">{request.name}</span>
            </div>
            <div>
              <span className="font-medium text-gray-700">Email:</span>
              <span className="ml-2 text-gray-900">{request.email}</span>
            </div>
            <div>
              <span className="font-medium text-gray-700">Requested Role:</span>
              <span className="ml-2 text-gray-900">{request.requested_role}</span>
            </div>
            <div>
              <span className="font-medium text-gray-700">Reason:</span>
              <span className="ml-2 text-gray-900">{request.reason}</span>
            </div>
            <div>
              <span className="font-medium text-gray-700">Submitted:</span>
              <span className="ml-2 text-gray-900">
                {new Date(request.created_at).toLocaleDateString()}
              </span>
            </div>
          </div>
        </div>

        {/* Rejection Reason Field - Required */}
        <div>
          <SAPTextarea
            label="Rejection Reason"
            placeholder="Please provide a clear reason for rejecting this request..."
            value={formData.rejectionReason}
            onChange={(e) => handleInputChange('rejectionReason', e.target.value)}
            rows={3}
            required
            disabled={isSubmitting || loading}
            error={errors.rejectionReason}
          />
          <p className="text-xs text-gray-500 mt-1">
            This reason will be included in the rejection notification sent to the requester.
          </p>
        </div>

        {/* Admin Notes Field - Optional */}
        <div>
          <SAPTextarea
            label="Admin Notes (Optional)"
            placeholder="Add any internal notes about this rejection..."
            value={formData.adminNotes}
            onChange={(e) => handleInputChange('adminNotes', e.target.value)}
            rows={2}
            disabled={isSubmitting || loading}
            error={errors.adminNotes}
          />
          <p className="text-xs text-gray-500 mt-1">
            Internal notes for administrative purposes (not sent to requester).
          </p>
        </div>

        {/* Warning Message */}
        <div className="bg-red-50 border border-red-200 rounded-lg p-3">
          <div className="flex items-start">
            <AlertTriangle className="text-red-600 mt-0.5 mr-2 flex-shrink-0" size={16} />
            <div className="text-sm">
              <p className="text-red-800 font-medium">
                This will permanently reject the access request
              </p>
              <p className="text-red-700 mt-1">
                The requester will be notified via email with the rejection reason. This action cannot be undone.
              </p>
            </div>
          </div>
        </div>
      </div>
    </SAPModal>
  );
}

export default AccessRequestRejectionModal;