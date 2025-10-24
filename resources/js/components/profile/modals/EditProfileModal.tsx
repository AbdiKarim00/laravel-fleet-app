import React, { useState } from 'react';
import { useForm, router } from '@inertiajs/react';
import {
  X,
  Edit,
  Save,
  User as UserIcon,
  Mail,
  Building,
  Phone,
  MapPin,
  Camera
} from 'lucide-react';
import { User } from '@/types';
import { SAPInputField, SAPTextareaField } from '@/components/sap/SAPFormField';
import { SAPButton } from '@/components/sap/SAPButton';

interface EditProfileModalProps {
  isOpen: boolean;
  onClose: () => void;
  user: User;
}

export default function EditProfileModal({ isOpen, onClose, user }: EditProfileModalProps) {
  const { data, setData, put, processing, errors } = useForm({
    name: user.name || '',
    email: user.email || '',
    phone: user.phone || '',
    location: user.location || '',
    bio: user.bio || ''
  });

  const [avatarPreview, setAvatarPreview] = useState<string | null>(
    user.avatar_url || null
  );
  const [avatarFile, setAvatarFile] = useState<File | null>(null);
  const [avatarUploading, setAvatarUploading] = useState(false);
  const [showSuccess, setShowSuccess] = useState(false);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();

    put('/profile', {
      onSuccess: () => {
        setShowSuccess(true);
        if (avatarFile) {
          handleAvatarUpload();
        } else {
          setTimeout(() => {
            onClose();
          }, 2000);
        }
      }
    });
  };

  const handleAvatarUpload = () => {
    if (!avatarFile) return;

    setAvatarUploading(true);
    const formData = new FormData();
    formData.append('avatar', avatarFile);

    router.post('/profile/avatar', formData, {
      onSuccess: () => {
        setAvatarUploading(false);
        setShowSuccess(true);
        setTimeout(() => {
          onClose();
        }, 2000);
      },
      onError: () => {
        setAvatarUploading(false);
      }
    });
  };

  const handleAvatarChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (file) {
      setAvatarFile(file);
      const reader = new FileReader();
      reader.onload = (e) => {
        setAvatarPreview(e.target?.result as string);
      };
      reader.readAsDataURL(file);
    }
  };

  const getInitials = (name: string): string => {
    return name
      .split(' ')
      .map(word => word.charAt(0))
      .join('')
      .toUpperCase()
      .slice(0, 2);
  };

  if (!isOpen) return null;

  return (
    <div className="modal-overlay">
      <div className="modal-container edit-profile-modal">
        <div className="sap-form-container">
          <div className="sap-form-header">
            <h2 className="sap-form-title">
              <Edit size={20} />
              Edit Profile
            </h2>
            <button onClick={onClose} className="modal-close-btn">
              <X size={20} />
            </button>
          </div>

          <form onSubmit={handleSubmit} className="sap-form">
            <div className="sap-form-content">
              {/* Success Message */}
              {showSuccess && (
                <div className="sap-alert sap-alert-success">
                  <div className="sap-alert-content">
                    <div className="sap-alert-icon">✓</div>
                    <div className="sap-alert-message">
                      Profile updated successfully!
                    </div>
                  </div>
                </div>
              )}

              {/* Avatar Section */}
              <div className="sap-form-field">
                <label className="sap-form-label">Profile Picture</label>
                <div className="profile-avatar-section">
                  <div className="profile-avatar-container">
                    <div className="profile-avatar-large">
                      {avatarPreview ? (
                        <img
                          src={avatarPreview}
                          alt="Profile"
                          className="avatar-image"
                          onError={(e) => {
                            e.currentTarget.style.display = 'none';
                            setAvatarPreview(null);
                          }}
                        />
                      ) : (
                        <div className="avatar-initials">
                          {getInitials(data.name)}
                        </div>
                      )}
                      <label className="avatar-upload-overlay">
                        <Camera size={20} />
                        <input
                          type="file"
                          accept="image/*"
                          onChange={handleAvatarChange}
                          className="avatar-upload-input"
                        />
                      </label>
                    </div>
                  </div>
                  <div className="sap-form-help">
                    Click to upload a new profile picture
                  </div>
                </div>
              </div>

              {/* Form Fields */}
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
                <SAPInputField
                  label="Full Name"
                  name="name"
                  type="text"
                  required
                  value={data.name}
                  onChange={(e) => setData('name', e.target.value)}
                  error={errors.name}
                  icon={<UserIcon size={16} />}
                  placeholder="Enter your full name"
                />

                <SAPInputField
                  label="Email Address"
                  name="email"
                  type="email"
                  required
                  value={data.email}
                  onChange={(e) => setData('email', e.target.value)}
                  error={errors.email}
                  icon={<Mail size={16} />}
                  placeholder="your.email@company.com"
                />
              </div>

              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
                <SAPInputField
                  label="Phone Number"
                  name="phone"
                  type="tel"
                  value={data.phone}
                  onChange={(e) => setData('phone', e.target.value)}
                  error={errors.phone}
                  icon={<Phone size={16} />}
                  placeholder="(555) 123-4567"
                  helperText="Optional - for contact purposes"
                />

                <SAPInputField
                  label="Location"
                  name="location"
                  type="text"
                  value={data.location}
                  onChange={(e) => setData('location', e.target.value)}
                  error={errors.location}
                  icon={<MapPin size={16} />}
                  placeholder="City, State"
                  helperText="Your current location"
                />
              </div>

              <SAPTextareaField
                label="Bio"
                name="bio"
                value={data.bio}
                onChange={(e) => setData('bio', e.target.value)}
                error={errors.bio}
                rows={4}
                placeholder="Tell us about yourself..."
                helperText="Brief description about yourself"
              />

              {/* Read-only fields */}
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
                <SAPInputField
                  label="Department"
                  name="department"
                  type="text"
                  value={user.department || 'Not specified'}
                  disabled
                  icon={<Building size={16} />}
                  helperText="Managed by system administrator"
                />

                <SAPInputField
                  label="Role"
                  name="role"
                  type="text"
                  value={user.role_display_name || user.role.split('_').map(word =>
                    word.charAt(0).toUpperCase() + word.slice(1)
                  ).join(' ')}
                  disabled
                  helperText="Assigned by system administrator"
                />
              </div>
            </div>

            <div className="sap-form-actions">
              <SAPButton
                variant="secondary"
                onClick={onClose}
                disabled={processing || avatarUploading}
              >
                Cancel
              </SAPButton>
              <SAPButton
                variant="primary"
                type="submit"
                disabled={processing || avatarUploading}
                loading={processing || avatarUploading}
                icon={<Save size={16} />}
              >
                {processing || avatarUploading ?
                  (avatarUploading ? 'Uploading...' : 'Saving...') :
                  'Save Changes'
                }
              </SAPButton>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}