import { Link, usePage } from '@inertiajs/react';
import { route } from 'ziggy-js';
import { PageProps } from '@/types';
import {
  Car,
  Users,
  Settings,
  BarChart3,
  FileText,
  Shield,
  Wrench,
  Calendar,
  Home,
  UserCheck,
  HelpCircle,
  AlertTriangle,
  Truck,
  ClipboardList,
  MapPin,
  Bell,
  ChevronDown,
  ChevronRight,
  Database,
  Server,
  Activity,
  Lock,
  Eye,
  Cpu,
  HardDrive,
  Network,
  Terminal,
  Fuel,
  Landmark,
  Route,
} from 'lucide-react';
import { useState } from 'react';
import { cn } from '@/lib/utils';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { Badge } from '@/components/ui/badge';
import { User } from '@/types';

interface NavigationItem {
  name: string;
  href: string;
  icon: React.ComponentType<{ className?: string }>;
  current?: boolean;
  badge?: string | number;
  children?: NavigationItem[];
}

interface SidebarProps {
  className?: string;
}

export function Sidebar({ className }: SidebarProps) {
  const { auth } = usePage<PageProps>().props;
  if (auth && auth.user) {
    console.log(
      'Current User Role in Sidebar (Detailed):',
      auth.user.role,
      'User Object:',
      auth.user
    );
  } else {
    console.log('Auth or User object is not available in Sidebar.');
  }
  const currentUrl = usePage().url || window.location.pathname;
  const [expandedItems, setExpandedItems] = useState<string[]>([]);

  const toggleExpanded = (itemName: string) => {
    setExpandedItems(prev =>
      prev.includes(itemName) ? prev.filter(name => name !== itemName) : [...prev, itemName]
    );
  };

  const getNavigationItems = (): NavigationItem[] => {
    const userRole = auth.user?.role || 'employee'; // Default to 'employee' if role is null

    const getDashboardHref = (role: string | null | undefined): string => {
      switch (role) {
        case 'system_admin':
          return '/admin';
        case 'transport_officer':
          return route('transport-officer.dashboard');
        case 'operational_admin':
          return '/operational-admin-dashboard';
        case 'driver':
          return '/driver-dashboard';
        case 'employee':
          return '/employee-dashboard';
        default:
          return '/dashboard'; // Fallback
      }
    };

    const dashboardHref = getDashboardHref(userRole);

    const baseItems: NavigationItem[] = [
      {
        name: 'Dashboard',
        href: dashboardHref,
        icon: Home,
        current: currentUrl === dashboardHref,
      },
    ];

    switch (userRole) {
      case 'system_admin':
        return [
          ...baseItems,
          {
            name: 'User Management',
            href: '/admin/users',
            icon: Users,
            current: currentUrl.startsWith('/admin/users'),
            children: [
              { name: 'All Users', href: '/admin/users', icon: Users },
              { name: 'Add User', href: '/admin/users/create', icon: Users },
              { name: 'Roles & Permissions', href: '/admin/roles', icon: Shield },
              { name: 'User Sessions', href: '/sessions', icon: Shield },
            ],
          },
          {
            name: 'System Monitoring',
            href: '/admin/system',
            icon: Activity,
            current: currentUrl.startsWith('/admin/system'),
            children: [
              { name: 'System Health', href: '/admin/system/health', icon: Activity },
              { name: 'Performance Metrics', href: '/admin/system/performance', icon: Cpu },
              { name: 'Database Status', href: '/admin/system/database', icon: Database },
              { name: 'Server Resources', href: '/admin/system/resources', icon: Server },
            ],
          },
          {
            name: 'Security & Audit',
            href: '/admin/security',
            icon: Shield,
            current: currentUrl.startsWith('/admin/security'),
            badge: '2', // This would come from real security alerts
            children: [
              {
                name: 'Security Events',
                href: '/admin/security/events',
                icon: AlertTriangle,
                badge: '2',
              },
              { name: 'Audit Logs', href: '/admin/security/audit', icon: Eye },
              { name: 'Failed Logins', href: '/admin/security/failed-logins', icon: Lock },
              { name: 'Access Control', href: '/admin/security/access', icon: Shield },
            ],
          },
          {
            name: 'System Configuration',
            href: '/admin/config',
            icon: Settings,
            current: currentUrl.startsWith('/admin/config'),
            children: [
              { name: 'Application Settings', href: '/admin/config/application', icon: Settings },
              { name: 'Email Configuration', href: '/admin/config/email', icon: Network },
              { name: 'Backup Settings', href: '/admin/config/backup', icon: HardDrive },
              { name: 'Maintenance Mode', href: '/admin/config/maintenance', icon: Wrench },
            ],
          },
          {
            name: 'Database Management',
            href: '/admin/database',
            icon: Database,
            current: currentUrl.startsWith('/admin/database'),
            children: [
              { name: 'Database Overview', href: '/admin/database/overview', icon: Database },
              { name: 'Query Performance', href: '/admin/database/queries', icon: Activity },
              { name: 'Backup Management', href: '/admin/database/backups', icon: HardDrive },
              { name: 'Migration Status', href: '/admin/database/migrations', icon: Settings },
            ],
          },
          {
            name: 'System Reports',
            href: '/admin/reports',
            icon: FileText,
            current: currentUrl.startsWith('/admin/reports'),
            children: [
              { name: 'Usage Analytics', href: '/admin/reports/usage', icon: BarChart3 },
              { name: 'Error Reports', href: '/admin/reports/errors', icon: AlertTriangle },
              { name: 'Performance Reports', href: '/admin/reports/performance', icon: Activity },
              { name: 'Security Reports', href: '/admin/reports/security', icon: Shield },
            ],
          },
          {
            name: 'Support & Maintenance',
            href: '/admin/support',
            icon: HelpCircle,
            current: currentUrl.startsWith('/admin/support'),
            children: [
              { name: 'System Logs', href: '/admin/support/logs', icon: Terminal },
              { name: 'Error Tracking', href: '/admin/support/errors', icon: AlertTriangle },
              { name: 'Support Tickets', href: '/admin/support/tickets', icon: HelpCircle },
              { name: 'System Diagnostics', href: '/admin/support/diagnostics', icon: Cpu },
            ],
          },
        ];

      case 'transport_officer':
        return [
          {
            name: 'Dashboard',
            href: route('transport-officer.dashboard'),
            icon: Home,
            current: currentUrl === route('transport-officer.dashboard'),
          },

          {
            name: 'Driver Management',
            href: '/drivers',
            icon: Users,
            current: currentUrl.startsWith('/drivers'),
            children: [
              { name: 'All Drivers', href: '/drivers', icon: Users },
              { name: 'Add Driver', href: '/drivers/create', icon: Users },
              { name: 'License Tracking', href: '/licenses', icon: FileText },
              { name: 'Training Management', href: '/training-management', icon: UserCheck }, // New
            ],
          },
          {
            name: 'Assignment Management',
            href: '/driver-assignment',
            icon: ClipboardList,
            current: currentUrl.startsWith('/driver-assignment'),
            children: [
              {
                name: 'Active Assignments',
                href: '/driver-assignment/current-assignments',
                icon: ClipboardList,
              },
              {
                name: 'Create Assignment',
                href: '/driver-assignment/create-assignment',
                icon: ClipboardList,
              },
              { name: 'Requests', href: '/driver-assignment/requests', icon: ClipboardList }, // Pending approvals from DashboardService
              { name: 'Conflicts', href: '/conflict-management', icon: AlertTriangle }, // New
            ],
          },
          {
            name: 'Fuel & Budget',
            href: '/fuel-cards',
            icon: Fuel,
            current: currentUrl.startsWith('/fuel-cards') || currentUrl.startsWith('/budgets'),
            children: [
              { name: 'Fuel Card Management', href: '/fuel-cards', icon: Fuel },
              { name: 'Budget Tracking', href: '/budgets', icon: Landmark }, // New
            ],
          },
          {
            name: 'Pool Management',
            href: '/pools',
            icon: MapPin,
            current: currentUrl.startsWith('/pools'),
          },
          {
            name: 'Route Optimization',
            href: '/route-optimization',
            icon: Route,
            current: currentUrl.startsWith('/route-optimization'),
          },
          {
            name: 'Emergency Response',
            href: '/emergency-response',
            icon: AlertTriangle,
            current: currentUrl.startsWith('/emergency-response'),
          },
          {
            name: 'Notifications',
            href: '/notifications',
            icon: Bell,
            current: currentUrl.startsWith('/notifications'),
            badge: '!', // Placeholder for unread notifications count
          },
          {
            name: 'Analytics & Reports',
            href: '/analytics',
            icon: BarChart3,
            current: currentUrl.startsWith('/analytics'),
            children: [
              { name: 'Analytics Dashboard', href: '/analytics', icon: BarChart3 },
              { name: 'Generate Reports', href: '/reports', icon: FileText },
            ],
          },
        ];

      case 'operational_admin':
        return [
          {
            name: 'Dashboard',
            href: '/operational-admin-dashboard',
            icon: Home,
            current: currentUrl === '/operational-admin-dashboard',
          },
          {
            name: 'Fleet Operations',
            href: '/dashboard/operations',
            icon: Truck,
            current: currentUrl.startsWith('/dashboard/operations'),
            children: [
              {
                name: 'Vehicle Assignments',
                href: '/dashboard/operations/assignments',
                icon: ClipboardList,
              },
              {
                name: 'Maintenance Schedule',
                href: '/dashboard/operations/maintenance',
                icon: Wrench,
              },
              { name: 'Allocations', href: '/dashboard/operations/allocations', icon: MapPin },
            ],
          },
          {
            name: 'Requests',
            href: '/dashboard/requests',
            icon: ClipboardList,
            current: currentUrl.startsWith('/dashboard/requests'),
            badge: '3', // This would come from props or API
          },
          {
            name: 'Analytics & Reports',
            href: '/analytics',
            icon: BarChart3,
            current: currentUrl.startsWith('/analytics'),
          },
        ];

      case 'driver':
        return [
          {
            name: 'My Dashboard',
            href: '/driver-dashboard',
            icon: Home,
            current: currentUrl === '/driver-dashboard',
          },
          {
            name: 'Maintenance',
            href: '/dashboard/maintenance',
            icon: Wrench,
            current: currentUrl.startsWith('/dashboard/maintenance'),
            children: [
              { name: 'Report Issue', href: '/dashboard/maintenance/report', icon: AlertTriangle },
              {
                name: 'Maintenance History',
                href: '/dashboard/maintenance/history',
                icon: FileText,
              },
            ],
          },
          {
            name: 'Schedule',
            href: '/dashboard/schedule',
            icon: Calendar,
            current: currentUrl.startsWith('/dashboard/schedule'),
          },
        ];

      case 'employee':
        return [
          {
            name: 'My Dashboard',
            href: '/employee-dashboard',
            icon: Home,
            current: currentUrl === '/employee-dashboard',
          },
          {
            name: 'Vehicle Requests',
            href: '/dashboard/requests',
            icon: ClipboardList,
            current: currentUrl.startsWith('/dashboard/requests'),
            children: [
              { name: 'My Requests', href: '/dashboard/requests', icon: ClipboardList },
              { name: 'New Request', href: '/dashboard/requests/create', icon: ClipboardList },
            ],
          },
        ];

      default:
        return baseItems;
    }
  };

  const renderNavigationItem = (item: NavigationItem, level = 0) => {
    const hasChildren = item.children && item.children.length > 0;
    const isExpanded = expandedItems.includes(item.name);
    const Icon = item.icon;

    return (
      <div key={item.name}>
        <div className={cn('group relative', level > 0 && 'ml-4')}>
          {hasChildren ? (
            <Button
              variant='ghost'
              className={cn(
                'w-full justify-start gap-3 h-10 px-3 cursor-pointer transition-colors',
                item.current && 'bg-primary text-primary-foreground hover:bg-primary/90',
                !item.current && 'hover:bg-accent hover:text-accent-foreground'
              )}
              onClick={() => toggleExpanded(item.name)}
            >
              <Icon className='h-4 w-4 shrink-0' />
              <span className='flex-1 text-left'>{item.name}</span>
              {item.badge && (
                <Badge variant='secondary' className='ml-auto'>
                  {item.badge}
                </Badge>
              )}
              {hasChildren &&
                (isExpanded ? (
                  <ChevronDown className='h-4 w-4 shrink-0' />
                ) : (
                  <ChevronRight className='h-4 w-4 shrink-0' />
                ))}
            </Button>
          ) : (
            <Link href={item.href}>
              <Button
                variant='ghost'
                className={cn(
                  'w-full justify-start gap-3 h-10 px-3 cursor-pointer transition-colors',
                  item.current && 'bg-primary text-primary-foreground hover:bg-primary/90',
                  !item.current && 'hover:bg-accent hover:text-accent-foreground'
                )}
              >
                <Icon className='h-4 w-4 shrink-0' />
                <span className='flex-1 text-left'>{item.name}</span>
                {item.badge && (
                  <Badge variant='secondary' className='ml-auto'>
                    {item.badge}
                  </Badge>
                )}
              </Button>
            </Link>
          )}
        </div>

        {hasChildren && isExpanded && (
          <div className='mt-1 space-y-1'>
            {item.children!.map(child => renderNavigationItem(child, level + 1))}
          </div>
        )}
      </div>
    );
  };

  const navigation = getNavigationItems();

  return (
    <div className={cn('flex h-full w-64 flex-col bg-card border-r', className)}>
      {/* Logo/Header */}
      <div className='flex h-16 items-center justify-center border-b px-6'>
        <div className='flex items-center gap-2'>
          <Car className='h-6 w-6 text-primary' />
          <span className='text-lg font-bold'>Admin Dashboard</span>
        </div>
      </div>

      {/* Navigation */}
      <nav className='flex-1 space-y-1 p-4 overflow-y-auto'>
        {navigation.map(item => renderNavigationItem(item))}
      </nav>

      {/* User info at bottom */}
      <div className='border-t p-4'>
        <div className='space-y-3'>
          <div className='flex items-center gap-3'>
            <div className='flex h-8 w-8 items-center justify-center rounded-full bg-primary text-primary-foreground text-sm font-medium'>
              {auth.user.name.charAt(0).toUpperCase()}
            </div>
            <div className='flex-1 min-w-0'>
              <p className='text-sm font-medium truncate'>{auth.user.name}</p>
              <p className='text-xs text-muted-foreground truncate'>{auth.user.personal_number}</p>
            </div>
          </div>
          <div className='flex gap-2'>
            <Link href='/sessions'>
              <Button
                variant='ghost'
                size='sm'
                className='text-xs cursor-pointer hover:bg-accent hover:text-accent-foreground transition-colors'
              >
                Sessions
              </Button>
            </Link>
            <Link
              href='/logout'
              method='post'
              as='button'
              className='inline-flex items-center justify-center whitespace-nowrap rounded-md text-xs font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 hover:bg-accent hover:text-accent-foreground h-8 px-3 cursor-pointer'
            >
              Logout
            </Link>
          </div>
        </div>
      </div>
    </div>
  );
}
