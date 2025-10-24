import type { NavigationItem } from '@/layouts/DashboardLayout';

/**
 * Navigation utility functions for transport dashboard
 * 
 * These utilities help with navigation state management and follow
 * the same patterns as the admin dashboard for consistency.
 */

/**
 * Check if a navigation item is currently active based on the current path
 * 
 * This function implements the same active state logic as the admin dashboard,
 * supporting both exact matches and hierarchical path matching.
 */
export const isNavigationItemActive = (
  item: NavigationItem,
  currentPath: string
): boolean => {
  if (!item.href) {
    return false;
  }

  // Exact match
  const isExactMatch = currentPath === item.href;
  
  // Check if any child is active
  const isChildActive = item.children && item.children.some(child => 
    isNavigationItemActive(child, currentPath)
  );
  
  // Hierarchical match (current path starts with item href)
  const isHierarchicalMatch = 
    item.href !== '/' &&
    currentPath.startsWith(item.href) &&
    (currentPath === item.href || currentPath[item.href.length] === '/');

  return isExactMatch || isChildActive || isHierarchicalMatch;
};

/**
 * Get the active navigation path for breadcrumb generation
 * 
 * Returns an array of navigation items that lead to the current path,
 * following the same breadcrumb logic as the admin dashboard.
 */
export const getActiveNavigationPath = (
  items: NavigationItem[],
  currentPath: string,
  path: NavigationItem[] = []
): NavigationItem[] => {
  for (const item of items) {
    const currentItemPath = [...path, item];
    
    if (item.href === currentPath) {
      return currentItemPath;
    }
    
    if (item.children) {
      const childPath = getActiveNavigationPath(
        item.children,
        currentPath,
        currentItemPath
      );
      
      if (childPath.length > 0) {
        return childPath;
      }
    }
  }
  
  return [];
};

/**
 * Find a navigation item by its href
 * 
 * Recursively searches through navigation items to find one with matching href.
 */
export const findNavigationItemByHref = (
  items: NavigationItem[],
  href: string
): NavigationItem | null => {
  for (const item of items) {
    if (item.href === href) {
      return item;
    }
    
    if (item.children) {
      const found = findNavigationItemByHref(item.children, href);
      if (found) {
        return found;
      }
    }
  }
  
  return null;
};

/**
 * Get all navigation items as a flat array
 * 
 * Useful for search functionality and navigation item enumeration.
 */
export const flattenNavigationItems = (
  items: NavigationItem[]
): NavigationItem[] => {
  const flattened: NavigationItem[] = [];
  
  const flatten = (navItems: NavigationItem[]) => {
    navItems.forEach(item => {
      flattened.push(item);
      if (item.children) {
        flatten(item.children);
      }
    });
  };
  
  flatten(items);
  return flattened;
};

/**
 * Generate navigation breadcrumbs from current path
 * 
 * Creates breadcrumb items following the same format as the admin dashboard.
 */
export const generateNavigationBreadcrumbs = (
  items: NavigationItem[],
  currentPath: string
): Array<{ label: string; href?: string }> => {
  const activePath = getActiveNavigationPath(items, currentPath);
  
  return activePath.map((item, index) => ({
    label: item.label,
    href: index < activePath.length - 1 ? item.href : undefined,
  }));
};

/**
 * Check if user has access to a navigation item based on roles
 * 
 * Implements the same role-based access control as the admin dashboard.
 */
export const hasNavigationAccess = (
  item: NavigationItem,
  userRole?: string
): boolean => {
  if (!item.roles || item.roles.length === 0) {
    return true; // No roles specified means accessible to all
  }
  
  if (!userRole) {
    return false; // No user role means no access to role-restricted items
  }
  
  return item.roles.includes(userRole);
};

/**
 * Get navigation statistics for debugging and monitoring
 * 
 * Provides insights into navigation structure and accessibility.
 */
export const getNavigationStats = (
  items: NavigationItem[],
  userRole?: string
) => {
  const allItems = flattenNavigationItems(items);
  const accessibleItems = allItems.filter(item => 
    hasNavigationAccess(item, userRole)
  );
  
  return {
    totalItems: allItems.length,
    accessibleItems: accessibleItems.length,
    restrictedItems: allItems.length - accessibleItems.length,
    topLevelItems: items.length,
    itemsWithChildren: items.filter(item => item.children && item.children.length > 0).length,
  };
};

/**
 * Validate navigation configuration structure
 * 
 * Ensures navigation configuration follows expected patterns and structure.
 */
export const validateNavigationConfig = (items: NavigationItem[]): {
  isValid: boolean;
  errors: string[];
} => {
  const errors: string[] = [];
  
  const validateItem = (item: NavigationItem, path: string = '') => {
    const itemPath = path ? `${path} > ${item.label || 'unnamed'}` : (item.label || 'unnamed');
    
    // Check required properties
    if (!item.label) {
      errors.push(`Missing label for item at ${path || 'root'}`);
    }
    
    if (!item.icon) {
      errors.push(`Missing icon for item at ${itemPath}`);
    }
    
    // Check href for leaf items (items without children)
    if (!item.children && !item.href) {
      errors.push(`Missing href for leaf item at ${itemPath}`);
    }
    
    // Validate children recursively
    if (item.children && item.children.length > 0) {
      item.children.forEach(child => validateItem(child, itemPath));
    }
  };
  
  items.forEach(item => validateItem(item));
  
  return {
    isValid: errors.length === 0,
    errors,
  };
};