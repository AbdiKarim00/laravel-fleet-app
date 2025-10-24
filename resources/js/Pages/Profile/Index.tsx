import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import DashboardLayout from '../../layouts/DashboardLayout';
import { 
  User, 
  Mail, 
  Phone, 
  Building, 
  Save,
  Upload,
  Camera,
  Edit
} from 'lucide-react';

interface User {
  id: number;
  name: string;
  email: string;
  phone?: string;
  department?: string;
  role: string;
  role_display_name?: string;
  avatar?: string;
}

interface ProfilePageProps {
  auth: {
    user: User;
  };
}

export default function ProfileIndex({ auth }: ProfilePageProps) {
  const { data, setData, put, processing, errors } = useForm({
    name: auth.user.name,
    email: auth.user.email,
    phone: auth.user.phone || '',
    department: auth.user.department || '',
  });

  const [avatarPreview, setAvatarPreview] = useState<string | null>(null);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    put('/profile');
  };

  const handleAvatarChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (file) {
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

  const getRoleDisplayName = (user: User): string => {
    return user.role_display_name || user.role
      .split('_')
      .map(word => word.charAt(0).toUpperCase() + word.slice(1))
      .join(' ');
  };

  return (
    <DashboardLayout title="Profile Settings">
      <Head title="Profile Settings" />
      
      <div className="profile-page">
        <div className="profile-container">
          {/* Profile Header */}
          <div className="profile-header-card">
            <div className="profile-avatar-section">
              <div className="profile-avatar-large">
                {avatarPreview || auth.user.avatar ? (
                  <img 
                    src={avatarPreview || auth.user.avatar} 
                    alt={auth.user.name} 
                    className="avatar-image" 
                  />
                ) : (
                  <div className="avatar-initials">
                    {getInitials(auth.user.name)}
                  </div>
                )}
                <div className="avatar-overlay">
                  <label htmlFor="avatar-upload" className="avatar-upload-btn">
                    <Camera size={16} />
                    <input
                      id="avatar-upload"
                      type="file"
                      accept="image/*"
                      onChange={handleAvatarChange}
                      className="hidden"
                    />
                  </label>
                </div>
              </div>
              <div className="profile-header-info">
                <h1 className="profile-name">{auth.user.name}</h1>
                <p className="profile-role">{getRoleDisplayName(auth.user)}</p>
                {auth.user.department && (
                  <p className="profile-department">{auth.user.department}</p>
                )}
              </div>
            </div>
          </div>

          {/* Profile Form */}
          <div className="profile-form-card">
            <div className="card-header">
              <h2 className="card-title">
                <Edit size={20} />
                Personal Information
              </h2>
              <p className="card-subtitle">
                Update your personal details and contact information.
              </p>
            </div>

            <form onSubmit={handleSubmit} className="profile-form">
              <div className="form-grid">
                <div className="form-group">
                  <label htmlFor="name" className="form-label">
                    <User size={16} />
                    Full Name
                  </label>
                  <input
                    id="name"
                    type="text"
                    value={data.name}
                    onChange={(e) => setData('name', e.target.value)}
                    className={`form-input ${errors.name ? 'error' : ''}`}
                    placeholder="Enter your full name"
                  />
                  {errors.name && (
                    <span className="form-error">{errors.name}</span>
                  )}
                </div>

                <div className="form-group">
                  <label htmlFor="email" className="form-label">
                    <Mail size={16} />
                    Email Address
                  </label>
                  <input
                    id="email"
                    type="email"
                    value={data.email}
                    onChange={(e) => setData('email', e.target.value)}
                    className={`form-input ${errors.email ? 'error' : ''}`}
                    placeholder="Enter your email address"
                  />
                  {errors.email && (
                    <span className="form-error">{errors.email}</span>
                  )}
                </div>

                <div className="form-group">
                  <label htmlFor="phone" className="form-label">
                    <Phone size={16} />
                    Phone Number
                  </label>
                  <input
                    id="phone"
                    type="tel"
                    value={data.phone}
                    onChange={(e) => setData('phone', e.target.value)}
                    className={`form-input ${errors.phone ? 'error' : ''}`}
                    placeholder="Enter your phone number"
                  />
                  {errors.phone && (
                    <span className="form-error">{errors.phone}</span>
                  )}
                </div>

                <div className="form-group">
                  <label htmlFor="department" className="form-label">
                    <Building size={16} />
                    Department
                  </label>
                  <input
                    id="department"
                    type="text"
                    value={data.department}
                    onChange={(e) => setData('department', e.target.value)}
                    className={`form-input ${errors.department ? 'error' : ''}`}
                    placeholder="Enter your department"
                  />
                  {errors.department && (
                    <span className="form-error">{errors.department}</span>
                  )}
                </div>
              </div>

              <div className="form-actions">
                <button
                  type="submit"
                  disabled={processing}
                  className="save-btn"
                >
                  {processing ? (
                    <>
                      <div className="loading-spinner-small"></div>
                      Saving...
                    </>
                  ) : (
                    <>
                      <Save size={16} />
                      Save Changes
                    </>
                  )}
                </button>
              </div>
            </form>
          </div>

          {/* Account Information */}
          <div className="profile-info-card">
            <div className="card-header">
              <h2 className="card-title">Account Information</h2>
              <p className="card-subtitle">
                Read-only account details and system information.
              </p>
            </div>

            <div className="info-grid">
              <div className="info-item">
                <span className="info-label">User ID</span>
                <span className="info-value">#{auth.user.id}</span>
              </div>
              <div className="info-item">
                <span className="info-label">Role</span>
                <span className="info-value">{getRoleDisplayName(auth.user)}</span>
              </div>
              <div className="info-item">
                <span className="info-label">Account Status</span>
                <span className="info-value status-active">Active</span>
              </div>
              <div className="info-item">
                <span className="info-label">Member Since</span>
                <span className="info-value">January 2024</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </DashboardLayout>
  );
}