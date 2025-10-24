/**
 * Responsive Testing Utilities
 * Provides utilities for testing responsive behavior consistency between admin and transport dashboards
 */

export interface ResponsiveBreakpoints {
  mobile: number;
  tablet: number;
  desktop: number;
  largeDesktop: number;
}

export const RESPONSIVE_BREAKPOINTS: ResponsiveBreakpoints = {
  mobile: 768,
  tablet: 1024,
  desktop: 1200,
  largeDesktop: 1400,
};

export const TOUCH_TARGET_MIN_SIZE = 44; // Minimum touch target size in pixels

/**
 * Mock window resize for testing responsive behavior
 */
export const mockWindowResize = (width: number, height: number = 800) => {
  Object.defineProperty(window, 'innerWidth', {
    writable: true,
    configurable: true,
    value: width,
  });
  Object.defineProperty(window, 'innerHeight', {
    writable: true,
    configurable: true,
    value: height,
  });
  
  // Dispatch resize event
  window.dispatchEvent(new Event('resize'));
};

/**
 * Test responsive grid behavior
 */
export const testResponsiveGrid = (container: HTMLElement, expectedColumns: number) => {
  const gridElements = container.querySelectorAll('.sap-responsive-grid-4, .sap-responsive-grid-2, .sap-responsive-quick-actions');
  
  gridElements.forEach(grid => {
    const computedStyle = window.getComputedStyle(grid);
    const gridTemplateColumns = computedStyle.gridTemplateColumns;
    
    if (gridTemplateColumns && gridTemplateColumns !== 'none') {
      const columnCount = gridTemplateColumns.split(' ').length;
      expect(columnCount).toBeLessThanOrEqual(expectedColumns);
    }
  });
};

/**
 * Test touch target sizes
 */
export const testTouchTargets = (container: HTMLElement) => {
  const interactiveElements = container.querySelectorAll('button, a, [role="button"], .sap-nav-item, .sap-action-btn');
  
  interactiveElements.forEach(element => {
    const rect = element.getBoundingClientRect();
    const computedStyle = window.getComputedStyle(element);
    
    // Check minimum width and height
    const minWidth = Math.max(rect.width, parseInt(computedStyle.minWidth) || 0);
    const minHeight = Math.max(rect.height, parseInt(computedStyle.minHeight) || 0);
    
    expect(minWidth).toBeGreaterThanOrEqual(TOUCH_TARGET_MIN_SIZE);
    expect(minHeight).toBeGreaterThanOrEqual(TOUCH_TARGET_MIN_SIZE);
  });
};

/**
 * Test sidebar responsive behavior
 */
export const testSidebarBehavior = (container: HTMLElement, isMobile: boolean) => {
  const sidebar = container.querySelector('.sap-sidebar');
  const shell = container.querySelector('.sap-shell');
  
  if (sidebar && shell) {
    const sidebarStyle = window.getComputedStyle(sidebar);
    const shellStyle = window.getComputedStyle(shell);
    
    if (isMobile) {
      // On mobile, sidebar should be positioned fixed and initially hidden
      expect(sidebarStyle.position).toBe('fixed');
      expect(sidebarStyle.left).toBe('-100%' || '0px'); // Either hidden or shown
    } else {
      // On desktop, sidebar should be part of grid layout
      expect(shellStyle.gridTemplateAreas).toContain('sidebar');
    }
  }
};

/**
 * Test mobile overlay behavior
 */
export const testMobileOverlay = (container: HTMLElement, shouldExist: boolean) => {
  const overlay = container.querySelector('.fixed.inset-0.bg-black.bg-opacity-50');
  
  if (shouldExist) {
    expect(overlay).toBeInTheDocument();
  } else {
    expect(overlay).not.toBeInTheDocument();
  }
};

/**
 * Test responsive text visibility
 */
export const testResponsiveTextVisibility = (container: HTMLElement, isMobile: boolean) => {
  const navItemTexts = container.querySelectorAll('.sap-nav-item-text');
  const sectionTitles = container.querySelectorAll('.sap-nav-section-title');
  
  [...navItemTexts, ...sectionTitles].forEach(element => {
    const computedStyle = window.getComputedStyle(element);
    
    if (isMobile) {
      // On mobile/collapsed, text should be hidden
      expect(computedStyle.opacity).toBe('0');
      expect(computedStyle.width).toBe('0px');
    } else {
      // On desktop, text should be visible
      expect(computedStyle.opacity).toBe('1');
      expect(computedStyle.width).not.toBe('0px');
    }
  });
};

/**
 * Test responsive spacing and padding
 */
export const testResponsiveSpacing = (container: HTMLElement, isMobile: boolean) => {
  const content = container.querySelector('.sap-content');
  const pageHeader = container.querySelector('.sap-page-header');
  
  if (content) {
    const contentStyle = window.getComputedStyle(content);
    const expectedPadding = isMobile ? '16px' : '24px'; // var(--sap-space-md) vs var(--sap-space-lg)
    
    expect(contentStyle.padding).toBe(expectedPadding);
  }
  
  if (pageHeader) {
    const headerStyle = window.getComputedStyle(pageHeader);
    const expectedPadding = isMobile ? '16px' : '24px';
    
    expect(headerStyle.padding).toBe(expectedPadding);
  }
};

/**
 * Test responsive button behavior
 */
export const testResponsiveButtons = (container: HTMLElement, isMobile: boolean) => {
  const buttons = container.querySelectorAll('.sap-btn, button[data-testid="sap-button"]');
  
  buttons.forEach(button => {
    const computedStyle = window.getComputedStyle(button);
    
    // Check minimum height for touch devices
    const minHeight = parseInt(computedStyle.minHeight) || 0;
    expect(minHeight).toBeGreaterThanOrEqual(isMobile ? TOUCH_TARGET_MIN_SIZE : 36);
    
    // Check padding for touch devices
    if (isMobile) {
      const padding = computedStyle.padding;
      expect(padding).toContain('16px'); // Should have adequate padding for touch
    }
  });
};

/**
 * Test responsive grid layout changes
 */
export const testResponsiveGridLayout = (container: HTMLElement, breakpoint: keyof ResponsiveBreakpoints) => {
  const grids = {
    metrics: container.querySelector('.sap-responsive-grid-4'),
    overview: container.querySelector('.sap-responsive-grid-2'),
    actions: container.querySelector('.sap-responsive-quick-actions'),
  };
  
  Object.entries(grids).forEach(([name, grid]) => {
    if (grid) {
      const computedStyle = window.getComputedStyle(grid);
      const gridTemplateColumns = computedStyle.gridTemplateColumns;
      
      if (gridTemplateColumns && gridTemplateColumns !== 'none') {
        const columnCount = gridTemplateColumns.split(' ').filter(col => col !== 'repeat(auto-fit,').length;
        
        // Expected column counts based on breakpoint
        const expectedColumns = {
          mobile: 1,
          tablet: breakpoint === 'mobile' ? 1 : 2,
          desktop: name === 'metrics' ? 4 : 2,
          largeDesktop: name === 'metrics' ? 4 : 2,
        };
        
        expect(columnCount).toBeLessThanOrEqual(expectedColumns[breakpoint]);
      }
    }
  });
};

/**
 * Test consistent CSS variables usage
 */
export const testCSSVariablesConsistency = (container: HTMLElement) => {
  const elements = container.querySelectorAll('*');
  const requiredVariables = [
    '--sap-space-sm',
    '--sap-space-md',
    '--sap-space-lg',
    '--sap-border-radius',
    '--auth-primary',
    '--auth-gray-600',
  ];
  
  // Check that CSS variables are available in computed styles
  const rootStyle = window.getComputedStyle(document.documentElement);
  
  requiredVariables.forEach(variable => {
    const value = rootStyle.getPropertyValue(variable);
    expect(value).toBeTruthy();
  });
};

/**
 * Test responsive header behavior
 */
export const testResponsiveHeader = (container: HTMLElement, isMobile: boolean) => {
  const headerTitle = container.querySelector('.sap-header-title');
  const headerActions = container.querySelector('[data-testid="header-actions"]');
  
  if (headerTitle) {
    const titleStyle = window.getComputedStyle(headerTitle);
    
    if (isMobile && window.innerWidth <= 480) {
      // On very small screens, title might be hidden
      expect(titleStyle.display).toBe('none' || 'block');
    } else {
      expect(titleStyle.display).not.toBe('none');
    }
  }
  
  if (headerActions) {
    const actionsStyle = window.getComputedStyle(headerActions);
    
    // Header actions should be responsive
    expect(actionsStyle.display).toBe('flex');
    expect(actionsStyle.flexWrap).toBe('wrap');
  }
};