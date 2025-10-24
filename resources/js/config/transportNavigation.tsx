import React from 'react';
import {
  BarChart3,
  Car,
  Users,
  ClipboardList,
  Wrench,
  Truck,
  PlusCircle,
  List,
  CheckCircle,
  AlertTriangle,
  FileText,
  CreditCard,
  Settings,
  Activity,
  Shield,
  Calendar,
  MapPin,
  Archive,
  TrendingUp,
} from 'lucide-react';
import type { NavigationConfig, NavigationItem } from '@/layouts/DashboardLayout';

/**
 * Transport Navigation Configuration
 * 
 * This configuration defines the navigation structure for transport officers,
 * following the same patterns and component structure as the admin dashboard.
 * It includes role-based access control and hierarchical navigation items.
 */
export const transportNavigationConfig: NavigationConfig = {
  sectionTitle: "Transport Navigation",
  homeRoute: "/transport",
  logoConfig: {
    icon: React.createElement(Truck, { size: 32 }),
    title: "Transport Operations",
    href: "/transport"
  },
  items: [
    {
      label: 'Transport Dashboard',
      href: '/transport',
      icon: React.createElement(BarChart3, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
    },
    {
      label: 'Fleet Management',
      href: '/transport/vehicles',
      icon: React.createElement(Car, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
      children: [
        {
          label: 'Archived Vehicles',
          href: '/transport/vehicles/archived',
          icon: React.createElement(AlertTriangle, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
      ],
    },
    {
      label: 'Driver Management',
      href: '/transport/drivers',
      icon: React.createElement(Users, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
      children: [
        {
          label: 'Driver Training',
          href: '/transport/drivers/training',
          icon: React.createElement(Users, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Performance Reviews',
          href: '/transport/drivers/performance',
          icon: React.createElement(TrendingUp, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Certifications',
          href: '/transport/drivers/certifications',
          icon: React.createElement(CheckCircle, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Training Schedule',
          href: '/transport/drivers/training/schedule',
          icon: React.createElement(Calendar, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
      ],
    },
    {
      label: 'Assignment Management',
      href: '/transport/assignments',
      icon: React.createElement(ClipboardList, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
      children: [
        {
          label: 'Resource Allocation',
          href: '/transport/assignments/allocation',
          icon: React.createElement(Users, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Trip Tracking',
          href: '/transport/assignments/tracking',
          icon: React.createElement(MapPin, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Assignment Closure',
          href: '/transport/assignments/closure',
          icon: React.createElement(Archive, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Reports & Analytics',
          href: '/transport/assignments/reports',
          icon: React.createElement(TrendingUp, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
      ],
    },
    {
      label: 'Maintenance',
      href: '/transport/maintenance',
      icon: React.createElement(Wrench, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
      children: [
        {
          label: 'Schedule Maintenance',
          href: '/transport/maintenance/schedule',
          icon: React.createElement(PlusCircle, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Active Maintenance',
          href: '/transport/maintenance/active',
          icon: React.createElement(Activity, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Maintenance History',
          href: '/transport/maintenance/history',
          icon: React.createElement(List, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Service Providers',
          href: '/transport/service-providers',
          icon: React.createElement(Users, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
      ],
    },
    {
      label: 'Parts Inventory',
      href: '/transport/inventory',
      icon: React.createElement(Archive, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
      children: [
        {
          label: 'Inventory Overview',
          href: '/transport/inventory',
          icon: React.createElement(List, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Add Parts',
          href: '/transport/inventory/add',
          icon: React.createElement(PlusCircle, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Stock Alerts',
          href: '/transport/inventory/alerts',
          icon: React.createElement(AlertTriangle, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Inventory Reports',
          href: '/transport/inventory/reports',
          icon: React.createElement(FileText, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
      ],
    },
    {
      label: 'Vehicle Disposal',
      href: '/transport/disposal',
      icon: React.createElement(Archive, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
      children: [
        {
          label: 'Disposal Requests',
          href: '/transport/disposal',
          icon: React.createElement(List, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Create Disposal',
          href: '/transport/disposal/create',
          icon: React.createElement(PlusCircle, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Approval Workflow',
          href: '/transport/disposal/approvals',
          icon: React.createElement(CheckCircle, { className: 'sap-nav-item-icon' }),
          roles: ['operational_admin', 'system_admin'],
        },
      ],
    },
    {
      label: 'Safety & Compliance',
      href: '/transport/safety',
      icon: React.createElement(Shield, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
      children: [
        {
          label: 'Safety Dashboard',
          href: '/transport/safety',
          icon: React.createElement(Shield, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Incident Reports',
          href: '/transport/safety/incidents',
          icon: React.createElement(AlertTriangle, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Compliance Tracking',
          href: '/transport/safety/compliance',
          icon: React.createElement(CheckCircle, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
      ],
    },

    {
      label: 'Fuel Management',
      href: '/transport/fuel',
      icon: React.createElement(CreditCard, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
      children: [
        {
          label: 'Fuel Cards',
          href: '/transport/fuel/cards',
          icon: React.createElement(CreditCard, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Transactions',
          href: '/transport/fuel/transactions',
          icon: React.createElement(List, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Fuel Reports',
          href: '/transport/fuel/reports',
          icon: React.createElement(FileText, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
      ],
    },
    {
      label: 'Reports & Analytics',
      href: '/transport/reports',
      icon: React.createElement(FileText, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
      children: [
        {
          label: 'Fleet Reports',
          href: '/transport/reports/fleet',
          icon: React.createElement(FileText, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Driver Reports',
          href: '/transport/reports/drivers',
          icon: React.createElement(FileText, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Compliance Reports',
          href: '/transport/reports/compliance',
          icon: React.createElement(Shield, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Utilization Reports',
          href: '/transport/reports/utilization',
          icon: React.createElement(BarChart3, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
      ],
    },
    {
      label: 'Transport Settings',
      href: '/transport/settings',
      icon: React.createElement(Settings, { className: 'sap-nav-item-icon' }),
      roles: ['transport_officer', 'operational_admin', 'system_admin'],
      children: [
        {
          label: 'Fleet Configuration',
          href: '/transport/settings/fleet',
          icon: React.createElement(Settings, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
        {
          label: 'Driver Policies',
          href: '/transport/settings/policies',
          icon: React.createElement(Shield, { className: 'sap-nav-item-icon' }),
          roles: ['operational_admin', 'system_admin'],
        },
        {
          label: 'Notification Settings',
          href: '/transport/settings/notifications',
          icon: React.createElement(Settings, { className: 'sap-nav-item-icon' }),
          roles: ['transport_officer', 'operational_admin', 'system_admin'],
        },
      ],
    },
  ],
};

/**
 * Role-based navigation filtering utility
 * 
 * Filters navigation items based on user roles, following the same
 * access control patterns as the admin dashboard.
 */
export const filterNavigationByRole = (
  items: NavigationItem[],
  userRole: string | undefined
): NavigationItem[] => {
  if (!userRole) {
    return [];
  }

  return items
    .filter(item => {
      // If no roles are specified, item is accessible to all
      if (!item.roles || item.roles.length === 0) {
        return true;
      }
      // Check if user role is in the allowed roles
      return item.roles.includes(userRole);
    })
    .map(item => ({
      ...item,
      // Recursively filter children if they exist
      children: item.children 
        ? filterNavigationByRole(item.children, userRole)
        : undefined,
    }))
    .filter(item => {
      // Remove items that have children but no accessible children after filtering
      if (item.children) {
        return item.children.length > 0;
      }
      return true;
    });
};

/**
 * Get filtered transport navigation configuration for a specific user role
 * 
 * This function returns a navigation configuration with items filtered
 * based on the user's role, maintaining the same structure as the admin dashboard.
 */
export const getTransportNavigationForRole = (userRole: string | undefined): NavigationConfig => {
  return {
    ...transportNavigationConfig,
    items: filterNavigationByRole(transportNavigationConfig.items, userRole),
  };
};

/**
 * Transport navigation roles definition
 * 
 * Defines the available roles for transport navigation access control,
 * following the same role hierarchy as the admin dashboard.
 */
export const TRANSPORT_ROLES = {
  TRANSPORT_OFFICER: 'transport_officer',
  OPERATIONAL_ADMIN: 'operational_admin',
  SYSTEM_ADMIN: 'system_admin',
} as const;

export type TransportRole = typeof TRANSPORT_ROLES[keyof typeof TRANSPORT_ROLES];