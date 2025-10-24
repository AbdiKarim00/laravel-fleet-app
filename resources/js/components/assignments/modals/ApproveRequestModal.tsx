import React from 'react';
import { SAPModal, SAPForm, SAPTextareaField, SAPButton } from '@/components/sap';
import { UserCheck } from 'lucide-react';

interface ApproveRequestModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSubmit: (data: { notes: string; auto_create_assignment: boolean }) => void;
  loading?: boolean;
  initialData?: {
    notes?: string;
    auto_create_assignment?: boolean;
  };
  errors?: {
    notes?: string;
  };
}

export function ApproveRequestModal({
  isOpen,
  onClose,
  onSubmit,
  loading = false,
  initialData = {},
  errors = {}
}: ApproveRequestModalProps) {
  const [notes, setNotes] = React.useState(initialData.notes || '');
  const [autoCreateAssignment, setAutoCreateAssignment] = React.useState(
    initialData.auto_create_assignment || false
  );

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    onSubmit({
      notes,
      auto_create_assignment: autoCreateAssignment
    });
  };

  const handleReset = () => {
    setNotes(initialData.notes || '');
    setAutoCreateAssignment(initialData.auto_create_assignment || false);
  };

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={() => {
        handleReset();
        onClose();
      }}
      title="Approve Request"
      variant="success"
      icon={<UserCheck size={20} />}
      scrollable={true}
    >
      <div style={{ padding: 'var(--sap-space-lg)' }}>
        <p style={{ marginBottom: 'var(--sap-space-lg)', color: 'var(--auth-gray-600)' }}>
          Approve this assignment request
        </p>
        
        <SAPForm onSubmit={handleSubmit}>
          <SAPTextareaField
            label="Approval Notes"
            name="notes"
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            placeholder="Optional notes about the approval..."
            rows={4}
            error={errors.notes}
          />
          
          <div style={{ marginTop: 'var(--sap-space-md)' }}>
            <label style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
              <input
                type="checkbox"
                checked={autoCreateAssignment}
                onChange={(e) => setAutoCreateAssignment(e.target.checked)}
              />
              Auto-create assignment
            </label>
          </div>

          <div style={{ display: 'flex', gap: 'var(--sap-space-md)', marginTop: 'var(--sap-space-xl)' }}>
            <SAPButton
              type="submit"
              variant="primary"
              loading={loading}
              icon={<UserCheck size={16} />}
              fullWidth
            >
              Approve Request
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

export default ApproveRequestModal;