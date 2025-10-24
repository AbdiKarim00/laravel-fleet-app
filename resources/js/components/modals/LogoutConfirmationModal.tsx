import React, { useState, useEffect } from 'react';
import { router } from '@inertiajs/react';
import { 
  AlertTriangle, 
  LogOut, 
  Clock, 
  User, 
  Shield,
  X 
} from 'lucide-react';

interface LogoutConfirmationModalProps {
  isOpen: boolean;
  onClose: () => void;
  user?: {
    name: string;
    email: string;
    role: string;
  };
}

export const LogoutConfirmationModal: React.FC<LogoutConfirmationModalProps> = ({
  isOpen,
  onClose,
  user
}) => {
  const [isLoggingOut, setIsLoggingOut] = useState(false);
  const [sessionTime, setSessionTime] = useState('');

  useEffect(() => {
    if (isOpen) {
      // Calculate session duration (mock calculation)
      const loginTime = sessionStorage.getItem('login_time') || Date.now().toString();
      const duration = Date.now() - parseInt(loginTime);
      const hours = Math.floor(duration / (1000 * 60 * 60));
      const minutes = Math.floor((duration % (1000 * 60 * 60)) / (1000 * 60));
      
      if (hours > 0) {
        setSessionTime(`${hours}h ${minutes}m`);
      } else {
        setSessionTime(`${minutes}m`);
      }
    }
  }, [isOpen]);

  const handleLogout = () => {
    setIsLoggingOut(true);
    
    // Add a small delay for better UX
    setTimeout(() => {
      router.post('/logout', {}, {
        preserveScroll: true,
        preserveState: false,
        replace: true,
        onSuccess: () => {
          // Logout successful, redirect will happen automatically
          setIsLoggingOut(false);
        },
        onError: (errors) => {
          console.error('Logout error:', errors);
          
          // If CSRF error, redirect to login to refresh session
          if (errors && (typeof errors === 'object' && Object.keys(errors).length === 0)) {
            console.log('Possible CSRF error, redirecting to login...');
            window.location.href = '/login';
            return;
          }
          
          setIsLoggingOut(false);
          // Modal will stay open on error
        },
        onFinish: () => {
          setIsLoggingOut(false);
        }
      });
    }, 500);
  };

  const handleCancel = () => {
    if (!isLoggingOut) {
      onClose();
    }
  };

  // Handle ESC key
  useEffect(() => {
    const handleEsc = (e: KeyboardEvent) => {
      if (e.key === 'Escape' && !isLoggingOut) {
        onClose();
      }
    };

    if (isOpen) {
      document.addEventListener('keydown', handleEsc);
      return () => document.removeEventListener('keydown', handleEsc);
    }
  }, [isOpen, isLoggingOut, onClose]);

  if (!isOpen) return null;

  return (
    <>
      {/* Backdrop */}
      <div 
        className="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 transition-opacity duration-200"
        onClick={handleCancel}
      />
      
      {/* Modal */}
      <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div 
          className="bg-white rounded-lg shadow-2xl max-w-md w-full mx-4 transform transition-all duration-200 scale-100"
          onClick={(e) => e.stopPropagation()}
        >
          {/* Header */}
          <div className="flex items-center justify-between p-6 border-b border-gray-200">
            <div className="flex items-center space-x-3">
              <div className="flex-shrink-0 w-10 h-10 bg-amber-100 rounded-full flex items-center justify-center">
                <AlertTriangle className="w-5 h-5 text-amber-600" />
              </div>
              <div>
                <h3 className="text-lg font-semibold text-gray-900">
                  Confirm Sign Out
                </h3>
                <p className="text-sm text-gray-500">
                  Are you sure you want to end your session?
                </p>
              </div>
            </div>
            
            {!isLoggingOut && (
              <button
                onClick={handleCancel}
                className="text-gray-400 hover:text-gray-600 transition-colors"
              >
                <X className="w-5 h-5" />
              </button>
            )}
          </div>

          {/* Content */}
          <div className="p-6 space-y-4">
            {/* User Info */}
            {user && (
              <div className="bg-gray-50 rounded-lg p-4 space-y-3">
                <div className="flex items-center space-x-3">
                  <User className="w-4 h-4 text-gray-500" />
                  <div>
                    <p className="font-medium text-gray-900">{user.name}</p>
                    <p className="text-sm text-gray-500">{user.email}</p>
                  </div>
                </div>
                
                <div className="flex items-center justify-between text-sm">
                  <div className="flex items-center space-x-2">
                    <Shield className="w-4 h-4 text-gray-500" />
                    <span className="text-gray-600">Role:</span>
                    <span className="font-medium text-gray-900">
                      {user.role_display_name || user.role.replace('_', ' ')}
                    </span>
                  </div>
                  
                  {sessionTime && (
                    <div className="flex items-center space-x-2">
                      <Clock className="w-4 h-4 text-gray-500" />
                      <span className="text-gray-600">Session:</span>
                      <span className="font-medium text-gray-900">{sessionTime}</span>
                    </div>
                  )}
                </div>
              </div>
            )}

            {/* Warning Messages */}
            <div className="space-y-2">
              <div className="flex items-start space-x-2 text-sm text-gray-600">
                <AlertTriangle className="w-4 h-4 text-amber-500 mt-0.5 flex-shrink-0" />
                <p>
                  You will be signed out of all devices and any unsaved work may be lost.
                </p>
              </div>
              
              <div className="flex items-start space-x-2 text-sm text-gray-600">
                <Shield className="w-4 h-4 text-blue-500 mt-0.5 flex-shrink-0" />
                <p>
                  For security, please ensure you're in a safe location before signing out.
                </p>
              </div>
            </div>
          </div>

          {/* Actions */}
          <div className="flex items-center justify-end space-x-3 p-6 border-t border-gray-200 bg-gray-50 rounded-b-lg">
            <button
              onClick={handleCancel}
              disabled={isLoggingOut}
              className="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
            >
              Cancel
            </button>
            
            <button
              onClick={handleLogout}
              disabled={isLoggingOut}
              className="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 disabled:opacity-50 disabled:cursor-not-allowed transition-colors flex items-center space-x-2"
            >
              {isLoggingOut ? (
                <>
                  <div className="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin" />
                  <span>Signing Out...</span>
                </>
              ) : (
                <>
                  <LogOut className="w-4 h-4" />
                  <span>Sign Out</span>
                </>
              )}
            </button>
          </div>
        </div>
      </div>
    </>
  );
};