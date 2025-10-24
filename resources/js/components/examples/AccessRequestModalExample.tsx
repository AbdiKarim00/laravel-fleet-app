import React, { useState } from 'react';
import { AccessRequestApprovalModal } from '../modals/AccessRequestApprovalModal';
import { AccessRequestRejectionModal } from '../modals/AccessRequestRejectionModal';
import SAPButton from '../sap/SAPButton';
import SAPAlert from '../sap/SAPAlert';
import { AccessRequest, ApprovalData, RejectionData } from '../../types/AccessRequestTypes';

// Example component demonstrating proper modal state management
export function AccessRequestModalExample() {
  const [approvalModalOpen, setApprovalModalOpen] = useState(false);
  const [rejectionModalOpen, setRejectionModalOpen] = useState(false);
  const [loading, setLoading] = useState(false);
  const [successMessage, setSuccessMessage] = useState<string>('');
  const [errorMessage, setErrorMessage] = useState<string>('');

  // Example access request data
  const exampleRequest: AccessRequest = {
    id: 1,
    name: 'John Doe',
    email: 'john.doe@example.com',
    requested_role: 'Transport Officer',
    reason: 'Need access to manage vehicle assignments for the new project',
    status: 'pending',
    created_at: new Date().toISOString(),
    updated_at: new Date().toISOString(),
  };

  // Simulate API call for approval
  const handleApprove = async (data: ApprovalData): Promise<void> => {
    setLoading(true);
    setErrorMessage('');
    
    try {
      // Simulate API delay
      await new Promise(resolve => setTimeout(resolve, 1500));
      
      // Simulate random success/failure for demo
      if (Math.random() > 0.3) {
        console.log('Approving request with data:', data);
        setSuccessMessage(`Request approved successfully${data.adminNotes ? ' with admin notes' : ''}`);
      } else {
        throw new Error('Simulated approval failure');
      }
    } catch (error: any) {
      throw error; // Let modal handle the error
    } finally {
      setLoading(false);
    }
  };

  // Simulate API call for rejection
  const handleReject = async (data: RejectionData): Promise<void> => {
    setLoading(true);
    setErrorMessage('');
    
    try {
      // Simulate API delay
      await new Promise(resolve => setTimeout(resolve, 1500));
      
      // Simulate random success/failure for demo
      if (Math.random() > 0.3) {
        console.log('Rejecting request with data:', data);
        setSuccessMessage(`Request rejected successfully with reason: "${data.rejectionReason}"`);
      } else {
        throw new Error('Simulated rejection failure');
      }
    } catch (error: any) {
      throw error; // Let modal handle the error
    } finally {
      setLoading(false);
    }
  };

  const clearMessages = () => {
    setSuccessMessage('');
    setErrorMessage('');
  };

  return (
    <div className="p-6 max-w-2xl mx-auto">
      <h2 className="text-2xl font-bold mb-6">Access Request Modal Examples</h2>
      
      {/* Success/Error Messages */}
      {successMessage && (
        <SAPAlert 
          variant="success" 
          title="Success"
          dismissible
          onDismiss={() => setSuccessMessage('')}
          className="mb-4"
        >
          {successMessage}
        </SAPAlert>
      )}
      
      {errorMessage && (
        <SAPAlert 
          variant="error" 
          title="Error"
          dismissible
          onDismiss={() => setErrorMessage('')}
          className="mb-4"
        >
          {errorMessage}
        </SAPAlert>
      )}

      {/* Request Details */}
      <div className="bg-white border rounded-lg p-4 mb-6">
        <h3 className="font-semibold mb-3">Sample Access Request</h3>
        <div className="grid grid-cols-1 gap-2 text-sm">
          <div><strong>Name:</strong> {exampleRequest.name}</div>
          <div><strong>Email:</strong> {exampleRequest.email}</div>
          <div><strong>Requested Role:</strong> {exampleRequest.requested_role}</div>
          <div><strong>Reason:</strong> {exampleRequest.reason}</div>
          <div><strong>Status:</strong> <span className="capitalize">{exampleRequest.status}</span></div>
        </div>
      </div>

      {/* Action Buttons */}
      <div className="flex gap-4 mb-6">
        <SAPButton
          variant="primary"
          actionType="approve"
          onClick={() => {
            clearMessages();
            setApprovalModalOpen(true);
          }}
          disabled={loading}
        >
          Open Approval Modal
        </SAPButton>
        
        <SAPButton
          variant="primary"
          actionType="reject"
          onClick={() => {
            clearMessages();
            setRejectionModalOpen(true);
          }}
          disabled={loading}
        >
          Open Rejection Modal
        </SAPButton>
      </div>

      {/* Modal State Information */}
      <div className="bg-gray-50 p-4 rounded-lg">
        <h4 className="font-medium mb-2">Modal State Management Features:</h4>
        <ul className="text-sm space-y-1 text-gray-700">
          <li>• Comprehensive error handling (network, validation, permission errors)</li>
          <li>• Loading states during form submission</li>
          <li>• Form validation with real-time error clearing</li>
          <li>• Proper modal cleanup on close</li>
          <li>• Keyboard navigation support (Escape to close)</li>
          <li>• Overlay click handling with loading state consideration</li>
          <li>• SAP design system compliance</li>
          <li>• TypeScript type safety</li>
        </ul>
      </div>

      {/* Approval Modal */}
      <AccessRequestApprovalModal
        isOpen={approvalModalOpen}
        onClose={() => setApprovalModalOpen(false)}
        request={exampleRequest}
        onApprove={handleApprove}
        loading={loading}
      />

      {/* Rejection Modal */}
      <AccessRequestRejectionModal
        isOpen={rejectionModalOpen}
        onClose={() => setRejectionModalOpen(false)}
        request={exampleRequest}
        onReject={handleReject}
        loading={loading}
      />
    </div>
  );
}

export default AccessRequestModalExample;