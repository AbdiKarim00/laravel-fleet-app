import React from 'react';
import { SAPButton } from '@/components/sap';
import { AlertTriangle, Archive, X } from 'lucide-react';

interface ArchiveConfirmationModalProps {
  isOpen: boolean;
  onClose: () => void;
  onConfirm: () => void;
  title: string;
  message: string;
  itemName: string;
  isLoading?: boolean;
}

export default function ArchiveConfirmationModal({
  isOpen,
  onClose,
  onConfirm,
  title,
  message,
  itemName,
  isLoading = false,
}: ArchiveConfirmationModalProps) {
  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
      <div className="bg-white rounded-lg max-w-md w-full">
        <div className="flex items-center justify-between p-4 border-b">
          <div className="flex items-center gap-2">
            <AlertTriangle size={20} className="text-orange-600" />
            <h2 className="text-lg font-semibold">{title}</h2>
          </div>
          <button
            onClick={onClose}
            disabled={isLoading}
            className="text-gray-400 hover:text-gray-600 disabled:opacity-50"
          >
            <X size={20} />
          </button>
        </div>

        <div className="p-4">
          <div className="flex items-start gap-3">
            <Archive size={24} className="text-orange-600 mt-1 flex-shrink-0" />
            <div>
              <p className="text-gray-900 mb-2">{message}</p>
              <div className="bg-orange-50 border border-orange-200 rounded-lg p-3">
                <p className="text-sm text-orange-800">
                  <strong>Note:</strong> This action will archive "{itemName}" but not permanently delete it. 
                  The item can be restored later if needed.
                </p>
              </div>
            </div>
          </div>
        </div>

        <div className="flex gap-2 p-4 border-t">
          <SAPButton
            variant="secondary"
            onClick={onClose}
            disabled={isLoading}
            className="flex-1"
          >
            Cancel
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={onConfirm}
            disabled={isLoading}
            icon={<Archive size={16} />}
            className="flex-1 bg-orange-600 hover:bg-orange-700"
          >
            {isLoading ? 'Archiving...' : 'Archive Item'}
          </SAPButton>
        </div>
      </div>
    </div>
  );
}