import React from 'react';
import { AlertTriangle, User, Calendar, Shield } from 'lucide-react';
import { SAPModal, SAPButton } from '@/components/sap';

interface DeleteConfirmationModalProps {
  isOpen: boolean;
  onClose: () => void;
  onConfirm: () => void;
  user: {
    id: number;
    name: string;
    email: string;
    role: string;
    role_display_name?: string;
    last_login_at?: string;
    personal_number?: string;
  };
  isDeleting?: boolean;
}

export default function DeleteConfirmationModal({
  isOpen,
  onClose,
  onConfirm,
  user,
  isDeleting = false
}: DeleteConfirmationModalProps) {
  const formatLastLogin = (lastLogin?: string) => {
    if (!lastLogin) return 'Never';
    try {
      return new Date(lastLogin).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      });
    } catch {
      return 'Unknown';
    }
  };

  const getRoleDisplayName = (role: string) => {
    const roleNames: Record<string, string> = {
      system_admin: 'System Administrator',
      transport_officer: 'Transport Officer',
      operational_admin: 'Operational Admin',
      driver: 'Driver',
      employee: 'Employee'
    };
    return roleNames[role] || role;
  };

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={onClose}
      title="Delete User Account"
      size="md"
    >
      <div className="space-y-6">
        {/* Warning Header */}
        <div className="flex items-center space-x-3 p-4 bg-red-50 border border-red-200 rounded-lg">
          <AlertTriangle className="h-6 w-6 text-red-600 flex-shrink-0" />
          <div>
            <h3 className="text-sm font-medium text-red-800">
              Permanent Action Warning
            </h3>
            <p className="text-sm text-red-700 mt-1">
              This action will soft delete the user account. The user will be deactivated but data will be retained for audit purposes.
            </p>
          </div>
        </div>

        {/* User Details */}
        <div className="bg-gray-50 rounded-lg p-4 space-y-3">
          <h4 className="text-sm font-medium text-gray-900 mb-3">User Details</h4>
          
          <div className="grid grid-cols-1 gap-3">
            <div className="flex items-center space-x-3">
              <User className="h-4 w-4 text-gray-500" />
              <div>
                <span className="text-sm font-medium text-gray-900">{user.name}</span>
                <span className="text-sm text-gray-500 ml-2">({user.personal_number})</span>
              </div>
            </div>
            
            <div className="flex items-center space-x-3">
              <Shield className="h-4 w-4 text-gray-500" />
              <span className="text-sm text-gray-700">{getRoleDisplayName(user.role)}</span>
            </div>
            
            <div className="flex items-center space-x-3">
              <Calendar className="h-4 w-4 text-gray-500" />
              <span className="text-sm text-gray-700">
                Last login: {formatLastLogin(user.last_login_at)}
              </span>
            </div>
          </div>
        </div>

        {/* Consequences */}
        <div className="space-y-2">
          <h4 className="text-sm font-medium text-gray-900">What happens when you delete this user:</h4>
          <ul className="text-sm text-gray-600 space-y-1 ml-4">
            <li>• User account will be deactivated immediately</li>
            <li>• User will no longer be able to log in</li>
            <li>• All user data will be retained for audit purposes</li>
            <li>• Account can be restored by system administrators</li>
            <li>• Associated records and history will be preserved</li>
          </ul>
        </div>

        {/* Confirmation Input */}
        <div className="border-t pt-4">
          <p className="text-sm text-gray-700 mb-3">
            To confirm deletion, please type the user's name: <strong>{user.name}</strong>
          </p>
          <input
            type="text"
            placeholder={`Type "${user.name}" to confirm`}
            className="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500"
            id="delete-confirmation-input"
          />
        </div>

        {/* Action Buttons */}
        <div className="flex justify-end space-x-3 pt-4 border-t">
          <SAPButton
            variant="ghost"
            onClick={onClose}
            disabled={isDeleting}
          >
            Cancel
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={() => {
              const input = document.getElementById('delete-confirmation-input') as HTMLInputElement;
              if (input?.value === user.name) {
                onConfirm();
              } else {
                alert('Please type the user name exactly as shown to confirm deletion.');
              }
            }}
            disabled={isDeleting}
            className="bg-red-600 hover:bg-red-700 text-white"
          >
            {isDeleting ? 'Deleting...' : 'Delete User'}
          </SAPButton>
        </div>
      </div>
    </SAPModal>
  );
}