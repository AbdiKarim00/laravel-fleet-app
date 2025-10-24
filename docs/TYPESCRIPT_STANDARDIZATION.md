# TypeScript Standardization for SAP Components

This document outlines the standardized TypeScript types and interfaces implemented for the SAP component library to ensure consistency and type safety across all components.

## Overview

We've created a centralized type definition system to:
1. Ensure consistent prop interfaces across components
2. Reduce code duplication
3. Improve type safety
4. Simplify component development and maintenance

## Shared Types File

All standardized types are defined in `/resources/js/components/sap/types.ts`.

## Base Types

### Component Sizes
```typescript
export type Size = 'sm' | 'md' | 'lg';
```

### Component Variants
```typescript
export type Variant = 'primary' | 'secondary' | 'ghost' | 'action';
export type Status = 'success' | 'warning' | 'error' | 'info';
export type ActionType = 'approve' | 'reject' | 'implement' | 'view' | 'delete';
```

### Base Component Props
```typescript
export interface BaseComponentProps {
  className?: string;
  style?: React.CSSProperties;
  children?: React.ReactNode;
}
```

## Component-Specific Interfaces

### Button Props
```typescript
export interface ButtonProps extends BaseComponentProps {
  variant?: Variant;
  size?: Size;
  loading?: boolean;
  icon?: React.ReactNode;
  actionType?: ActionType;
  fullWidth?: boolean;
  asChild?: boolean;
}
```

### Input Props
```typescript
export interface InputProps extends BaseComponentProps, React.InputHTMLAttributes<HTMLInputElement> {
  icon?: React.ReactNode;
  helperText?: string;
  error?: string;
  label?: string;
}
```

### Card Props
```typescript
export interface CardProps extends BaseComponentProps {
  title?: string;
  subtitle?: string;
  actions?: React.ReactNode;
  icon?: React.ReactNode;
  onClick?: () => void;
  onMouseEnter?: (e: React.MouseEvent<HTMLDivElement>) => void;
  onMouseLeave?: (e: React.MouseEvent<HTMLDivElement>) => void;
}
```

### Badge Props
```typescript
export interface BadgeProps extends BaseComponentProps {
  variant?: Status | 'primary' | 'secondary' | 'neutral';
  size?: 'sm' | 'md';
}
```

### Alert Props
```typescript
export interface AlertProps extends BaseComponentProps {
  variant?: Status;
  title?: string;
  message: string;
  actionText?: string;
  onAction?: () => void;
  dismissible?: boolean;
  onDismiss?: () => void;
}
```

## Implementation Examples

### SAPButton Component
```typescript
import { ButtonProps } from './types';

interface SAPButtonProps extends ButtonHTMLAttributes<HTMLButtonElement>, ButtonProps {}

export function SAPButton({
  variant = 'primary',
  size = 'md',
  loading = false,
  icon,
  children,
  actionType,
  className = '',
  disabled,
  fullWidth = false,
  style,
  asChild = false,
  ...props
}: SAPButtonProps) {
  // Implementation
}
```

### SAPInput Component
```typescript
import { InputProps } from './types';

interface SAPInputProps extends React.InputHTMLAttributes<HTMLInputElement>, InputProps {
  helpText?: string; // Backward compatibility
}

export default function SAPInput({
  type = 'text',
  value,
  onChange,
  placeholder,
  disabled = false,
  required = false,
  className = '',
  style,
  id,
  name,
  icon,
  helperText,
  helpText, // Backward compatibility
  error,
  label,
  ...props
}: SAPInputProps) {
  // Implementation
}
```

## Benefits

1. **Consistency**: All components follow the same type patterns
2. **Maintainability**: Changes to types are centralized
3. **Developer Experience**: Better autocomplete and type checking
4. **Documentation**: Clear interface definitions
5. **Refactoring**: Easier to update types across the codebase

## Migration Process

1. **New Components**: Use the standardized types from the start
2. **Existing Components**: Gradually migrate to use standardized types
3. **Type Extensions**: Extend base interfaces when additional props are needed

## Best Practices

1. **Interface Extension**: Extend base interfaces rather than duplicating props
2. **Optional Properties**: Use optional properties (`?`) for non-required props
3. **Union Types**: Use union types for limited option sets
4. **Generic Constraints**: Use generics with constraints when appropriate
5. **Documentation**: Document complex types with JSDoc comments

## Future Improvements

1. **Type Validation**: Add runtime type validation for critical components
2. **Schema Generation**: Generate JSON schemas from TypeScript types
3. **Component Generator**: Create a CLI tool to generate components with standardized types
4. **Type Linting**: Implement custom ESLint rules for type consistency

## Testing

All standardized types should be tested with:
1. **Type Checking**: Ensure no TypeScript errors
2. **Component Integration**: Verify types work correctly in components
3. **Edge Cases**: Test with various prop combinations
4. **Backward Compatibility**: Ensure existing code continues to work

This standardization effort provides a solid foundation for scalable and maintainable component development in the SAP component library.