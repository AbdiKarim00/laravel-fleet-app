import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { PageProps } from '@/types';
import { 
  SAPForm, 
  SAPInputField, 
  SAPSelectField, 
  SAPButton,
  SAPCard,
  SAPAlert
} from '@/components/sap';
import { 
  UserPlus, 
  ArrowLeft, 
  Save, 
  User, 
  Mail, 
  Shield, 
  Phone, 
  Building,
  Key
} from 'lucide-react';

interface CreateUserProps extends PageProps {
  roles: Record<string, string>;
}

export default function CreateUser({ auth, roles }: CreateUserProps) {
  const { data, setData, post, processing, errors, reset } = useForm({
    name: '',
    email: '',
    personal_number: '',
    role: '',
    department: '',
    phone: '',
    password: '',
    password_confirmation: '',
    is_active: true,
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    post('/admin/users', {
      onSuccess: () => {
        reset();
      }
    });
  };

  const handleCancel = () => {
    window.location.href = '/admin/users';
  };

  return (
    <DashboardLayout
      title="Create User"
      subtitle="Add a new user to the system"
      breadcrumbs={[
        { label: 'Users', href: '/admin/users' },
        { label: 'Create User' }
      ]}
      actions={
        <SAPButton 
          variant="secondary"
          onClick={handleCancel}
          icon={<ArrowLeft size={16} />}
        >
          Back to Users
        </SAPButton>
      }
    >
      <Head title="Create User - Admin" />

      <SAPCard>
        <SAPForm
          title="User Information"
          subtitle="Enter the details for the new user"
          onSubmit={handleSubmit}
          loading={processing}
          actions={
            <>
              <SAPButton 
                variant="secondary" 
                onClick={handleCancel}
                disabled={processing}
              >
                Cancel
              </SAPButton>
              <SAPButton 
                variant="primary" 
                type="submit"
                disabled={processing}
                icon={<Save size={16} />}
              >
                {processing ? 'Creating User...' : 'Create User'}
              </SAPButton>
            </>
          }
        >
          {/* Basic Information */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <SAPInputField
              label="Full Name"
              name="name"
              type="text"
              required
              value={data.name}
              onChange={(e) => setData('name', e.target.value)}
              error={errors.name}
              icon={<User size={16} />}
              placeholder="Enter full name"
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
              placeholder="user@example.com"
              helperText="This will be used for login and notifications"
            />
          </div>

          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <SAPInputField
              label="Personal Number"
              name="personal_number"
              type="text"
              required
              value={data.personal_number}
              onChange={(e) => setData('personal_number', e.target.value)}
              error={errors.personal_number}
              placeholder="Enter personal number"
              helperText="Unique identifier for the user"
            />
            
            <SAPInputField
              label="Phone Number"
              name="phone"
              type="tel"
              value={data.phone}
              onChange={(e) => setData('phone', e.target.value)}
              error={errors.phone}
              icon={<Phone size={16} />}
              placeholder="+254 XXX XXX XXX"
              helperText="Optional - for contact purposes"
            />
          </div>

          {/* Role and Department */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <SAPSelectField
              label="Role"
              name="role"
              required
              value={data.role}
              onChange={(e) => setData('role', e.target.value)}
              error={errors.role}
              options={Object.entries(roles).map(([key, label]) => ({ value: key, label }))}
              placeholder="Select user role"
            />
            
            <SAPInputField
              label="Department"
              name="department"
              type="text"
              required
              value={data.department}
              onChange={(e) => setData('department', e.target.value)}
              error={errors.department}
              icon={<Building size={16} />}
              placeholder="Enter department"
            />
          </div>

          {/* Password Fields */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <SAPInputField
              label="Password"
              name="password"
              type="password"
              required
              value={data.password}
              onChange={(e) => setData('password', e.target.value)}
              error={errors.password}
              icon={<Key size={16} />}
              showPasswordToggle
              placeholder="Enter secure password"
              helperText="Minimum 8 characters with letters and numbers"
            />
            
            <SAPInputField
              label="Confirm Password"
              name="password_confirmation"
              type="password"
              required
              value={data.password_confirmation}
              onChange={(e) => setData('password_confirmation', e.target.value)}
              error={errors.password_confirmation}
              showPasswordToggle
              placeholder="Confirm password"
            />
          </div>

          {/* Active Status */}
          <div className="sap-form-field">
            <label className="sap-form-label" style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
              <input
                type="checkbox"
                checked={data.is_active}
                onChange={(e) => setData('is_active', e.target.checked)}
                style={{ 
                  width: '16px', 
                  height: '16px',
                  accentColor: 'var(--auth-primary)'
                }}
              />
              Account is active
            </label>
            <div className="sap-form-help">
              Active users can log in and access the system
            </div>
          </div>
        </SAPForm>
      </SAPCard>
    </DashboardLayout>
  );
}