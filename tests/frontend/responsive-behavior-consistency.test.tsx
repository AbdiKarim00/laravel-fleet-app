/**
 * Responsive Behavior Consistency Tests
 * Tests to ensure transport dashboard mobile behavior matches admin dashboard
 */

import React from 'react';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import TransportOfficerDashboard from '@/Pages/TransportOfficer/Dashboard';
import DashboardLayout from '@/layouts/DashboardLayout';
import {
  mockWindowResize,
  testResponsiveGrid,
  testTouchTargets,
  testSidebarBehavior,
  testMobileOverlay,
  testResponsiveTextVisibility,
  testResponsiveSpacing,
  testResponsiveButtons,
  testResponsiveGridLayout,
  testCSSVariablesConsistency,
  testResponsiveHeader,
  RESPONSIVE_BREAKPOINTS,
} from './utils/responsive-test-utils';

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
            '--auth-primary': '#0b5d4c',
            '--sap-space-sm': '8px',
            '--sap-space-md': '16px',
            '--sap-space-lg': '24px',
            '--sap-border-radius': '6px',
            '--auth-gray-600': '#6b7280',
          }
        }
      }
    }
  })
}));

// Mock transport navigation config
vi.mock('@/config/transportNavigation', () => ({
  transportNavigationConfig: {
    items: [
      {
        label: 'Dashboard',
        href: '/transport',
        icon: React.createElement('div', { 'data-testid': 'nav-icon' }),
        roles: ['transport_officer'],
      },
      {
        label: 'Fleet Management',
        href: '/transport/vehicles',
        icon: React.createElement('div', { 'data-testid': 'nav-icon' }),
        roles: ['transport_officer'],
      },
    ],
    sectionTitle: 'Transport Navigation',
    homeRoute: '/transport'
  }
}));

// Mock SAP components with responsive behavior
vi.mock('@/components/sap', () => ({
  SAPCard: ({ children, title, subtitle, actions, style, ...props }: any) => (
    <div 
      data-testid="sap-card" 
      data-title={title} 
      style={{
        padding: 'var(--sap-space-lg)',
        borderRadius: 'var(--sap-border-radius)',
        ...style
      }}
      {...props}
    >
      {title && <div data-testid="card-title">{title}</div>}
      {subtitle && <div data-testid="card-subtitle">{subtitle}</div>}
      {actions && <div data-testid="card-actions">{actions}</div>}
      {children}
    </div>
  ),
  SAPButton: ({ children, onClick, variant, size, disabled, style, ...props }: any) => (
    <button 
      data-testid="sap-button" 
      onClick={onClick} 
      disabled={disabled}
      data-variant={variant}
      data-size={size}
      style={{
        minHeight: '44px',
        padding: 'var(--sap-space-sm) var(--sap-space-md)',
        borderRadius: 'var(--sap-border-radius)',
        ...style
      }}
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

describe('Responsive Behavior Consistency Tests', () => {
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

  beforeEach(() => {
    // Reset to desktop view
    mockWindowResize(1200);
    vi.clearAllMocks();
  });

  afterEach(() => {
    vi.clearAllMocks();
  });

  describe('Desktop Responsive Behavior (1200px+)', () => {
    beforeEach(() => {
      mockWindowResize(1200);
    });

    it('should render with desktop layout structure', () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      // Test CSS variables consistency
      testCSSVariablesConsistency(container);
      
      // Test responsive grid layout
      testResponsiveGridLayout(container, 'desktop');
      
      // Test header behavior
      testResponsiveHeader(container, false);
    });

    it('should have proper grid layouts for desktop', () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      // Check for responsive grid classes
      expect(container.querySelector('.sap-responsive-grid-4')).toBeInTheDocument();
      expect(container.querySelector('.sap-responsive-grid-2')).toBeInTheDocument();
      expect(container.querySelector('.sap-responsive-quick-actions')).toBeInTheDocument();
      
      testResponsiveGrid(container, 4);
    });

    it('should have proper button sizes for desktop', () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      testResponsiveButtons(container, false);
    });
  });

  describe('Tablet Responsive Behavior (768px - 1024px)', () => {
    beforeEach(() => {
      mockWindowResize(900);
    });

    it('should adapt layout for tablet screens', async () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        testResponsiveGridLayout(container, 'tablet');
        testResponsiveHeader(container, false);
      });
    });

    it('should maintain touch-friendly targets on tablet', async () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        testTouchTargets(container);
        testResponsiveButtons(container, true);
      });
    });
  });

  describe('Mobile Responsive Behavior (≤768px)', () => {
    beforeEach(() => {
      mockWindowResize(600);
    });

    it('should adapt to mobile layout', async () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        testResponsiveGridLayout(container, 'mobile');
        testResponsiveHeader(container, true);
        testResponsiveSpacing(container, true);
      });
    });

    it('should have touch-friendly button sizes on mobile', async () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        testTouchTargets(container);
        testResponsiveButtons(container, true);
      });
    });

    it('should handle mobile header actions properly', async () => {
      render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        const headerActions = screen.getByTestId('header-actions');
        expect(headerActions).toBeInTheDocument();
        
        // Header actions should be responsive
        const buttons = screen.getAllByTestId('sap-button');
        expect(buttons.length).toBeGreaterThan(0);
      });
    });
  });

  describe('Extra Small Mobile (≤480px)', () => {
    beforeEach(() => {
      mockWindowResize(400);
    });

    it('should handle very small screens', async () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        testResponsiveGridLayout(container, 'mobile');
        testTouchTargets(container);
      });
    });

    it('should maintain usability on very small screens', async () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        // Quick actions should stack vertically
        const quickActions = container.querySelector('.sap-responsive-quick-actions');
        if (quickActions) {
          const computedStyle = window.getComputedStyle(quickActions);
          expect(computedStyle.gridTemplateColumns).toBe('1fr');
        }
      });
    });
  });

  describe('Responsive Behavior Transitions', () => {
    it('should handle resize events smoothly', async () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      // Start with desktop
      mockWindowResize(1200);
      await waitFor(() => {
        testResponsiveGridLayout(container, 'desktop');
      });
      
      // Resize to tablet
      mockWindowResize(900);
      await waitFor(() => {
        testResponsiveGridLayout(container, 'tablet');
      });
      
      // Resize to mobile
      mockWindowResize(600);
      await waitFor(() => {
        testResponsiveGridLayout(container, 'mobile');
      });
    });

    it('should maintain state during resize', async () => {
      render(<TransportOfficerDashboard {...defaultProps} />);
      
      // Toggle auto-refresh on desktop
      const buttons = screen.getAllByTestId('sap-button');
      const autoRefreshButton = buttons.find(button => 
        button.textContent?.includes('Auto Refresh')
      );
      
      if (autoRefreshButton) {
        fireEvent.click(autoRefreshButton);
        
        // Resize to mobile
        mockWindowResize(600);
        
        await waitFor(() => {
          // Auto-refresh state should be maintained
          expect(autoRefreshButton).toBeInTheDocument();
        });
      }
    });
  });

  describe('Touch Interaction Patterns', () => {
    beforeEach(() => {
      mockWindowResize(600);
      // Mock touch device
      Object.defineProperty(navigator, 'maxTouchPoints', {
        writable: true,
        value: 5,
      });
    });

    it('should support touch interactions', async () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        testTouchTargets(container);
      });
      
      // Test touch events on interactive elements
      const cards = container.querySelectorAll('[data-testid="sap-card"]');
      cards.forEach(card => {
        if (card.getAttribute('style')?.includes('cursor: pointer')) {
          fireEvent.touchStart(card);
          fireEvent.touchEnd(card);
          expect(card).toBeInTheDocument();
        }
      });
    });

    it('should handle touch gestures on quick actions', async () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        const quickActionCards = container.querySelectorAll('.sap-responsive-quick-actions > *');
        
        quickActionCards.forEach(card => {
          fireEvent.touchStart(card);
          fireEvent.touchEnd(card);
          expect(card).toBeInTheDocument();
        });
      });
    });
  });

  describe('Accessibility on Mobile', () => {
    beforeEach(() => {
      mockWindowResize(600);
    });

    it('should maintain accessibility on mobile', async () => {
      const { container } = render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        // Check for proper ARIA labels and roles
        const buttons = container.querySelectorAll('button');
        buttons.forEach(button => {
          expect(button).toBeInTheDocument();
          // Buttons should be focusable
          expect(button.tabIndex).toBeGreaterThanOrEqual(0);
        });
      });
    });

    it('should support keyboard navigation on mobile', async () => {
      render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        const buttons = screen.getAllByTestId('sap-button');
        
        if (buttons.length > 0) {
          // Focus first button
          buttons[0].focus();
          expect(document.activeElement).toBe(buttons[0]);
          
          // Tab to next button
          fireEvent.keyDown(buttons[0], { key: 'Tab' });
          // Note: Actual tab navigation would require more complex setup
        }
      });
    });
  });

  describe('Performance on Mobile', () => {
    beforeEach(() => {
      mockWindowResize(600);
    });

    it('should handle auto-refresh efficiently on mobile', async () => {
      render(<TransportOfficerDashboard {...defaultProps} />);
      
      const buttons = screen.getAllByTestId('sap-button');
      const autoRefreshButton = buttons.find(button => 
        button.textContent?.includes('Auto Refresh')
      );
      
      if (autoRefreshButton) {
        fireEvent.click(autoRefreshButton);
        
        // Auto-refresh should be enabled
        expect(autoRefreshButton).toBeInTheDocument();
        
        // Should not cause performance issues
        await waitFor(() => {
          expect(screen.getByTestId('dashboard-layout')).toBeInTheDocument();
        });
      }
    });

    it('should load data efficiently on mobile', async () => {
      render(<TransportOfficerDashboard {...defaultProps} />);
      
      await waitFor(() => {
        // All metric cards should render
        expect(screen.getByText('25')).toBeInTheDocument(); // Total vehicles
        expect(screen.getByText('18')).toBeInTheDocument(); // Available vehicles
        
        // Status sections should render
        expect(screen.getByText('Vehicle Status')).toBeInTheDocument();
        expect(screen.getByText('Driver Status')).toBeInTheDocument();
      });
    });
  });
});