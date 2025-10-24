import React from 'react';
import { Archive, AlertTriangle, X } from 'lucide-react';

interface SAPArchiveConfirmationModalProps {
  isOpen: boolean;
  onClose: () => void;
  onConfirm: () => void;
  title?: string;
  message?: string;
  itemName?: string;
  itemType?: string;
  isLoading?: boolean;
}

export function SAPArchiveConfirmationModal({
  isOpen,
  onClose,
  onConfirm,
  title,
  message,
  itemName,
  itemType = 'item',
  isLoading = false
}: SAPArchiveConfirmationModalProps) {
  if (!isOpen) return null;

  const defaultTitle = title || `Archive ${itemType}?`;
  const defaultMessage = message || `Are you sure you want to archive this ${itemType}? This action will move it to the archive where it can be restored later if needed.`;

  return (
    <div className="sap-modal-overlay">
      <div className="sap-modal sap-modal-md">
        <div className="sap-modal-header">
          <div className="sap-modal-header-content">
            <div className="sap-modal-header-title-row">
              <div className="sap-modal-header-icon">
                <Archive size={20} />
              </div>
              <div>
                <h3 className="sap-modal-title">{defaultTitle}</h3>
              </div>
            </div>
          </div>
          <button
            onClick={onClose}
            className="sap-modal-close"
            disabled={isLoading}
          >
            <X size={16} />
          </button>
        </div>

        <div className="sap-modal-content">
          <div className="sap-archive-warning">
            <AlertTriangle size={16} className="text-amber-500" />
            <span>This {itemType} will be archived, not permanently deleted</span>
          </div>
          
          <p className="sap-modal-message">
            {defaultMessage}
          </p>

          {itemName && (
            <div className="sap-archive-item-info">
              <strong>Item:</strong> {itemName}
            </div>
          )}

          <div className="sap-archive-info">
            <h4>What happens when you archive:</h4>
            <ul>
              <li>The {itemType} will be moved to the archive</li>
              <li>It will no longer appear in active lists</li>
              <li>It can be restored later if needed</li>
              <li>All related data is preserved</li>
            </ul>
          </div>
        </div>

        <div className="sap-modal-actions">
          <button
            onClick={onClose}
            className="sap-btn sap-btn-secondary"
            disabled={isLoading}
          >
            Cancel
          </button>
          <button
            onClick={onConfirm}
            className="sap-btn sap-btn-warning"
            disabled={isLoading}
          >
            {isLoading ? (
              <>
                <div className="sap-spinner" />
                Archiving...
              </>
            ) : (
              <>
                <Archive size={16} />
                Archive {itemType}
              </>
            )}
          </button>
        </div>
      </div>
    </div>
  );
}

export default SAPArchiveConfirmationModal;