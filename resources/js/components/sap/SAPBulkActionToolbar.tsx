import React, { useState } from 'react';
import { Check, X, AlertTriangle, Trash2, Edit, Download, Upload, MoreHorizontal } from 'lucide-react';
import SAPButton from './SAPButton';
import SAPModal from './SAPModal';

interface BulkAction {
  id: string;
  label: string;
  icon?: React.ReactNode;
  variant?: 'primary' | 'secondary' | 'danger' | 'warning';
  requiresConfirmation?: boolean;
  confirmationTitle?: string;
  confirmationMessage?: string;
  disabled?: boolean;
}

interface SAPBulkActionToolbarProps {
  selectedItems: any[];
  availableActions: BulkAction[];
  onActionExecute: (action: BulkAction, items: any[]) => void;
  onClearSelection: () => void;
  className?: string;
  maxVisibleActions?: number;
  loading?: boolean;
  disabled?: boolean;
}

const DEFAULT_ACTIONS: BulkAction[] = [
  {
    id: 'approve',
    label: 'Approve',
    icon: <Check size={16} />,
    variant: 'primary',
    requiresConfirmation: true,
    confirmationTitle: 'Approve Selected Items',
    confirmationMessage: 'Are you sure you want to approve the selected items?'
  },
  {
    id: 'reject',
    label: 'Reject',
    icon: <X size={16} />,
    variant: 'danger',
    requiresConfirmation: true,
    confirmationTitle: 'Reject Selected Items',
    confirmationMessage: 'Are you sure you want to reject the selected items?'
  },
  {
    id: 'delete',
    label: 'Delete',
    icon: <Trash2 size={16} />,
    variant: 'danger',
    requiresConfirmation: true,
    confirmationTitle: 'Delete Selected Items',
    confirmationMessage: 'This action cannot be undone. Are you sure you want to delete the selected items?'
  },
  {
    id: 'edit',
    label: 'Edit',
    icon: <Edit size={16} />,
    variant: 'secondary'
  },
  {
    id: 'export',
    label: 'Export',
    icon: <Download size={16} />,
    variant: 'secondary'
  },
  {
    id: 'import',
    label: 'Import',
    icon: <Upload size={16} />,
    variant: 'secondary'
  }
];

export default function SAPBulkActionToolbar({
  selectedItems,
  availableActions = DEFAULT_ACTIONS,
  onActionExecute,
  onClearSelection,
  className = '',
  maxVisibleActions = 4,
  loading = false,
  disabled = false
}: SAPBulkActionToolbarProps) {
  const [confirmationModal, setConfirmationModal] = useState<{
    isOpen: boolean;
    action?: BulkAction;
  }>({ isOpen: false });

  const selectedCount = selectedItems.length;
  const isVisible = selectedCount > 0;

  const handleActionClick = (action: BulkAction) => {
    if (action.disabled || disabled || loading) return;

    if (action.requiresConfirmation) {
      setConfirmationModal({
        isOpen: true,
        action
      });
    } else {
      onActionExecute(action, selectedItems);
    }
  };

  const handleConfirmAction = () => {
    if (confirmationModal.action) {
      onActionExecute(confirmationModal.action, selectedItems);
    }
    setConfirmationModal({ isOpen: false });
  };

  const handleCancelConfirmation = () => {
    setConfirmationModal({ isOpen: false });
  };

  const getButtonVariant = (actionVariant?: string) => {
    switch (actionVariant) {
      case 'danger':
        return 'secondary'; // We'll style danger actions with custom colors
      case 'warning':
        return 'secondary';
      case 'primary':
        return 'primary';
      default:
        return 'secondary';
    }
  };

  const getButtonStyle = (actionVariant?: string) => {
    const baseStyle: React.CSSProperties = {};
    
    switch (actionVariant) {
      case 'danger':
        return {
          ...baseStyle,
          color: 'var(--auth-error)',
          borderColor: 'var(--auth-error)',
          backgroundColor: 'transparent'
        };
      case 'warning':
        return {
          ...baseStyle,
          color: 'var(--auth-warning)',
          borderColor: 'var(--auth-warning)',
          backgroundColor: 'transparent'
        };
      default:
        return baseStyle;
    }
  };

  // Split actions into visible and overflow
  const visibleActions = availableActions.slice(0, maxVisibleActions);
  const overflowActions = availableActions.slice(maxVisibleActions);

  if (!isVisible) {
    return null;
  }

  return (
    <>
      <div
        className={`sap-bulk-action-toolbar ${className}`}
        style={{
          position: 'fixed',
          bottom: 'var(--sap-space-lg)',
          left: '50%',
          transform: 'translateX(-50%)',
          zIndex: 1000,
          backgroundColor: 'var(--sap-background-color)',
          border: '1px solid var(--sap-border-color)',
          borderRadius: 'var(--sap-border-radius-medium)',
          boxShadow: 'var(--sap-elevation-3)',
          padding: 'var(--sap-space-md)',
          display: 'flex',
          alignItems: 'center',
          gap: 'var(--sap-space-md)',
          minWidth: '320px',
          maxWidth: '90vw'
        }}
      >
        {/* Selection Info */}
        <div
          className="sap-bulk-selection-info"
          style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)',
            paddingRight: 'var(--sap-space-md)',
            borderRight: '1px solid var(--sap-border-color)'
          }}
        >
          <div
            style={{
              width: '20px',
              height: '20px',
              borderRadius: '50%',
              backgroundColor: 'var(--brand-primary)',
              color: 'white',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              fontSize: 'var(--sap-font-caption)',
              fontWeight: '600'
            }}
          >
            {selectedCount}
          </div>
          <span
            style={{
              fontSize: 'var(--sap-font-body)',
              fontWeight: '600',
              color: 'var(--auth-gray-900)'
            }}
          >
            {selectedCount} item{selectedCount !== 1 ? 's' : ''} selected
          </span>
        </div>

        {/* Actions */}
        <div
          className="sap-bulk-actions"
          style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)',
            flex: 1
          }}
        >
          {/* Visible Actions */}
          {visibleActions.map((action) => (
            <SAPButton
              key={action.id}
              variant={getButtonVariant(action.variant)}
              size="sm"
              onClick={() => handleActionClick(action)}
              disabled={action.disabled || disabled || loading}
              loading={loading}
              icon={action.icon}
              style={getButtonStyle(action.variant)}
            >
              {action.label}
            </SAPButton>
          ))}

          {/* Overflow Menu */}
          {overflowActions.length > 0 && (
            <div className="sap-bulk-overflow" style={{ position: 'relative' }}>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<MoreHorizontal size={16} />}
                disabled={disabled || loading}
                onClick={() => {
                  // This would typically open a dropdown menu
                  // For now, we'll just show the first overflow action
                  if (overflowActions[0]) {
                    handleActionClick(overflowActions[0]);
                  }
                }}
              >
                More
              </SAPButton>
            </div>
          )}
        </div>

        {/* Clear Selection */}
        <div
          className="sap-bulk-clear"
          style={{
            paddingLeft: 'var(--sap-space-md)',
            borderLeft: '1px solid var(--sap-border-color)'
          }}
        >
          <SAPButton
            variant="ghost"
            size="sm"
            onClick={onClearSelection}
            disabled={disabled || loading}
            icon={<X size={16} />}
          >
            Clear
          </SAPButton>
        </div>
      </div>

      {/* Confirmation Modal */}
      <SAPModal
        isOpen={confirmationModal.isOpen}
        onClose={handleCancelConfirmation}
        title={confirmationModal.action?.confirmationTitle || 'Confirm Action'}
        size="sm"
      >
        <div style={{ padding: 'var(--sap-space-lg)' }}>
          {/* Warning Icon */}
          <div
            style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-md)',
              marginBottom: 'var(--sap-space-lg)'
            }}
          >
            <div
              style={{
                width: '48px',
                height: '48px',
                borderRadius: '50%',
                backgroundColor: confirmationModal.action?.variant === 'danger' 
                  ? 'rgba(239, 68, 68, 0.1)' 
                  : 'rgba(217, 119, 6, 0.1)',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                color: confirmationModal.action?.variant === 'danger' 
                  ? 'var(--auth-error)' 
                  : 'var(--auth-warning)'
              }}
            >
              <AlertTriangle size={24} />
            </div>
            <div>
              <div
                style={{
                  fontSize: 'var(--sap-font-header-4)',
                  fontWeight: '600',
                  color: 'var(--auth-gray-900)',
                  marginBottom: 'var(--sap-space-xs)'
                }}
              >
                {confirmationModal.action?.confirmationTitle}
              </div>
              <div
                style={{
                  fontSize: 'var(--sap-font-body)',
                  color: 'var(--auth-gray-600)'
                }}
              >
                {confirmationModal.action?.confirmationMessage}
              </div>
            </div>
          </div>

          {/* Selected Items Summary */}
          <div
            style={{
              backgroundColor: 'var(--auth-gray-50)',
              borderRadius: 'var(--sap-border-radius)',
              padding: 'var(--sap-space-md)',
              marginBottom: 'var(--sap-space-lg)'
            }}
          >
            <div
              style={{
                fontSize: 'var(--sap-font-caption)',
                fontWeight: '600',
                color: 'var(--auth-gray-700)',
                marginBottom: 'var(--sap-space-xs)',
                textTransform: 'uppercase',
                letterSpacing: '0.5px'
              }}
            >
              Affected Items
            </div>
            <div
              style={{
                fontSize: 'var(--sap-font-body)',
                color: 'var(--auth-gray-900)'
              }}
            >
              {selectedCount} item{selectedCount !== 1 ? 's' : ''} will be affected by this action
            </div>
          </div>

          {/* Action Buttons */}
          <div
            style={{
              display: 'flex',
              justifyContent: 'flex-end',
              gap: 'var(--sap-space-sm)'
            }}
          >
            <SAPButton
              variant="ghost"
              onClick={handleCancelConfirmation}
            >
              Cancel
            </SAPButton>
            <SAPButton
              variant={confirmationModal.action?.variant === 'danger' ? 'secondary' : 'primary'}
              onClick={handleConfirmAction}
              style={confirmationModal.action?.variant === 'danger' ? {
                backgroundColor: 'var(--auth-error)',
                borderColor: 'var(--auth-error)',
                color: 'white'
              } : undefined}
            >
              {confirmationModal.action?.label}
            </SAPButton>
          </div>
        </div>
      </SAPModal>
    </>
  );
}