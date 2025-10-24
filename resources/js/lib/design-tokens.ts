/**
 * Design Tokens for Fleet Management System
 * 
 * This file contains all the design tokens used throughout the application.
 * These tokens are synchronized with the CSS custom properties defined in app.css
 */

export const colors = {
  // Base semantic colors
  background: 'hsl(var(--background))',
  foreground: 'hsl(var(--foreground))',
  card: 'hsl(var(--card))',
  cardForeground: 'hsl(var(--card-foreground))',
  popover: 'hsl(var(--popover))',
  popoverForeground: 'hsl(var(--popover-foreground))',
  primary: 'hsl(var(--primary))',
  primaryForeground: 'hsl(var(--primary-foreground))',
  secondary: 'hsl(var(--secondary))',
  secondaryForeground: 'hsl(var(--secondary-foreground))',
  muted: 'hsl(var(--muted))',
  mutedForeground: 'hsl(var(--muted-foreground))',
  accent: 'hsl(var(--accent))',
  accentForeground: 'hsl(var(--accent-foreground))',
  destructive: 'hsl(var(--destructive))',
  destructiveForeground: 'hsl(var(--destructive-foreground))',
  border: 'hsl(var(--border))',
  input: 'hsl(var(--input))',
  ring: 'hsl(var(--ring))',

  // Fleet Management specific colors
  fleet: {
    primary: 'hsl(var(--fleet-primary))',
    secondary: 'hsl(var(--fleet-secondary))',
    accent: 'hsl(var(--fleet-accent))',
    warning: 'hsl(var(--fleet-warning))',
    success: 'hsl(var(--fleet-success))',
    info: 'hsl(var(--fleet-info))',
  },

  // Status colors
  status: {
    available: 'hsl(var(--status-available))',
    assigned: 'hsl(var(--status-assigned))',
    maintenance: 'hsl(var(--status-maintenance))',
    retired: 'hsl(var(--status-retired))',
    damaged: 'hsl(var(--status-damaged))',
  },

  // Chart colors
  chart: {
    1: 'hsl(var(--chart-1))',
    2: 'hsl(var(--chart-2))',
    3: 'hsl(var(--chart-3))',
    4: 'hsl(var(--chart-4))',
    5: 'hsl(var(--chart-5))',
  },

  // Sidebar colors
  sidebar: {
    background: 'hsl(var(--sidebar-background))',
    foreground: 'hsl(var(--sidebar-foreground))',
    primary: 'hsl(var(--sidebar-primary))',
    primaryForeground: 'hsl(var(--sidebar-primary-foreground))',
    accent: 'hsl(var(--sidebar-accent))',
    accentForeground: 'hsl(var(--sidebar-accent-foreground))',
    border: 'hsl(var(--sidebar-border))',
    ring: 'hsl(var(--sidebar-ring))',
  },
} as const

export const spacing = {
  xs: '0.25rem',    // 4px
  sm: '0.5rem',     // 8px
  md: '1rem',       // 16px
  lg: '1.5rem',     // 24px
  xl: '2rem',       // 32px
  '2xl': '3rem',    // 48px
  '3xl': '4rem',    // 64px
  '4xl': '6rem',    // 96px
  '5xl': '8rem',    // 128px
} as const

export const borderRadius = {
  none: '0',
  sm: 'calc(var(--radius) - 4px)',
  md: 'calc(var(--radius) - 2px)',
  lg: 'var(--radius)',
  xl: 'calc(var(--radius) + 4px)',
  full: '9999px',
} as const

export const fontSize = {
  xs: ['0.75rem', { lineHeight: '1rem' }],
  sm: ['0.875rem', { lineHeight: '1.25rem' }],
  base: ['1rem', { lineHeight: '1.5rem' }],
  lg: ['1.125rem', { lineHeight: '1.75rem' }],
  xl: ['1.25rem', { lineHeight: '1.75rem' }],
  '2xl': ['1.5rem', { lineHeight: '2rem' }],
  '3xl': ['1.875rem', { lineHeight: '2.25rem' }],
  '4xl': ['2.25rem', { lineHeight: '2.5rem' }],
  '5xl': ['3rem', { lineHeight: '1' }],
} as const

export const fontWeight = {
  thin: '100',
  extralight: '200',
  light: '300',
  normal: '400',
  medium: '500',
  semibold: '600',
  bold: '700',
  extrabold: '800',
  black: '900',
} as const

export const shadows = {
  sm: '0 1px 2px 0 rgb(0 0 0 / 0.05)',
  md: '0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1)',
  lg: '0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1)',
  xl: '0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1)',
  '2xl': '0 25px 50px -12px rgb(0 0 0 / 0.25)',
  fleet: '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)',
  fleetLg: '0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05)',
} as const

export const animation = {
  duration: {
    fast: '150ms',
    normal: '300ms',
    slow: '500ms',
  },
  easing: {
    linear: 'linear',
    in: 'cubic-bezier(0.4, 0, 1, 1)',
    out: 'cubic-bezier(0, 0, 0.2, 1)',
    inOut: 'cubic-bezier(0.4, 0, 0.2, 1)',
  },
} as const

export const breakpoints = {
  sm: '640px',
  md: '768px',
  lg: '1024px',
  xl: '1280px',
  '2xl': '1536px',
} as const

// Fleet Management specific design tokens
export const fleet = {
  // Vehicle status colors mapping
  vehicleStatusColors: {
    available: colors.status.available,
    assigned: colors.status.assigned,
    maintenance: colors.status.maintenance,
    retired: colors.status.retired,
    damaged: colors.status.damaged,
  },

  // Driver status colors mapping
  driverStatusColors: {
    active: colors.status.available,
    inactive: colors.status.retired,
    on_leave: colors.status.maintenance,
    suspended: colors.status.damaged,
  },

  // Request status colors mapping
  requestStatusColors: {
    pending: colors.status.maintenance,
    approved: colors.status.available,
    rejected: colors.status.damaged,
    completed: colors.status.available,
    cancelled: colors.status.retired,
  },

  // Common component sizes
  componentSizes: {
    button: {
      sm: { height: '2rem', padding: '0 0.75rem', fontSize: fontSize.sm },
      md: { height: '2.5rem', padding: '0 1rem', fontSize: fontSize.base },
      lg: { height: '3rem', padding: '0 1.5rem', fontSize: fontSize.lg },
    },
    input: {
      sm: { height: '2rem', padding: '0 0.75rem', fontSize: fontSize.sm },
      md: { height: '2.5rem', padding: '0 0.75rem', fontSize: fontSize.base },
      lg: { height: '3rem', padding: '0 1rem', fontSize: fontSize.lg },
    },
  },

  // Layout dimensions
  layout: {
    sidebarWidth: '16rem',
    sidebarCollapsedWidth: '4rem',
    headerHeight: '4rem',
    maxContentWidth: '1200px',
  },
} as const

// Type definitions for better TypeScript support
export type ColorToken = keyof typeof colors
export type SpacingToken = keyof typeof spacing
export type BorderRadiusToken = keyof typeof borderRadius
export type FontSizeToken = keyof typeof fontSize
export type FontWeightToken = keyof typeof fontWeight
export type ShadowToken = keyof typeof shadows
export type BreakpointToken = keyof typeof breakpoints