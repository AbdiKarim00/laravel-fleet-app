import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, Link } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { 
  Shield, 
  ArrowLeft, 
  Users, 
  Edit,
  Eye,
  UserCheck,
  UserX
} from 'lucide-react';
import { User } from '@/types';

interface RoleShowProps extends PageProps {
  role: string;
  roleName: string;
  users: {
    data: User[];
    links?: any[];
    meta?: any;
  };
  totalUsers: number;
  activeUsers: number;
}

export default function RoleShow({ auth, role, roleName, users, totalUsers, activeUsers }: RoleShowProps) {
  const usersData = users?.data || [];
  const inactiveUsers = totalUsers - activeUsers;

  const getRoleBadgeVariant = (roleKey: string) => {
    switch (roleKey) {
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
      title={`${roleName} Users`}
      subtitle={`Manage users with ${roleName} role`}
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Roles & Permissions', href: '/admin/roles' },
        { label: roleName }
      ]}
      actions={
        <div className="flex space-x-2">
          <Link href="/admin/users/create">
            <Button className="cursor-pointer hover:bg-primary/90 transition-colors">
              <Users className="h-4 w-4 mr-2" />
              Add User
            </Button>
          </Link>
          <Link href="/admin/roles">
            <Button variant="outline" className="cursor-pointer hover:bg-accent hover:text-accent-foreground transition-colors">
              <ArrowLeft className="h-4 w-4 mr-2" />
              Back to Roles
            </Button>
          </Link>
        </div>
      }
    >
      <Head title={`${roleName} Users - Admin`} />
      
      <div className="space-y-6">
        {/* Role Statistics */}
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          <Card>
            <CardHeader className="pb-3">
              <CardTitle className="text-lg flex items-center space-x-2">
                <Users className="h-5 w-5" />
                <span>Total Users</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div className="text-3xl font-bold">{totalUsers}</div>
              <p className="text-sm text-muted-foreground">Users with {roleName} role</p>
            </CardContent>
          </Card>

          <Card>
            <CardHeader className="pb-3">
              <CardTitle className="text-lg flex items-center space-x-2">
                <UserCheck className="h-5 w-5 text-green-600" />
                <span>Active Users</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div className="text-3xl font-bold text-green-600">{activeUsers}</div>
              <p className="text-sm text-muted-foreground">Currently active accounts</p>
            </CardContent>
          </Card>

          <Card>
            <CardHeader className="pb-3">
              <CardTitle className="text-lg flex items-center space-x-2">
                <UserX className="h-5 w-5 text-orange-600" />
                <span>Inactive Users</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div className="text-3xl font-bold text-orange-600">{inactiveUsers}</div>
              <p className="text-sm text-muted-foreground">Deactivated accounts</p>
            </CardContent>
          </Card>
        </div>

        {/* Users List */}
        <Card>
          <CardHeader>
            <div className="flex items-center justify-between">
              <div>
                <CardTitle className="flex items-center space-x-2">
                  <Shield className="h-5 w-5" />
                  <span>{roleName} Users</span>
                </CardTitle>
                <CardDescription>
                  All users assigned to the {roleName} role
                </CardDescription>
              </div>
              <Badge variant={getRoleBadgeVariant(role)}>
                {roleName}
              </Badge>
            </div>
          </CardHeader>
          <CardContent>
            <div className="overflow-x-auto">
              <table className="w-full">
                <thead>
                  <tr className="border-b">
                    <th className="text-left py-3 px-4 font-medium">User</th>
                    <th className="text-left py-3 px-4 font-medium">Department</th>
                    <th className="text-left py-3 px-4 font-medium">Status</th>
                    <th className="text-left py-3 px-4 font-medium">Last Login</th>
                    <th className="text-right py-3 px-4 font-medium">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {usersData.length > 0 ? (
                    usersData.map((user) => (
                      <tr key={user.id} className="border-b hover:bg-muted/50 transition-colors">
                        <td className="py-3 px-4">
                          <div className="flex items-center space-x-3">
                            <div className="w-8 h-8 bg-primary text-primary-foreground rounded-full flex items-center justify-center text-sm font-medium">
                              {user.name.charAt(0).toUpperCase()}
                            </div>
                            <div>
                              <p className="font-medium">{user.name}</p>
                              <p className="text-sm text-muted-foreground">{user.email}</p>
                              <p className="text-xs text-muted-foreground">{user.personal_number}</p>
                            </div>
                          </div>
                        </td>
                        <td className="py-3 px-4">
                          <span className="text-sm">{user.department || 'Not assigned'}</span>
                        </td>
                        <td className="py-3 px-4">
                          <Badge variant={user.is_active ? 'default' : 'secondary'}>
                            {user.is_active ? 'Active' : 'Inactive'}
                          </Badge>
                        </td>
                        <td className="py-3 px-4">
                          <span className="text-sm text-muted-foreground">
                            {user.last_login_at 
                              ? new Date(user.last_login_at).toLocaleDateString()
                              : 'Never'
                            }
                          </span>
                        </td>
                        <td className="py-3 px-4">
                          <div className="flex items-center justify-end space-x-2">
                            <Link href={`/admin/users/${user.id}`}>
                              <Button variant="ghost" size="sm" className="cursor-pointer hover:bg-accent hover:text-accent-foreground transition-colors" title="View user">
                                <Eye className="h-4 w-4" />
                              </Button>
                            </Link>
                            <Link href={`/admin/users/${user.id}/edit`}>
                              <Button variant="ghost" size="sm" className="cursor-pointer hover:bg-accent hover:text-accent-foreground transition-colors" title="Edit user">
                                <Edit className="h-4 w-4" />
                              </Button>
                            </Link>
                          </div>
                        </td>
                      </tr>
                    ))
                  ) : (
                    <tr>
                      <td colSpan={5} className="py-8 text-center text-muted-foreground">
                        No users found with the {roleName} role.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>

            {/* Pagination */}
            {users?.links && users.links.length > 3 && (
              <div className="flex items-center justify-center mt-6 space-x-2">
                {users.links.map((link, index) => (
                  <Button
                    key={index}
                    variant={link.active ? "default" : "outline"}
                    size="sm"
                    className="cursor-pointer"
                    onClick={() => link.url && (window.location.href = link.url)}
                    disabled={!link.url}
                  >
                    <span dangerouslySetInnerHTML={{ __html: link.label }} />
                  </Button>
                ))}
              </div>
            )}
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  );
}