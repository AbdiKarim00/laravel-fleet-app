import React, { useState, ReactNode } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { PageProps } from '@/types';
import SearchInput from '@/components/search/SearchInput';
import { SearchResult } from '@/components/search/SearchResults';
import { searchService } from '@/services/searchService';
import SAPUserNav from '@/components/sap/SAPUserNav';
import {
  Menu,
  Truck,
  Car,
  Users,
  BarChart3,
  FileText,
  CheckSquare,
  Settings,
  Activity,
  AlertTriangle,
  ChevronRight,
  ChevronDown,
  MapPin,
  Wrench,
  TrendingUp,
} from 'lucide-react';

interface TransportOfficerLayoutProps {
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

export default function TransportOfficerLayout({
  title,
  subtitle,
  breadcrumbs = [],
  actions,
  children,
}: TransportOfficerLayoutProps) {
  const { auth } = usePage<PageProps>().props;
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [expandedItems, setExpandedItems] = useState<string[]>(['fleet']);

  // Search state
  const [searchResults, setSearchResults] = useState<SearchResult[]>([]);
  const [searchLoading, setSearchLoading] = useState(false);

  const navigation: NavigationItem[] = [
    {
      label: 'Dashboard',
      href: '/transport',
      icon: <BarChart3 className='sap-nav-item-icon' />,
    },
    {
      label: 'Fleet Management',
      href: '/transport/vehicles',
      icon: <Car className='sap-nav-item-icon' />,
      children: [
        {
          label: 'All Vehicles',
          href: '/transport/vehicles',
          icon: <Car className='sap-nav-item-icon' />,
        },
        {
          label: 'Add Vehicle',
          href: '/transport/vehicles/create',
          icon: <Car className='sap-nav-item-icon' />,
        },
        {
          label: 'Maintenance',
          href: '/transport/vehicles/maintenance',
          icon: <Wrench className='sap-nav-item-icon' />,
        },
      ],
    },
    {
      label: 'Driver Management',
      href: '/transport/drivers',
      icon: <Users className='sap-nav-item-icon' />,
      children: [
        {
          label: 'All Drivers',
          href: '/transport/drivers',
          icon: <Users className='sap-nav-item-icon' />,
        },
        {
          label: 'Add Driver',
          href: '/transport/drivers/create',
          icon: <Users className='sap-nav-item-icon' />,
        },
        {
          label: 'Performance',
          href: '/transport/drivers/performance',
          icon: <TrendingUp className='sap-nav-item-icon' />,
        },
        {
          label: 'Assignments',
          href: '/transport/assignments',
          icon: <MapPin className='sap-nav-item-icon' />,
          children: [
            {
              label: 'Active Assignments',
              href: '/transport/assignments',
              icon: <MapPin className='sap-nav-item-icon' />,
            },
            {
              label: 'Create Assignment',
              href: '/transport/assignments/create',
              icon: <MapPin className='sap-nav-item-icon' />,
            },
            {
              label: 'Assignment History',
              href: '/transport/assignments/history',
              icon: <Activity className='sap-nav-item-icon' />,
            },
          ],
        },
      ],
    },

    {
      label: 'Reports',
      href: '/transport/reports',
      icon: <FileText className='sap-nav-item-icon' />,
      children: [
        {
          label: 'Fleet Utilization',
          href: '/transport/reports/fleet-utilization',
          icon: <BarChart3 className='sap-nav-item-icon' />,
        },
        {
          label: 'Vehicle Performance',
          href: '/transport/reports/vehicle-performance',
          icon: <TrendingUp className='sap-nav-item-icon' />,
        },
        {
          label: 'Driver Performance',
          href: '/transport/reports/driver-performance',
          icon: <Users className='sap-nav-item-icon' />,
        },
      ],
    },
    {
      label: 'Analytics',
      href: '/transport/analytics',
      icon: <TrendingUp className='sap-nav-item-icon' />,
    },
  ];

  const toggleExpanded = (itemLabel: string) => {
    setExpandedItems(prev =>
      prev.includes(itemLabel)
        ? prev.filter(item => item !== itemLabel)
        : [...prev, itemLabel]
    );
  };

  const handleSearch = async (query: string) => {
    if (!query.trim()) {
      setSearchResults([]);
      return;
    }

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
    
    // Check if this item or any of its nested children are active
    const isActiveRecursive = (navItem: NavigationItem): boolean => {
      if (currentPath === navItem.href) return true;
      if (navItem.children) {
        return navItem.children.some(child => isActiveRecursive(child));
      }
      return false;
    };

    const isActive = isActiveRecursive(item);
    const isChildActive = item.children && item.children.some(child => isActiveRecursive(child));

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
      <Head title={`${title} - Transport Operations`} />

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

            <Link href='/transport' className='sap-header-logo'>
              <Truck size={32} style={{ color: 'var(--auth-primary)' }} />
              <h1 className='sap-header-title'>Transport Operations</h1>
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
              <div className='sap-nav-section-title'>Transport Navigation</div>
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
                <div className='sap-page-header-text'>
                  <h1 className='sap-page-title'>{title}</h1>
                  {subtitle && <p className='sap-page-subtitle'>{subtitle}</p>}
                </div>
                {actions && <div className='sap-page-header-actions'>{actions}</div>}
              </div>
            </div>

            {/* Breadcrumbs */}
            {breadcrumbs.length > 0 && (
              <div className='sap-page-header-bottom'>
                <nav className='sap-breadcrumbs'>
                  {breadcrumbs.map((crumb, index) => (
                    <React.Fragment key={index}>
                      {index > 0 && <ChevronRight size={16} className='sap-breadcrumb-separator' />}
                      {crumb.href ? (
                        <Link href={crumb.href} className='sap-breadcrumb-link'>
                          {crumb.label}
                        </Link>
                      ) : (
                        <span className='sap-breadcrumb-current'>{crumb.label}</span>
                      )}
                    </React.Fragment>
                  ))}
                </nav>
              </div>
            )}
          </div>

          {/* Page Body */}
          <div className='sap-page-body'>{children}</div>
        </main>
      </div>

      {/* Mobile Overlay */}
      {sidebarOpen && (
        <div
          className='sap-mobile-overlay'
          onClick={() => setSidebarOpen(false)}
        />
      )}
    </>
  );
}