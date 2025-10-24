import React from 'react';
import { SAPModal, SAPForm, SAPInputField, SAPTextareaField, SAPButton } from '@/components/sap';
import { UserX } from 'lucide-react';

interface RejectRequestModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSubmit: (data: { reason: string; notes: string }) => void;
  loading?: boolean;
  initialData?: {
    reason?: string;
    notes?: string;
  };
  errors?: {
    reason?: string;
    notes?: string;
  };
}

export function RejectRequestModal({
  isOpen,
  onClose,
  onSubmit,
  loading = false,
  initialData = {},
  errors = {}
}: RejectRequestModalProps) {
  const [reason, setReason] = React.useState(initialData.reason || '');
  const [notes, setNotes] = React.useState(initialData.notes || '');

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    onSubmit({ reason, notes });
  };

  const handleReset = () => {
    setReason(initialData.reason || '');
    setNotes(initialData.notes || '');
  };

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={() => {
        handleReset();
        onClose();
      }}
      title="Reject Request"
      variant="destructive"
      icon={<UserX size={20} />}
      scrollable={true}
    >
      <div style={{ padding: 'var(--sap-space-lg)' }}>
        <p style={{ marginBottom: 'var(--sap-space-lg)', color: 'var(--auth-gray-600)' }}>
          Reject this assignment request
        </p>
        
        <SAPForm onSubmit={handleSubmit}>
          <SAPInputField
            label="Rejection Reason"
            name="reason"
            value={reason}
            onChange={(e) => setReason(e.target.value)}
            placeholder="Brief reason for rejection..."
            required
            error={errors.reason}
          />

          <SAPTextareaField
            label="Additional Notes"
            name="notes"
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            placeholder="Optional additional explanation..."
            rows={4}
            error={errors.notes}
          />

          <div style={{ display: 'flex', gap: 'var(--sap-space-md)', marginTop: 'var(--sap-space-xl)' }}>
            <SAPButton
              type="submit"
              variant="secondary"
              loading={loading}
              icon={<UserX size={16} />}
              fullWidth
            >
              Reject Request
            </SAPButton>
            
            <SAPButton
              variant="secondary"
              onClick={() => {
                handleReset();
                onClose();
              }}
              fullWidth
            >
              Cancel
            </SAPButton>
          </div>
        </SAPForm>
      </div>
    </SAPModal>
  );
}

export default RejectRequestModal;