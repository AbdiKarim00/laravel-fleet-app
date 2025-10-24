/**
 * Shared TypeScript types and interfaces for SAP components
 * 
 * This file contains standardized types and interfaces used across SAP components
 * to ensure consistency and type safety throughout the component library.
 */

// Base component types
export type Size = 'sm' | 'md' | 'lg';
export type Variant = 'primary' | 'secondary' | 'ghost' | 'action';
export type Status = 'success' | 'warning' | 'error' | 'info';
export type ActionType = 'approve' | 'reject' | 'implement' | 'view' | 'delete';

// Common component props
export interface BaseComponentProps {
  className?: string;
  style?: React.CSSProperties;
  children?: React.ReactNode;
}

// Button-specific types
export interface ButtonProps extends BaseComponentProps {
  variant?: Variant;
  size?: Size;
  loading?: boolean;
  icon?: React.ReactNode;
  actionType?: ActionType;
  fullWidth?: boolean;
  asChild?: boolean;
}

// Input-specific types
export interface InputProps extends BaseComponentProps, React.InputHTMLAttributes<HTMLInputElement> {
  icon?: React.ReactNode;
  helperText?: string;
  error?: string;
  label?: string;
}

// Card-specific types
export interface CardProps extends BaseComponentProps {
  title?: string;
  subtitle?: string;
  actions?: React.ReactNode;
  icon?: React.ReactNode;
  onClick?: () => void;
  onMouseEnter?: (e: React.MouseEvent<HTMLDivElement>) => void;
  onMouseLeave?: (e: React.MouseEvent<HTMLDivElement>) => void;
}

// Badge-specific types
export interface BadgeProps extends BaseComponentProps {
  variant?: Status | 'primary' | 'secondary' | 'neutral';
  size?: 'sm' | 'md';
}

// Alert-specific types
export interface AlertProps extends BaseComponentProps {
  variant?: Status;
  title?: string;
  message: string;
  actionText?: string;
  onAction?: () => void;
  dismissible?: boolean;
  onDismiss?: () => void;
}

// Form-specific types
export interface FormProps extends BaseComponentProps, React.FormHTMLAttributes<HTMLFormElement> {
  // Add form-specific props here
}

// Select-specific types
export interface SelectOption {
  value: string;
  label: string;
}

export interface SelectProps extends BaseComponentProps, React.SelectHTMLAttributes<HTMLSelectElement> {
  options?: SelectOption[];
  label?: string;
  helperText?: string;
  error?: string;
}

// Table-specific types
export interface TableColumn {
  key: string;
  label: string;
  sortable?: boolean;
  render?: (value: any, row: any) => React.ReactNode;
}

export interface TableProps extends BaseComponentProps {
  data: any[];
  columns: TableColumn[];
  loading?: boolean;
  onSort?: (column: string, direction: 'asc' | 'desc') => void;
  onRowClick?: (row: any) => void;
}

// Modal-specific types
export interface ModalProps extends BaseComponentProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  title?: string;
  description?: string;
  footer?: React.ReactNode;
}

// Tab-specific types
export interface TabProps extends BaseComponentProps {
  value: string;
  active?: boolean;
  disabled?: boolean;
  onClick?: () => void;
}

// Progress-specific types
export interface ProgressProps extends BaseComponentProps {
  value: number;
  max?: number;
  variant?: Status;
}

// Toggle-specific types
export interface ToggleProps extends BaseComponentProps {
  checked?: boolean;
  onCheckedChange?: (checked: boolean) => void;
  disabled?: boolean;
}

// Checkbox-specific types
export interface CheckboxProps extends BaseComponentProps {
  checked?: boolean;
  onCheckedChange?: (checked: boolean) => void;
  disabled?: boolean;
  label?: string;
}

// Date picker-specific types
export interface DatePickerProps extends BaseComponentProps {
  value?: Date;
  onChange?: (date: Date | undefined) => void;
  placeholder?: string;
  disabled?: boolean;
  error?: string;
}

// File upload-specific types
export interface FileUploadProps extends BaseComponentProps {
  onFileSelect?: (files: FileList | null) => void;
  accept?: string;
  multiple?: boolean;
  disabled?: boolean;
}

// Common utility types
export type ComponentSize = 'sm' | 'md' | 'lg';
export type ComponentVariant = 'primary' | 'secondary' | 'ghost' | 'action' | 'success' | 'warning' | 'error' | 'info';

// Design token types
export type ColorToken = 'primary' | 'secondary' | 'success' | 'warning' | 'error' | 'info' | 'background' | 'foreground';
export type SpacingToken = 'xs' | 'sm' | 'md' | 'lg' | 'xl' | '2xl' | '3xl' | '4xl' | '5xl';
export type BorderRadiusToken = 'none' | 'sm' | 'md' | 'lg' | 'xl' | 'full';

// Error handling types
export interface ComponentError {
  message: string;
  code?: string;
  timestamp: Date;
}

export interface ErrorBoundaryProps {
  fallback?: React.ReactNode;
  onError?: (error: Error, errorInfo: React.ErrorInfo) => void;
}

// Event handler types
export type ClickHandler = (event: React.MouseEvent) => void;
export type ChangeHandler = (event: React.ChangeEvent) => void;
export type FocusHandler = (event: React.FocusEvent) => void;
export type KeyboardHandler = (event: React.KeyboardEvent) => void;

// Utility types
export type Optional<T, K extends keyof T> = Pick<Partial<T>, K> & Omit<T, K>;
export type RequiredExcept<T, K extends keyof T> = Pick<Required<T>, K> & Omit<T, K>;

// Component state types
export type LoadingState = 'idle' | 'loading' | 'success' | 'error';
export type ValidationState = 'valid' | 'invalid' | 'pending';

// Async component types
export interface AsyncComponentProps<T> {
  data?: T;
  loading?: boolean;
  error?: ComponentError;
  onRetry?: () => void;
}