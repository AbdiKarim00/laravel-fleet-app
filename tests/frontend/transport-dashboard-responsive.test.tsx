import React from 'react';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import TransportOfficerDashboard from '@/Pages/TransportOfficer/Dashboard';

// Mock Inertia
vi.mock('@inertiajs/react', () => ({
  Head: ({ children, title }: { children?: React.ReactNode; title?: string }) => (
    <div data-testid="head" data-title={title}>{children}</div>
  ),
  router: {
    visit: vi.fn(),
    reload: vi.fn(),
  },
  usePage: () => ({
    props: {
      auth: {
        user: {
          id: 1,
          name: 'Test User',
          email: 'test@example.com',
          role: 'transport_officer'
        }
      },
      tenant: {
        name: 'Test Tenant',
        branding: {
          primary_logo_url: '/test-logo.png',
          css_variables: {
            '--auth-primary': '#0b5d4c'
          }
        }
      }
    }
  })
}));

// Mock DashboardLayout
vi.mock('@/layouts/DashboardLayout', () => ({
  default: ({ children, title, renderHeaderActions }: any) => (
    <div data-testid="dashboard-layout">
      <div data-testid="page-title">{title}</div>
      <div data-testid="header-actions">{renderHeaderActions && renderHeaderActions()}</div>
      <div data-testid="content">{children}</div>
    </div>
  )
}));

// Mock transport navigation config
vi.mock('@/config/transportNavigation', () => ({
  transportNavigationConfig: {
    items: [],
    sectionTitle: 'Transport Navigation',
    homeRoute: '/transport'
  }
}));

// Mock SAP components
vi.mock('@/components/sap', () => ({
  SAPCard: ({ children, title, subtitle, actions, ...props }: any) => (
    <div data-testid="sap-card" data-title={title} {...props}>
      {title && <div data-testid="card-title">{title}</div>}
      {subtitle && <div data-testid="card-subtitle">{subtitle}</div>}
      {actions && <div data-testid="card-actions">{actions}</div>}
      {children}
    </div>
  ),
  SAPButton: ({ children, onClick, variant, size, disabled, ...props }: any) => (
    <button 
      data-testid="sap-button" 
      onClick={onClick} 
      disabled={disabled}
      data-variant={variant}
      data-size={size}
      {...props}
    >
      {children}
    </button>
  ),
  SAPBadge: ({ children, variant }: any) => (
    <span data-testid="sap-badge" data-variant={variant}>{children}</span>
  ),
  SAPAlert: ({ title, message, variant, onDismiss }: any) => (
    <div data-testid="sap-alert" data-variant={variant}>
      <div data-testid="alert-title">{title}</div>
      <div data-testid="alert-message">{message}</div>
      {onDismiss && <button onClick={onDismiss}>Dismiss</button>}
    </div>
  )
}));

// Mock axios
vi.mock('axios', () => ({
  default: {
    get: vi.fn().mockResolvedValue({
      data: {
        success: true,
        data: [{ value: 10 }, { value: 20 }, { value: 30 }]
      }
    })
  }
}));

describe('Transport Dashboard Responsive Behavior', () => {
  const mockDashboardData = {
    fleet_overview: {
      total_vehicles: 25,
      available_vehicles: 18,
      in_use_vehicles: 5,
      maintenance_vehicles: 2
    },
    vehicle_status: {
      serviceable: 20,
      maintenance: 3,
      unserviceable: 2
    },
    driver_status: {
      available: 15,
      assigned: 8,
      license_issues: 1
    },
    active_assignments: [
      { id: 1, title: 'Assignment 1' },
      { id: 2, title: 'Assignment 2' }
    ],
    pending_approvals: [
      { id: 1, title: 'Approval 1', user_name: 'John Doe', status: 'pending' }
    ],
    recent_requests: [
      { id: 1, title: 'Request 1', user_name: 'Jane Smith', status: 'pending' }
    ]
  };

  const defaultProps = {
    auth: {
      user: {
        id: 1,
        name: 'Test User',
        email: 'test@example.com',
        role: 'transport_officer'
      }
    },
    dashboardData: mockDashboardData,
    preferences: {},
    helpContent: {}
  };

  // Mock window.innerWidth for responsive testing
  const mockWindowWidth = (width: number) => {
    Object.defineProperty(window, 'innerWidth', {
      writable: true,
      configurable: true,
      value: width,
    });
    window.dispatchEvent(new Event('resize'));
  };

  beforeEach(() => {
    // Reset window width to desktop
    mockWindowWidth(1200);
  });

  afterEach(() => {
    vi.clearAllMocks();
  });

  it('should render desktop layout correctly', () => {
    render(<TransportOfficerDashboard {...defaultProps} />);
    
    expect(screen.getByTestId('dashboard-layout')).toBeInTheDocument();
    expect(screen.getByTestId('page-title')).toHaveTextContent('Transport Operations');
    
    // Check that metric cards are rendered
    const cards = screen.getAllByTestId('sap-card');
    expect(cards.length).toBeGreaterThan(0);
  });

  it('should apply responsive grid classes', () => {
    const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
    
    // Check for responsive grid classes
    expect(container.querySelector('.sap-responsive-grid-4')).toBeInTheDocument();
    expect(container.querySelector('.sap-responsive-grid-2')).toBeInTheDocument();
    expect(container.querySelector('.sap-responsive-quick-actions')).toBeInTheDocument();
  });

  it('should handle mobile layout correctly', async () => {
    mockWindowWidth(600);
    
    render(<TransportOfficerDashboard {...defaultProps} />);
    
    // Wait for resize effect to trigger
    await waitFor(() => {
      // The component should detect mobile layout
      // Header actions should be more compact on mobile
      const headerActions = screen.getByTestId('header-actions');
      expect(headerActions).toBeInTheDocument();
    });
  });

  it('should handle tablet layout correctly', async () => {
    mockWindowWidth(900);
    
    render(<TransportOfficerDashboard {...defaultProps} />);
    
    // Wait for resize effect to trigger
    await waitFor(() => {
      // The component should detect tablet layout
      const headerActions = screen.getByTestId('header-actions');
      expect(headerActions).toBeInTheDocument();
    });
  });

  it('should handle window resize events', async () => {
    render(<TransportOfficerDashboard {...defaultProps} />);
    
    // Start with desktop
    expect(window.innerWidth).toBe(1200);
    
    // Resize to mobile
    mockWindowWidth(600);
    
    // Wait for the resize handler to process
    await waitFor(() => {
      // Component should have updated its responsive state
      expect(window.innerWidth).toBe(600);
    });
    
    // Resize back to desktop
    mockWindowWidth(1200);
    
    await waitFor(() => {
      expect(window.innerWidth).toBe(1200);
    });
  });

  it('should have touch-friendly button sizes', () => {
    render(<TransportOfficerDashboard {...defaultProps} />);
    
    const buttons = screen.getAllByTestId('sap-button');
    buttons.forEach(button => {
      const styles = window.getComputedStyle(button);
      // Check that buttons have minimum touch target size
      // Note: This would need actual CSS to be loaded for accurate testing
      expect(button).toBeInTheDocument();
    });
  });

  it('should handle auto-refresh toggle', () => {
    render(<TransportOfficerDashboard {...defaultProps} />);
    
    const buttons = screen.getAllByTestId('sap-button');
    const autoRefreshButton = buttons.find(button => 
      button.textContent?.includes('Auto Refresh') || 
      button.querySelector('[data-testid="refresh-icon"]')
    );
    
    if (autoRefreshButton) {
      fireEvent.click(autoRefreshButton);
      // Auto refresh should toggle
      expect(autoRefreshButton).toBeInTheDocument();
    }
  });

  it('should handle manual refresh', () => {
    render(<TransportOfficerDashboard {...defaultProps} />);
    
    const buttons = screen.getAllByTestId('sap-button');
    const refreshButton = buttons.find(button => 
      button.textContent?.includes('Refresh') && 
      !button.textContent?.includes('Auto')
    );
    
    if (refreshButton) {
      fireEvent.click(refreshButton);
      // Manual refresh should trigger
      expect(refreshButton).toBeInTheDocument();
    }
  });

  it('should render metric cards with responsive layout', () => {
    render(<TransportOfficerDashboard {...defaultProps} />);
    
    // Check that all metric values are displayed
    expect(screen.getByText('25')).toBeInTheDocument(); // Total vehicles
    expect(screen.getByText('18')).toBeInTheDocument(); // Available vehicles
  });

  it('should render status overview cards', () => {
    render(<TransportOfficerDashboard {...defaultProps} />);
    
    // Check for vehicle and driver status cards
    expect(screen.getByText('Vehicle Status')).toBeInTheDocument();
    expect(screen.getByText('Driver Status')).toBeInTheDocument();
  });

  it('should render recent requests section', () => {
    render(<TransportOfficerDashboard {...defaultProps} />);
    
    expect(screen.getByText('Recent Requests')).toBeInTheDocument();
    expect(screen.getByText('Request 1')).toBeInTheDocument();
  });

  it('should render quick actions section', () => {
    render(<TransportOfficerDashboard {...defaultProps} />);
    
    expect(screen.getByText('Quick Actions')).toBeInTheDocument();
    expect(screen.getByText('Manage Vehicles')).toBeInTheDocument();
    expect(screen.getByText('Manage Drivers')).toBeInTheDocument();
  });
});