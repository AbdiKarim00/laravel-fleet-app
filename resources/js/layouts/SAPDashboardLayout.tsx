import React, { useState, ReactNode } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';
import SearchInput from '@/components/search/SearchInput';
import { SearchResult } from '@/components/search/SearchResults';
import { searchService } from '@/services/searchService';
import SAPUserNav from '@/components/sap/SAPUserNav';
// MessageCenter removed - focusing on core fleet management functionality
import {
  Menu,
  Shield,
  Users,
  Car,
  BarChart3,
  FileText,
  Key,
  Activity,
  AlertTriangle,
  ChevronRight,
} from 'lucide-react';

interface SAPDashboardLayoutProps {
  title: string;
  subtitle?: string;
  breadcrumbs?: Array<{ label: string; href?: string }>;
  actions?: ReactNode;
  children: ReactNode;
}

interface NavigationItem {
  label: string;
  href: string;
  icon: ReactNode;
  active?: boolean;
  children?: NavigationItem[];
}

export default function SAPDashboardLayout({
  title,
  subtitle,
  breadcrumbs = [],
  actions,
  children,
}: SAPDashboardLayoutProps) {
  const { auth } = usePage<PageProps>().props;
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
  const [sidebarOpen, setSidebarOpen] = useState(false);

  // Search state
  const [searchResults, setSearchResults] = useState<SearchResult[]>([]);
  const [searchLoading, setSearchLoading] = useState(false);

  // Get user role for dynamic routing
  const userRole = auth.user?.role?.toLowerCase() || 'user';
  const basePath = `/${userRole === 'system_admin' ? 'admin' : userRole}`;

  const navigation: NavigationItem[] = [
    {
      label: 'Dashboard',
      href: `/${basePath}`,
      icon: <BarChart3 className='sap-nav-item-icon' />,
      active: false,
    },
    {
      label: 'Fleet Management',
      href: `/${basePath}/vehicles`,
      icon: <Car className='sap-nav-item-icon' />,
      active: false,
    },
    {
      label: 'User Management',
      href: `/${basePath}/users`,
      icon: <Users className='sap-nav-item-icon' />,
      active: false,
    },
    {
      label: 'Access Requests',
      href: `/${basePath}/access-requests`,
      icon: <Key className='sap-nav-item-icon' />,
      children: [
        {
          label: 'Pending Requests',
          href: `/${basePath}/access-requests`,
          icon: <AlertTriangle className='sap-nav-item-icon' />,
        },
        {
          label: 'Request History',
          href: `/${basePath}/access-requests/history`,
          icon: <Activity className='sap-nav-item-icon' />,
        },
      ],
    },
    {
      label: 'Security',
      href: `/${basePath}/security`,
      icon: <Shield className='sap-nav-item-icon' />,
      children: [
        {
          label: 'Access Control',
          href: `/${basePath}/security/access`,
          icon: <Key className='sap-nav-item-icon' />,
        },
        {
          label: 'Security Events',
          href: `/${basePath}/security/events`,
          icon: <AlertTriangle className='sap-nav-item-icon' />,
        },
        {
          label: 'Audit Logs',
          href: `/${basePath}/security/audit`,
          icon: <Activity className='sap-nav-item-icon' />,
        },
      ],
    },
    {
      label: 'Reports',
      href: `/${basePath}/reports`,
      icon: <FileText className='sap-nav-item-icon' />,
      active: false,
    },
  ];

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

  const renderNavigationItem = (item: NavigationItem, level = 0) => {
    const currentPath = window.location.pathname;
    const isActive =
      currentPath === item.href ||
      (item.children && item.children.some(child => currentPath === child.href));
    const isChildActive = item.children && item.children.some(child => currentPath === child.href);

    return (
      <div key={item.href}>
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
    <>
      <Head title={title} />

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

            <Link href='/admin' className='sap-header-logo'>
              <img src='/storage/logo-sdatims.png' alt='Logo' />
              <h1 className='sap-header-title'>Fleet Management System</h1>
            </Link>
          </div>

          <div className='sap-header-right flex items-center space-x-2'>
            <SearchInput
              onSearch={handleSearch}
              results={searchResults}
              isLoading={searchLoading}
            />
            <SAPUserNav />
          </div>
        </header>

        {/* Sidebar Navigation */}
        <aside className='sap-sidebar'>
          <nav className='sap-nav'>
            <div className='sap-nav-section'>
              <div className='sap-nav-section-title'>Main Navigation</div>
              {navigation.map(item => renderNavigationItem(item))}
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
    </>
  );
}
