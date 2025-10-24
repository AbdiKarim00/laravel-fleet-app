import React, { useState } from 'react';
import { CheckCircle } from 'lucide-react';
import SAPModal from '../sap/SAPModal';
import SAPButton from '../sap/SAPButton';
import SAPTextarea from '../sap/SAPTextarea';
import SAPAlert from '../sap/SAPAlert';
import { AccessRequest, ApprovalData, FormErrors } from '../../types/AccessRequestTypes';

interface AccessRequestApprovalModalProps {
  isOpen: boolean;
  onClose: () => void;
  request: AccessRequest;
  onApprove: (data: ApprovalData) => Promise<void>;
  loading?: boolean;
}

interface FormData {
  adminNotes: string;
}

export function AccessRequestApprovalModal({
  isOpen,
  onClose,
  request,
  onApprove,
  loading = false
}: AccessRequestApprovalModalProps) {
  const [formData, setFormData] = useState<FormData>({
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
    
    // Admin notes are optional for approval, so no validation needed
    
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
      await onApprove({
        adminNotes: formData.adminNotes.trim() || undefined
      });
      
      // Reset form on successful submission
      setFormData({ adminNotes: '' });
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
          adminNotes: validationErrors.admin_notes?.[0],
          validation: error.response?.data?.message || 'Validation failed'
        });
      } else if (error.status === 403 || error.response?.status === 403) {
        setErrors({
          general: 'You do not have permission to approve this request.'
        });
      } else if (error.status === 404 || error.response?.status === 404) {
        setErrors({
          general: 'Request not found. It may have already been processed.'
        });
      } else {
        setErrors({
          general: error.message || error.response?.data?.message || 'Failed to approve request. Please try again.'
        });
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleClose = () => {
    if (!isSubmitting && !loading) {
      setFormData({ adminNotes: '' });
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
        actionType="approve"
        onClick={handleSubmit}
        loading={isSubmitting}
        disabled={loading}
        icon={!isSubmitting ? <CheckCircle size={16} /> : undefined}
      >
        Approve Request
      </SAPButton>
    </div>
  );

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={handleClose}
      title="Approve Access Request"
      subtitle={`Approve access request for ${request.name}`}
      variant="success"
      size="md"
      actions={modalActions}
      loading={loading}
      closeOnOverlayClick={!isSubmitting && !loading}
      closeOnEscape={!isSubmitting && !loading}
    >
      <div className="space-y-4">
        {/* Error Alerts */}
        {errors.general && (
          <SAPAlert variant="error" title="Approval Failed">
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

        {/* Admin Notes Field */}
        <div>
          <SAPTextarea
            label="Admin Notes (Optional)"
            placeholder="Add any notes about this approval..."
            value={formData.adminNotes}
            onChange={(e) => handleInputChange('adminNotes', e.target.value)}
            rows={3}
            disabled={isSubmitting || loading}
            error={errors.adminNotes}
          />
          <p className="text-xs text-gray-500 mt-1">
            These notes will be included in the approval notification sent to the requester.
          </p>
        </div>

        {/* Confirmation Message */}
        <div className="bg-green-50 border border-green-200 rounded-lg p-3">
          <div className="flex items-start">
            <CheckCircle className="text-green-600 mt-0.5 mr-2 flex-shrink-0" size={16} />
            <div className="text-sm">
              <p className="text-green-800 font-medium">
                This will approve the access request
              </p>
              <p className="text-green-700 mt-1">
                The requester will be notified via email and can begin using their new access permissions.
              </p>
            </div>
          </div>
        </div>
      </div>
    </SAPModal>
  );
}

export default AccessRequestApprovalModal;