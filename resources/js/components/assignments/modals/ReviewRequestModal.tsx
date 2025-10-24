import React from 'react';
import { SAPModal, SAPForm, SAPTextareaField, SAPButton } from '@/components/sap';
import { FileText } from 'lucide-react';

interface ReviewRequestModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSubmit: (data: { notes: string }) => void;
  loading?: boolean;
  initialData?: {
    notes?: string;
  };
  errors?: {
    notes?: string;
  };
}

export function ReviewRequestModal({
  isOpen,
  onClose,
  onSubmit,
  loading = false,
  initialData = {},
  errors = {}
}: ReviewRequestModalProps) {
  const [notes, setNotes] = React.useState(initialData.notes || '');

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    onSubmit({ notes });
  };

  const handleReset = () => {
    setNotes(initialData.notes || '');
  };

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={() => {
        handleReset();
        onClose();
      }}
      title="Mark for Review"
      variant="warning"
      icon={<FileText size={20} />}
      scrollable={true}
    >
      <div style={{ padding: 'var(--sap-space-lg)' }}>
        <p style={{ marginBottom: 'var(--sap-space-lg)', color: 'var(--auth-gray-600)' }}>
          Request additional information
        </p>
        
        <SAPForm onSubmit={handleSubmit}>
          <SAPTextareaField
            label="Review Notes"
            name="notes"
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            placeholder="Explain what additional information is needed..."
            rows={5}
            required
            error={errors.notes}
          />

          <div style={{ display: 'flex', gap: 'var(--sap-space-md)', marginTop: 'var(--sap-space-xl)' }}>
            <SAPButton
              type="submit"
              variant="secondary"
              loading={loading}
              icon={<FileText size={16} />}
              fullWidth
            >
              Mark for Review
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

export default ReviewRequestModal;