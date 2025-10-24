import React, { useState, ReactNode } from 'react';
import { Head, Link, usePage, router } from '@inertiajs/react';
import { route } from 'ziggy-js';
import { PageProps } from '@/types';
import SessionManager from '@/components/SessionManager';
import { FlashMessages } from '@/components/FlashMessages';
import { ToastProvider } from '@/components/sap/toast/ToastProvider';
import SAPToast from '@/components/sap/toast/SAPToast';
import SearchInput from '@/components/search/SearchInput';
import { SearchResult } from '@/components/search/SearchResults';
import { searchService } from '@/services/searchService';
// MessageCenter removed - focusing on core fleet management functionality
import ProfileDropdown from '@/components/profile/ProfileDropdown';
import { LogoutConfirmationModal } from '@/components/modals/LogoutConfirmationModal';
import { useLogoutModal } from '@/hooks/useLogoutModal';
import {
  Menu,
  Shield,
  Users,
  BarChart3,
  FileText,
  Key,
  Activity,
  Wrench,
  AlertTriangle,
  ChevronRight,
  Home,
  Settings,
  LogOut,
  ClipboardList,
  Truck,
  List,
  PlusCircle,
  Bell,
  User,
  BarChart2,
  CreditCard,
} from 'lucide-react';

export interface NavigationItem {
  label: string;
  href?: string; // Made optional to support parent items that only have children
  icon: ReactNode;
  children?: NavigationItem[];
  roles?: string[];
}

export interface BreadcrumbItem {
  label: string;
  href?: string;
}

export interface NavigationConfig {
  items: NavigationItem[];
  sectionTitle: string;
  homeRoute: string;
  logoConfig?: {
    icon: ReactNode;
    title: string;
    href: string;
  };
}

interface DashboardLayoutProps {
  title: string;
  subtitle?: string;
  breadcrumbs?: BreadcrumbItem[];
  actions?: ReactNode;
  children: ReactNode;
  renderHeaderActions?: () => ReactNode;
  user?: {
    id: number;
    name: string;
    email: string;
    [key: string]: any;
  };
  // New props for role-based configuration
  navigationConfig?: NavigationConfig;
  dashboardType?: 'admin' | 'transport' | 'operational';
  basePath?: string;
}

export default function DashboardLayout({
  title,
  subtitle,
  breadcrumbs = [],
  actions,
  renderHeaderActions,
  children,
  navigationConfig,
  dashboardType = 'admin',
  basePath = '/admin',
}: DashboardLayoutProps) {
  const { tenant, auth } = usePage<PageProps>().props;
  const user = auth?.user;
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
  const [sidebarOpen, setSidebarOpen] = useState(false);

  // Logout modal state
  const {
    isOpen: isLogoutModalOpen,
    closeModal: closeLogoutModal,
    handleLogoutClick,
  } = useLogoutModal();

  // Search state
  const [searchResults, setSearchResults] = useState<SearchResult[]>([]);
  const [searchLoading, setSearchLoading] = useState(false);

  // Default Admin Navigation Configuration
  const defaultAdminNavigationConfig: NavigationConfig = {
    sectionTitle: 'Main Navigation',
    homeRoute: '/admin',
    logoConfig: {
      icon: <Shield size={32} />,
      title: 'System Administration',
      href: '/admin'
    },
    items: [
      {
        label: 'System Dashboard',
        href: '/admin',
        icon: <BarChart3 className='sap-nav-item-icon' />,
        roles: ['system_admin', 'operational_admin'],
      },
      {
        label: 'User Management',
        href: '/admin/users',
        icon: <Users className='sap-nav-item-icon' />,
        roles: ['system_admin', 'operational_admin'],
        children: [
          {
            label: 'Users',
            href: '/admin/users',
            icon: <Users className='sap-nav-item-icon' />,
          },
          {
            label: 'Roles',
            href: '/admin/roles',
            icon: <Shield className='sap-nav-item-icon' />,
          },
        ],
      },
      {
        label: 'Access Requests',
        href: '/admin/access-requests',
        icon: <Key className='sap-nav-item-icon' />,
        roles: ['system_admin'],
        children: [
          {
            label: 'Pending Requests',
            href: '/admin/access-requests',
            icon: <AlertTriangle className='sap-nav-item-icon' />,
          },
          {
            label: 'Request History',
            href: '/admin/access-requests/history',
            icon: <Activity className='sap-nav-item-icon' />,
          },
        ],
      },
      {
        label: 'Security Monitoring',
        href: '/admin/security/dashboard',
        icon: <Shield className='sap-nav-item-icon' />,
        roles: ['system_admin', 'operational_admin'],
        children: [
          {
            label: 'Security Dashboard',
            href: '/admin/security/dashboard',
            icon: <Shield className='sap-nav-item-icon' />,
          },
          {
            label: 'Access Control',
            href: '/admin/security/access',
            icon: <Key className='sap-nav-item-icon' />,
          },
          {
            label: 'Security Events',
            href: '/admin/security/events',
            icon: <AlertTriangle className='sap-nav-item-icon' />,
          },
          {
            label: 'Audit Logs',
            href: '/admin/security/audit',
            icon: <Activity className='sap-nav-item-icon' />,
          },
        ],
      },
      {
        label: 'System Monitoring',
        href: '/admin/system/health',
        icon: <Activity className='sap-nav-item-icon' />,
        roles: ['system_admin', 'operational_admin'],
        children: [
          {
            label: 'System Health',
            href: '/admin/system/health',
            icon: <Activity className='sap-nav-item-icon' />,
          },
          {
            label: 'SAP System Monitor',
            href: '/admin/system/sap',
            icon: <Activity className='sap-nav-item-icon' />,
          },
          {
            label: 'Performance',
            href: '/admin/system/performance',
            icon: <Activity className='sap-nav-item-icon' />,
          },
          {
            label: 'Database',
            href: '/admin/system/database',
            icon: <Activity className='sap-nav-item-icon' />,
          },
        ],
      },
      {
        label: 'System Configuration',
        href: '/admin/config/application',
        icon: <Settings className='sap-nav-item-icon' />,
        roles: ['system_admin', 'operational_admin'],
        children: [
          {
            label: 'Application',
            href: '/admin/config/application',
            icon: <Settings className='sap-nav-item-icon' />,
          },
          {
            label: 'Branding',
            href: '/admin/config/branding',
            icon: <Settings className='sap-nav-item-icon' />,
          },
          {
            label: 'Email',
            href: '/admin/config/email',
            icon: <Settings className='sap-nav-item-icon' />,
          },
          {
            label: 'Backup',
            href: '/admin/config/backup',
            icon: <Settings className='sap-nav-item-icon' />,
          },
          {
            label: 'Maintenance',
            href: '/admin/config/maintenance',
            icon: <Settings className='sap-nav-item-icon' />,
          },
        ],
      },
      {
        label: 'System Reports',
        href: '/admin/reports',
        icon: <FileText className='sap-nav-item-icon' />,
        roles: ['system_admin', 'operational_admin'],
      },
    ],
  };

  // Use provided navigation config or default admin config
  const currentNavigationConfig = navigationConfig || defaultAdminNavigationConfig;

  const canAccess = (item: NavigationItem) => {
    if (!item.roles) {
      return true; // If no roles are specified, the item is accessible to all.
    }
    return user?.role && item.roles.includes(user.role);
  };

  const handleSearch = async (query: string) => {
    setSearchLoading(true);
    try {
      const results = await searchService.search(query);
      setSearchResults(results);
    } catch (error) {
      console.error('Search failed:', error);
      setSearchResults([]);
    } finally {
      setSearchLoading(false);
    }
  };

  const toggleSidebar = () => {
    if (window.innerWidth <= 768) {
      setSidebarOpen(!sidebarOpen);
    } else {
      setSidebarCollapsed(!sidebarCollapsed);
    }
  };

  // Enhanced responsive behavior handling
  React.useEffect(() => {
    const handleResize = () => {
      const width = window.innerWidth;
      
      // Close mobile sidebar when resizing to desktop
      if (width > 768 && sidebarOpen) {
        setSidebarOpen(false);
      }
    };

    // Add event listener
    window.addEventListener('resize', handleResize);

    return () => {
      window.removeEventListener('resize', handleResize);
    };
  }, [sidebarOpen]);

  const renderNavigationItem = (item: NavigationItem, level = 0) => {
    const currentPath = window.location.pathname;
    const isExactMatch = currentPath === item.href;
    const isChildActive =
      item.children &&
      item.children.some(child => {
        // Check if the current path starts with the child's href and is not just the root
        return (
          currentPath.startsWith(child.href) &&
          (currentPath === child.href || currentPath[child.href.length] === '/')
        );
      });
    const isActive =
      isExactMatch ||
      isChildActive ||
      (item.href !== '/' &&
        currentPath.startsWith(item.href) &&
        (currentPath === item.href || currentPath[item.href.length] === '/'));

    if (!canAccess(item)) {
      return null; // Don't render if the user doesn't have access
    }

    return (
      <div key={`${item.href}-${item.label}`}>
        <Link
          href={item.href}
          className={`sap-nav-item ${isActive ? 'active' : ''}`}
          style={{ paddingLeft: `${16 + level * 16}px` }}
        >
          {item.icon}
          <span className='sap-nav-item-text'>{item.label}</span>
        </Link>
        {item.children && (isActive || isChildActive) && (
          <div>{item.children.map(child => renderNavigationItem(child, level + 1))}</div>
        )}
      </div>
    );
  };

  return (
    <ToastProvider>
      <Head title={title}>
        {/* Tenant Branding CSS */}
        {tenant?.branding && (
          <style>{`
            :root {
              ${Object.entries(tenant.branding.css_variables)
                .map(([key, value]) => `${key}: ${value};`)
                .join('\n              ')}
            }
          `}</style>
        )}
        {/* Tenant Favicon */}
        {tenant?.branding?.favicon_url && (
          <link rel='icon' type='image/x-icon' href={tenant.branding.favicon_url} />
        )}
      </Head>
      <SessionManager />

      <div
        className={`sap-shell ${sidebarCollapsed ? 'sidebar-collapsed' : ''} ${sidebarOpen ? 'sidebar-open' : ''}`}
      >
        {/* Header Bar */}
        <header className='sap-header'>
          <div className='sap-header-left'>
            <button
              className='sap-header-toggle'
              onClick={toggleSidebar}
              aria-label='Toggle navigation'
            >
              <Menu size={20} />
            </button>

            <Link href={currentNavigationConfig.homeRoute} className='sap-header-logo'>
              <img
                src={tenant?.branding?.primary_logo_url || '/storage/logo-sdatims.png'}
                alt='Logo'
              />
              <h1 className='sap-header-title'>
                {currentNavigationConfig.logoConfig?.title || tenant?.name || 'Fleet Management System'}
              </h1>
            </Link>
          </div>

          <div className='sap-header-right'>
            <div className='flex items-center space-x-2'>
              {renderHeaderActions && renderHeaderActions()}
              <SearchInput
                onSearch={handleSearch}
                results={searchResults}
                isLoading={searchLoading}
              />
              {/* ProfileDropdown placed immediately after SearchInput */}
              <ProfileDropdown user={user} />
            </div>
          </div>
        </header>

        {/* Sidebar Navigation */}
        <aside className='sap-sidebar'>
          <nav className='sap-nav'>
            <div className='sap-nav-section'>
              <div className='sap-nav-section-title'>{currentNavigationConfig.sectionTitle}</div>
              {currentNavigationConfig.items.map(item => renderNavigationItem(item))}
            </div>

            {/* Sign Out Section */}
            <div className='sap-nav-section sap-nav-footer'>
              <button
                onClick={handleLogoutClick}
                className='sap-nav-item sap-nav-signout'
                title='Sign Out'
              >
                <LogOut className='sap-nav-item-icon' />
                <span className='sap-nav-item-text'>Sign Out</span>
              </button>
            </div>
          </nav>
        </aside>

        {/* Main Content */}
        <main className='sap-content'>
          {/* Page Header */}
          <div className='sap-page-header'>
            <div className='sap-page-header-top'>
              <div className='sap-page-header-content'>
                {breadcrumbs.length > 0 && (
                  <nav className='sap-breadcrumb' aria-label='Breadcrumb'>
                    <Link
                      href={currentNavigationConfig.homeRoute}
                      className='sap-breadcrumb-item'
                    >
                      <Home size={12} />
                      {dashboardType === 'transport' ? 'Transport' : 'Admin'}
                    </Link>
                    <ChevronRight size={12} className='sap-breadcrumb-separator' />
                    {breadcrumbs.map((crumb, index) => (
                      <React.Fragment key={index}>
                        {crumb.href ? (
                          <Link href={crumb.href} className='sap-breadcrumb-item'>
                            {crumb.label}
                          </Link>
                        ) : (
                          <span className='sap-breadcrumb-item'>{crumb.label}</span>
                        )}
                        {index < breadcrumbs.length - 1 && (
                          <ChevronRight size={12} className='sap-breadcrumb-separator' />
                        )}
                      </React.Fragment>
                    ))}
                  </nav>
                )}

                <h1 className='sap-page-title'>{title}</h1>
                {subtitle && <p className='sap-page-subtitle'>{subtitle}</p>}
              </div>

              {actions && <div className='sap-page-actions'>{actions}</div>}
            </div>
          </div>

          {/* Page Content */}
          {children}
        </main>
      </div>

      {/* Mobile Sidebar Overlay */}
      {sidebarOpen && (
        <div
          className='fixed inset-0 bg-black bg-opacity-50 z-50 lg:hidden'
          onClick={() => setSidebarOpen(false)}
        />
      )}

      <FlashMessages />
      <SAPToast />

      {/* Logout Confirmation Modal */}
      <LogoutConfirmationModal
        isOpen={isLogoutModalOpen}
        onClose={closeLogoutModal}
        user={
          user
            ? {
                name: user.name,
                email: user.email,
                role: user.role || 'user',
              }
            : undefined
        }
      />
    </ToastProvider>
  );
}
