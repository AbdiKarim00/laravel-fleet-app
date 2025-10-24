import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, Link } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { 
  User as UserIcon, 
  ArrowLeft, 
  Edit, 
  Mail, 
  Phone, 
  Building, 
  Calendar,
  Shield,
  Clock,
  MapPin
} from 'lucide-react';
import { User } from '@/types';
import SAPSection from '@/components/sap/SAPSection';
import SAPDetailItem from '@/components/sap/SAPDetailItem';

interface ShowUserProps extends PageProps {
  user: User & {
    driver?: any;
  };
}

export default function ShowUser({ user }: ShowUserProps) {
  // Safety check for user data
  if (!user || !user.id) {
    return (
      <DashboardLayout title="User Not Found"
        breadcrumbs={[
          { label: 'Admin', href: '/admin' },
          { label: 'Users', href: '/admin/users' },
          { label: 'Not Found' }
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
  const formatDate = (dateString?: string) => {
    if (!dateString) return 'Not available';
    try {
      const date = new Date(dateString);
      if (isNaN(date.getTime())) return 'Invalid date';
      return date.toLocaleDateString();
    } catch (error) {
      console.error('Error formatting date:', error);
      return 'Invalid date';
    }
  };

  const formatDateTime = (dateString?: string) => {
    if (!dateString) return 'Not available';
    try {
      const date = new Date(dateString);
      if (isNaN(date.getTime())) return 'Invalid date';
      return date.toLocaleString();
    } catch (error) {
      console.error('Error formatting datetime:', error);
      return 'Invalid date';
    }
  };

  const getRoleDisplayName = (role: string) => {
    const roleNames: Record<string, string> = {
      system_admin: 'System Administrator',
      operational_admin: 'Operations Administrator',
      driver: 'Driver',
      employee: 'Employee',
    };
    return roleNames[role] || role;
  };

  const getRoleBadgeVariant = (role: string) => {
    switch (role) {
      case 'system_admin':
        return 'destructive';
      case 'operational_admin':
        return 'secondary';
      case 'driver':
        return 'outline';
      case 'employee':
        return 'secondary';
      default:
        return 'outline';
    }
  };

  return (
    <DashboardLayout
      subtitle={`View details for ${user.name}`}
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Users', href: '/admin/users' },
        { label: user.name }
      ]}
      actions={
        <div className="flex space-x-2">
          <Link href={`/admin/users/${user.id}/edit`}>
            <Button className="cursor-pointer hover:bg-primary/90 transition-colors">
              <Edit className="h-4 w-4 mr-2" />
              Edit User
            </Button>
          </Link>
          <Link href="/admin/users">
            <Button variant="outline" className="cursor-pointer hover:bg-accent hover:text-accent-foreground transition-colors">
              <ArrowLeft className="h-4 w-4 mr-2" />
              Back to Users
            </Button>
          </Link>
        </div>
      }
    >
      <Head title={`${user.name} - Admin`} />
      
      <div className="sap-form-container">
        <div className="sap-form-header">
          <h2 className="sap-form-title flex items-center space-x-2">
            <UserIcon size={20} />
            <span>User Details</span>
          </h2>
        </div>
        <div className="sap-form-content">
          {/* User Profile Summary (similar to avatar section in EditProfileModal) */}
          <div className="sap-form-field mb-6">
            <div className="profile-avatar-section flex items-center space-x-4 p-4 rounded-lg border bg-white text-black">
              <div className="w-16 h-16 bg-primary text-primary-foreground rounded-full flex items-center justify-center text-xl font-bold">
                {user.name.charAt(0).toUpperCase()}
              </div>
              <div className="space-y-1">

                <h2 className="text-2xl font-bold text-black">{user.name}</h2>
                <p className="text-muted-foreground text-black">{user.email}</p>
                <div className="flex items-center space-x-2">

                  <Badge variant={getRoleBadgeVariant(user.role)}>
                     {getRoleDisplayName(user.role)}
                   </Badge>
                  <Badge variant={user.is_active ? 'default' : 'secondary'}>
                     {user.is_active ? 'Active' : 'Inactive'}
                   </Badge>
                  {user.department && (
                     <Badge variant="outline">
                       {user.department}
                     </Badge>
                   )}
                </div>
              </div>
            </div>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {/* Personal Information */}
            <SAPSection title="Personal Information" icon={<UserIcon className="h-5 w-5" />}>
              <div className="space-y-3">
                <SAPDetailItem label="Email" value={user.email} icon={<Mail className="h-4 w-4" />} />
                <SAPDetailItem label="Phone" value={user.phone || 'Not provided'} icon={<Phone className="h-4 w-4" />} />
                <SAPDetailItem label="Department" value={user.department || 'Not assigned'} icon={<Building className="h-4 w-4" />} />
                <SAPDetailItem label="Personal Number" value={user.personal_number} icon={<Shield className="h-4 w-4" />} />
              </div>
            </SAPSection>

            {/* Account Information */}
            <SAPSection title="Account Information" icon={<Shield className="h-5 w-5" />}>
              <div className="space-y-3">
                <SAPDetailItem label="Created" value={formatDate(user.created_at)} icon={<Calendar className="h-4 w-4" />} />
                <SAPDetailItem label="Last Login" value={user.last_login_at ? formatDateTime(user.last_login_at) : 'Never'} icon={<Clock className="h-4 w-4" />} />
                <SAPDetailItem label="Last Login IP" value={user.last_login_ip || 'Unknown'} icon={<MapPin className="h-4 w-4" />} />
                <SAPDetailItem 
                  label="Account Status" 
                  value={<Badge variant={user.is_active ? 'default' : 'secondary'}>{user.is_active ? 'Active' : 'Inactive'}</Badge>}
                  icon={<Shield className="h-4 w-4" />} 
                />
              </div>
            </SAPSection>
          </div>

          {/* Permissions */}
          {user.permissions && user.permissions.length > 0 && (
            <SAPSection title="Permissions" icon={<Shield className="h-5 w-5" />} description="Additional permissions assigned to this user">
              <div className="flex flex-wrap gap-2">
                {user.permissions.map((permission, index) => (
                  <Badge key={index} variant="outline">
                    {typeof permission === 'object' && permission !== null 
                      ? permission.name || `Permission ${index + 1}`
                      : String(permission)}
                  </Badge>
                ))}
              </div>
            </SAPSection>
          )}

          {/* Driver Information (if user is a driver) */}
          {user.role === 'driver' && user.driver && (
            <SAPSection title="Driver Information" icon={<UserIcon className="h-5 w-5" />} description="Additional information for driver role">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <SAPDetailItem label="License Number" value={user.driver?.license_number || 'Not provided'} />
                <SAPDetailItem label="License Expiry" value={user.driver?.license_expiry ? formatDate(user.driver.license_expiry) : 'Not provided'} />
                <SAPDetailItem label="Employment Type" value={user.driver?.employment_type || 'Not specified'} />
                <SAPDetailItem 
                  label="Status" 
                  value={<Badge variant={user.driver?.is_active ? 'default' : 'secondary'}>{user.driver?.is_active ? 'Active' : 'Inactive'}</Badge>}
                />
              </div>
            </SAPSection>
          )}

          {/* Recent Activity */}
          <SAPSection title="Recent Activity" icon={<Clock className="h-5 w-5" />} description="Recent actions performed by this user">
            <div className="space-y-3">
              <div className="flex items-center space-x-3 p-3 border rounded-lg bg-white text-black">
                <div className="w-2 h-2 bg-green-500 rounded-full"></div>
                <div className="flex-1">
                  <p className="text-sm font-medium text-black">Account created</p>
                  <p className="text-xs text-muted-foreground text-black">
                    {formatDateTime(user.created_at)}
                  </p>
                </div>
              </div>
              
              {user.last_login_at && (
                <div className="flex items-center space-x-3 p-3 border rounded-lg bg-white text-black">
                  <div className="w-2 h-2 bg-blue-500 rounded-full"></div>
                  <div className="flex-1">
                    <p className="text-sm font-medium text-black">Last login</p>
                    <p className="text-xs text-muted-foreground text-black">
                      {formatDateTime(user.last_login_at)} • {user.last_login_ip || 'Unknown IP'}
                    </p>
                  </div>
                </div>
              )}
              
              <div className="text-center py-4 text-muted-foreground text-black">
                <p className="text-sm">No additional activity to display</p>
              </div>
            </div>
          </SAPSection>
        </div>
      </div>
    </DashboardLayout>
  );
}