import React, { useState } from 'react';
import { useForm } from '@inertiajs/react';
import { 
  X, 
  Key, 
  Save,
  Eye,
  EyeOff,
  Shield,
  Check,
  AlertCircle,
  Lock
} from 'lucide-react';
import { SAPInputField } from '@/components/sap/SAPFormField';
import { SAPButton } from '@/components/sap/SAPButton';

interface ChangePasswordModalProps {
  isOpen: boolean;
  onClose: () => void;
}

export default function ChangePasswordModal({ isOpen, onClose }: ChangePasswordModalProps) {
  const { data, setData, put, processing, errors, reset } = useForm({
    current_password: '',
    password: '',
    password_confirmation: ''
  });

  const [showPasswords, setShowPasswords] = useState({
    current: false,
    new: false,
    confirm: false
  });

  const [passwordStrength, setPasswordStrength] = useState({
    score: 0,
    feedback: []
  });

  const [showSuccess, setShowSuccess] = useState(false);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    put('/profile/password', {
      onSuccess: () => {
        setShowSuccess(true);
        setTimeout(() => {
          reset();
          onClose();
          setShowSuccess(false);
        }, 2000);
      }
    });
  };

  const checkPasswordStrength = (password: string) => {
    let score = 0;
    const feedback = [];

    if (password.length >= 8) {
      score += 1;
    } else {
      feedback.push('At least 8 characters');
    }

    if (/[a-z]/.test(password)) {
      score += 1;
    } else {
      feedback.push('One lowercase letter');
    }

    if (/[A-Z]/.test(password)) {
      score += 1;
    } else {
      feedback.push('One uppercase letter');
    }

    if (/\d/.test(password)) {
      score += 1;
    } else {
      feedback.push('One number');
    }

    if (/[^a-zA-Z0-9]/.test(password)) {
      score += 1;
    } else {
      feedback.push('One special character');
    }

    setPasswordStrength({ score, feedback });
  };

  const handlePasswordChange = (value: string) => {
    setData('password', value);
    checkPasswordStrength(value);
  };

  const togglePasswordVisibility = (field: 'current' | 'new' | 'confirm') => {
    setShowPasswords(prev => ({
      ...prev,
      [field]: !prev[field]
    }));
  };

  const getStrengthColor = (score: number) => {
    if (score <= 2) return '#ef4444';
    if (score <= 3) return '#f59e0b';
    if (score <= 4) return '#10b981';
    return '#059669';
  };

  const getStrengthText = (score: number) => {
    if (score <= 2) return 'Weak';
    if (score <= 3) return 'Fair';
    if (score <= 4) return 'Good';
    return 'Strong';
  };

  if (!isOpen) return null;

  return (
    <div className="modal-overlay">
      <div className="modal-container change-password-modal">
        <div className="sap-form-container">
          <div className="sap-form-header">
            <h2 className="sap-form-title">
              <Key size={20} />
              Change Password
            </h2>
            <button onClick={onClose} className="modal-close-btn">
              <X size={20} />
            </button>
          </div>

          <form onSubmit={handleSubmit} className="sap-form">
            <div className="sap-form-content" style={{ maxHeight: '60vh', overflowY: 'auto' }}>
              {/* Success Message */}
              {showSuccess && (
                <div className="sap-alert sap-alert-success">
                  <div className="sap-alert-content">
                    <div className="sap-alert-icon">✓</div>
                    <div className="sap-alert-message">
                      Password changed successfully!
                    </div>
                  </div>
                </div>
              )}

              {/* Security Notice */}
              <div className="sap-alert sap-alert-info">
                <div className="sap-alert-content">
                  <div className="sap-alert-icon">
                    <Shield size={16} />
                  </div>
                  <div className="sap-alert-message">
                    <strong>Security Best Practices</strong><br />
                    Use a strong, unique password that you don't use elsewhere. Consider using a password manager.
                  </div>
                </div>
              </div>

              {/* Current Password */}
              <div className="password-field-container">
                <SAPInputField
                  label="Current Password"
                  name="current_password"
                  type="password"
                  required
                  value={data.current_password}
                  onChange={(e) => setData('current_password', e.target.value)}
                  error={errors.current_password}
                  icon={<Lock size={16} />}
                  placeholder="Enter your current password"
                  showPasswordToggle={true}
                />
              </div>

              {/* New Password */}
              <div className="password-field-container">
                <SAPInputField
                  label="New Password"
                  name="password"
                  type="password"
                  required
                  value={data.password}
                  onChange={(e) => handlePasswordChange(e.target.value)}
                  error={errors.password}
                  icon={<Key size={16} />}
                  placeholder="Enter your new password"
                  showPasswordToggle={true}
                />
              </div>

              {/* Password Strength Indicator */}
              {data.password && (
                <div className="password-strength-container">
                  <div className="password-strength-header">
                    <span className="password-strength-label">Password Strength:</span>
                    <span 
                      className="password-strength-text"
                      style={{ color: getStrengthColor(passwordStrength.score) }}
                    >
                      {getStrengthText(passwordStrength.score)}
                    </span>
                  </div>
                  <div className="password-strength-bar">
                    <div 
                      className="password-strength-fill"
                      style={{ 
                        width: `${(passwordStrength.score / 5) * 100}%`,
                        backgroundColor: getStrengthColor(passwordStrength.score)
                      }}
                    />
                  </div>
                  {passwordStrength.feedback.length > 0 && (
                    <div className="password-requirements">
                      <p className="requirements-title">Requirements:</p>
                      <ul className="requirements-list">
                        {passwordStrength.feedback.map((requirement, index) => (
                          <li key={index} className="requirement-item">
                            <AlertCircle size={12} />
                            {requirement}
                          </li>
                        ))}
                      </ul>
                    </div>
                  )}
                </div>
              )}

              {/* Confirm Password */}
              <div className="password-field-container">
                <SAPInputField
                  label="Confirm New Password"
                  name="password_confirmation"
                  type="password"
                  required
                  value={data.password_confirmation}
                  onChange={(e) => setData('password_confirmation', e.target.value)}
                  error={errors.password_confirmation}
                  icon={<Check size={16} />}
                  placeholder="Confirm your new password"
                  showPasswordToggle={true}
                />
              </div>
            </div>

            <div className="sap-form-actions">
              <SAPButton
                type="submit"
                variant="primary"
                disabled={processing || passwordStrength.score < 3}
                loading={processing}
                icon={<Save size={16} />}
              >
                Change Password
              </SAPButton>
              <SAPButton
                type="button"
                variant="secondary"
                onClick={onClose}
                disabled={processing}
              >
                Cancel
              </SAPButton>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}