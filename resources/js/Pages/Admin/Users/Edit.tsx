import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, Link, useForm, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Edit, ArrowLeft, Save, Trash2, User as UserIcon, Mail, Phone, Building, Shield } from 'lucide-react';
import { User } from '@/types';
import { SAPInputField } from '@/components/sap/SAPFormField';
import { SAPButton } from '@/components/sap/SAPButton';
import { SAPSelectField } from '@/components/sap/SAPSelectField';
import SAPSection from '@/components/sap/SAPSection';
import SAPDetailItem from '@/components/sap/SAPDetailItem';
import DeleteConfirmationModal from '@/components/modals/DeleteConfirmationModal';

interface EditUserProps extends PageProps {
  user: User;
  roles: Record<string, string>;
}

export default function EditUser({ auth, user, roles }: EditUserProps) {
  // Safety check for user data
  if (!user || !user.id) {
    return (
      <DashboardLayout 
        title="User Not Found"
        breadcrumbs={[
          { label: 'Admin', href: '/admin' },
          { label: 'Users', href: '/admin/users' },
          { label: 'Edit' }
        ]}
      >
        <Head title="User Not Found - Admin" />
        <div className="text-center py-8">
          <p className="text-muted-foreground">User data could not be loaded.</p>
          <Link href="/admin/users">
            <Button className="mt-4 cursor-pointer hover:bg-primary/90 transition-colors">
              <ArrowLeft className="h-4 w-4 mr-2" />
              Back to Users
            </Button>
          </Link>
        </div>
      </DashboardLayout>
    );
  }
  
  const { data, setData, put, processing, errors, reset } = useForm({
    name: user.name,
    email: user.email,
    personal_number: user.personal_number,
    role: user.role,
    department: user.department || '',
    phone: user.phone || '',
    is_active: user.is_active,
  });

  // Delete modal state
  const [showDeleteModal, setShowDeleteModal] = useState(false);
  const [isDeleting, setIsDeleting] = useState(false);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    put(`/admin/users/${user.id}`, {
      preserveScroll: true,
      onSuccess: () => {
        // Success message will be handled by flash messages
      },
      onError: (errors) => {
        console.error('Validation errors:', errors);
        // Errors will be displayed via the errors object automatically
      }
    });
  };

  const handleDelete = () => {
    setIsDeleting(true);
    router.delete(`/admin/users/${user.id}`, {
      onSuccess: () => {
        // Will redirect to users index with success message
        setShowDeleteModal(false);
        setIsDeleting(false);
      },
      onError: (errors) => {
        console.error('Error deleting user:', errors);
        const errorMessage = errors.error || 'Failed to delete user. Please try again.';
        alert(errorMessage);
        setIsDeleting(false);
      }
    });
  };

  const getRoleDisplayName = (role: string) => {
    return roles[role] || role;
  };

  return (
    <DashboardLayout
      title="Edit User"
      subtitle={`Update information for ${user.name}`}
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Users', href: '/admin/users' },
        { label: user.name, href: `/admin/users/${user.id}` },
        { label: 'Edit' }
      ]}
      actions={
        <div className="flex space-x-2">
          <Link href={`/admin/users/${user.id}`}>
            <Button variant="outline" className="cursor-pointer hover:bg-accent hover:text-accent-foreground transition-colors">
              <ArrowLeft className="h-4 w-4 mr-2" />
              Back to User
            </Button>
          </Link>
        </div>
      }
    >
      <Head title={`Edit ${user.name} - Admin`} />
      
      <div className="sap-form-container">
        <div className="sap-form-header">
          <h2 className="sap-form-title flex items-center space-x-2">
            <Edit size={20} />
            <span>Edit User</span>
          </h2>
          <SAPButton
            variant="secondary"
            onClick={() => setShowDeleteModal(true)}
            disabled={processing}
            icon={<Trash2 size={16} />}
          >
            Delete User
          </SAPButton>
        </div>
        <form onSubmit={handleSubmit} className="sap-form">
          <div className="sap-form-content">
            {/* User Profile Header */}
            <div className="sap-form-field mb-6">
              <div className="profile-avatar-section flex items-center space-x-4 p-4 rounded-lg border bg-white text-black">
                <div className="w-12 h-12 bg-primary text-primary-foreground rounded-full flex items-center justify-center text-lg font-bold">
                  {user.name.charAt(0).toUpperCase()}
                </div>
                <div className="space-y-1">
                  <h2 className="text-xl font-bold text-black">{user.name}</h2>
                  <p className="text-muted-foreground text-black">{user.email}</p>
                  <p className="text-sm text-muted-foreground text-black">ID: {user.personal_number}</p>
                </div>
              </div>
            </div>

            {/* Personal Information */}
            <SAPSection title="Personal Information">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <SAPInputField
                  label="Full Name"
                  name="name"
                  type="text"
                  required
                  value={data.name}
                  onChange={(e) => setData('name', e.target.value)}
                  error={errors.name}
                  icon={<UserIcon size={16} />}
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
                  placeholder="your.email@company.com"
                />
                <SAPInputField
                  label="Personal Number"
                  name="personal_number"
                  type="text"
                  required
                  value={data.personal_number}
                  onChange={(e) => setData('personal_number', e.target.value)}
                  error={errors.personal_number}
                  icon={<Shield size={16} />}
                  placeholder="e.g., P001234"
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
            </SAPSection>

            {/* Role and Department */}
            <SAPSection title="Role and Department">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <SAPSelectField
                  label="Role"
                  name="role"
                  value={data.role}
                  onValueChange={(value) => setData('role', value)}
                  options={Object.entries(roles).map(([key, label]) => ({ value: key, label }))}
                  error={errors.role}
                  placeholder="Select role"
                />
                <SAPInputField
                  label="Department"
                  name="department"
                  type="text"
                  value={data.department}
                  onChange={(e) => setData('department', e.target.value)}
                  error={errors.department}
                  icon={<Building size={16} />}
                  placeholder="e.g., Transport"
                />
              </div>
            </SAPSection>

            {/* Account Status */}
            <SAPSection title="Account Status">
              <div className="flex items-center justify-between p-4 border rounded-lg bg-white text-black">
                <div className="space-y-0.5">
                  <Label className="text-base text-black">Active Account</Label>
                  <p className="text-sm text-muted-foreground text-black">
                    User can log in and access the system
                  </p>
                </div>
                <Switch 
                  checked={data.is_active}
                  onCheckedChange={(checked) => setData('is_active', checked)}
                  className="cursor-pointer" 
                />
              </div>
            </SAPSection>

            {/* Account Information (Read-only) */}
            <SAPSection title="Account Information" description="Additional account details and statistics">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <SAPDetailItem label="Created" value={new Date(user.created_at).toLocaleDateString()} />
                <SAPDetailItem label="Last Updated" value={new Date(user.updated_at).toLocaleDateString()} />
                <SAPDetailItem 
                  label="Last Login" 
                  value={user.last_login_at 
                    ? new Date(user.last_login_at).toLocaleDateString()
                    : 'Never'
                  }
                />
                <SAPDetailItem label="Last Login IP" value={user.last_login_ip || 'Unknown'} />
              </div>
            </SAPSection>

          </div>

          <div className="sap-form-actions">
            <SAPButton
              variant="secondary"
              onClick={() => router.get(`/admin/users/${user.id}`)}
              disabled={processing}
            >
              Cancel
            </SAPButton>
            <SAPButton
              type="submit"
              variant="primary"
              disabled={processing}
              loading={processing}
              icon={<Save size={16} />}
            >
              {processing ? 'Updating...' : 'Update User'}
            </SAPButton>
          </div>
        </form>
      </div>

      {/* Delete Confirmation Modal */}
      {showDeleteModal && (
        <div style={{ 
          position: 'fixed', 
          top: 0, 
          left: 0, 
          right: 0, 
          bottom: 0, 
          backgroundColor: 'rgba(0,0,0,0.5)', 
          zIndex: 9999,
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center'
        }}>
          <div style={{
            backgroundColor: 'white',
            padding: '2rem',
            borderRadius: '8px',
            maxWidth: '500px',
            width: '90%',
            maxHeight: '90vh',
            overflow: 'auto'
          }}>
            <h2 style={{ marginBottom: '1rem', color: '#dc2626' }}>Delete User Account</h2>
            
            <div style={{ marginBottom: '1.5rem', padding: '1rem', backgroundColor: '#fef2f2', border: '1px solid #fecaca', borderRadius: '6px' }}>
              <p style={{ color: '#991b1b', fontSize: '14px' }}>
                ⚠️ This action will soft delete the user account. The user will be deactivated but data will be retained for audit purposes.
              </p>
            </div>

            <div style={{ marginBottom: '1.5rem', padding: '1rem', backgroundColor: '#f9fafb', borderRadius: '6px' }}>
              <h4 style={{ marginBottom: '0.5rem', fontSize: '14px', fontWeight: 'bold' }}>User Details:</h4>
              <p style={{ fontSize: '14px', marginBottom: '0.25rem' }}>Name: {user.name}</p>
              <p style={{ fontSize: '14px', marginBottom: '0.25rem' }}>Email: {user.email}</p>
              <p style={{ fontSize: '14px', marginBottom: '0.25rem' }}>Role: {user.role}</p>
              <p style={{ fontSize: '14px' }}>ID: {user.personal_number}</p>
            </div>

            <div style={{ marginBottom: '1.5rem' }}>
              <p style={{ fontSize: '14px', marginBottom: '0.5rem' }}>
                To confirm deletion, please type the user's name: <strong>{user.name}</strong>
              </p>
              <input
                type="text"
                placeholder={`Type "${user.name}" to confirm`}
                style={{
                  width: '100%',
                  padding: '0.5rem',
                  border: '1px solid #d1d5db',
                  borderRadius: '4px',
                  fontSize: '14px'
                }}
                id="delete-confirmation-input"
              />
            </div>

            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '0.5rem' }}>
              <button
                onClick={() => setShowDeleteModal(false)}
                disabled={isDeleting}
                style={{
                  padding: '0.5rem 1rem',
                  border: '1px solid #d1d5db',
                  backgroundColor: 'white',
                  borderRadius: '4px',
                  cursor: 'pointer'
                }}
              >
                Cancel
              </button>
              <button
                onClick={() => {
                  const input = document.getElementById('delete-confirmation-input') as HTMLInputElement;
                  if (input?.value === user.name) {
                    handleDelete();
                  } else {
                    alert('Please type the user name exactly as shown to confirm deletion.');
                  }
                }}
                disabled={isDeleting}
                style={{
                  padding: '0.5rem 1rem',
                  border: 'none',
                  backgroundColor: '#dc2626',
                  color: 'white',
                  borderRadius: '4px',
                  cursor: 'pointer'
                }}
              >
                {isDeleting ? 'Deleting...' : 'Delete User'}
              </button>
            </div>
          </div>
        </div>
      )}
    </DashboardLayout>
  );
}