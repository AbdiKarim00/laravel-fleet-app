# SAP Component Library Styleguide

This document outlines the design principles, coding standards, and best practices for the SAP component library used in the fleet management application.

## Design Principles

### 1. Consistency
All components should follow consistent design patterns to create a cohesive user experience:
- Unified visual language across all components
- Consistent interaction patterns and behaviors
- Standardized spacing and typography
- Predictable component APIs

### 2. Accessibility
Components must be accessible to all users:
- WCAG 2.1 AA compliance as a minimum standard
- Proper semantic HTML structure
- Keyboard navigation support
- Screen reader compatibility
- Sufficient color contrast ratios

### 3. Performance
Components should be optimized for performance:
- Minimal re-renders through proper memoization
- Efficient DOM structure
- Lazy loading for heavy components
- Bundle size optimization

### 4. Flexibility
Components should be adaptable to various use cases:
- Extensive prop APIs for customization
- Support for custom styling
- Composition-friendly design
- Backward compatibility

## Color System

### Primary Colors
- Primary: `#0066CC` (SAP Blue)
- Secondary: `#666666` (SAP Gray)
- Success: `#008000` (Green)
- Warning: `#FFA500` (Orange)
- Error: `#DC3545` (Red)
- Info: `#17A2B8` (Teal)

### Background Colors
- Default: `#FFFFFF` (White)
- Light: `#F8F9FA` (Light Gray)
- Disabled: `#E9ECEF` (Lighter Gray)

### Text Colors
- Primary: `#212529` (Dark Gray)
- Secondary: `#6C757D` (Medium Gray)
- Disabled: `#ADB5BD` (Light Gray)
- Link: `#0066CC` (SAP Blue)

## Typography

### Font Family
- Primary: `Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif`

### Font Sizes
- Heading 1: `2rem` (32px)
- Heading 2: `1.5rem` (24px)
- Heading 3: `1.25rem` (20px)
- Heading 4: `1rem` (16px)
- Body: `0.875rem` (14px)
- Small: `0.75rem` (12px)

### Font Weights
- Regular: `400`
- Medium: `500`
- Semi-bold: `600`
- Bold: `700`

## Spacing System

### Scale
- XS: `0.25rem` (4px)
- SM: `0.5rem` (8px)
- MD: `1rem` (16px)
- LG: `1.5rem` (24px)
- XL: `2rem` (32px)
- XXL: `3rem` (48px)

### Usage Guidelines
- Use consistent spacing between elements
- Apply spacing scale for padding and margins
- Maintain visual hierarchy through spacing
- Use SM for tight spacing, MD for default, LG for section spacing

## Component API Design

### Prop Naming Conventions
1. **Boolean Props**
   - Use affirmative names: `loading` instead of `isLoading`
   - Default to `false` when possible
   - Use descriptive names: `disabled`, `readOnly`, `required`

2. **Event Handlers**
   - Prefix with `on`: `onClick`, `onChange`, `onSubmit`
   - Use present tense: `onChange` instead of `onChanged`
   - Provide consistent callback signatures

3. **Value Props**
   - Use descriptive names: `value`, `defaultValue`, `selected`
   - Follow standard HTML attribute names when applicable
   - Provide clear type definitions

### Component Composition
1. **Children Pattern**
   - Accept `children` prop for flexible content
   - Use render props for complex customization
   - Support `asChild` pattern for composition

2. **Styling Props**
   - Accept `className` for custom CSS classes
   - Accept `style` for inline styles
   - Provide themeable CSS variables

3. **Ref Forwarding**
   - Forward refs to underlying DOM elements
   - Provide access to imperative methods when needed
   - Document ref usage in component documentation

## TypeScript Guidelines

### Interface Definitions
1. **Props Interfaces**
   - Define clear prop interfaces for each component
   - Extend standard HTML attributes when appropriate
   - Use union types for limited options

2. **Type Safety**
   - Enable strict TypeScript settings
   - Use generics for flexible type definitions
   - Provide default values for optional props

### Example Interface
```typescript
interface SAPButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: 'primary' | 'secondary' | 'ghost' | 'action';
  size?: 'sm' | 'md' | 'lg';
  loading?: boolean;
  icon?: ReactNode;
  children?: ReactNode;
  actionType?: 'approve' | 'reject' | 'implement' | 'view' | 'delete';
  fullWidth?: boolean;
  asChild?: boolean;
}
```

## Component Structure

### File Organization
```
components/
  sap/
    SAPButton.tsx
    SAPInput.tsx
    SAPCard.tsx
    index.ts
```

### Component File Structure
```tsx
import React, { ReactNode, ButtonHTMLAttributes } from 'react';

// 1. Interface definitions
interface SAPButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  // ... props
}

// 2. Component implementation
export function SAPButton({
  variant = 'primary',
  size = 'md',
  // ... destructured props
}: SAPButtonProps) {
  // ... implementation
}

// 3. Default export
export default SAPButton;
```

## Styling Guidelines

### CSS Variables
Use CSS variables for theming:
```css
:root {
  --sap-color-primary: #0066CC;
  --sap-color-success: #008000;
  --sap-border-radius: 4px;
  --sap-spacing-sm: 0.5rem;
}
```

### Class Naming
Follow BEM methodology:
```css
.sap-button {
  /* Base styles */
}

.sap-button--primary {
  /* Primary variant */
}

.sap-button--secondary {
  /* Secondary variant */
}

.sap-button__icon {
  /* Icon element */
}
```

## Testing Standards

### Unit Testing
1. **Test Coverage**
   - Aim for 80%+ test coverage
   - Test core functionality and edge cases
   - Verify prop handling and default values

2. **Test Structure**
   ```tsx
   describe('SAPButton', () => {
     it('renders with correct text', () => {
       // ... test implementation
     });
     
     it('handles click events', () => {
       // ... test implementation
     });
   });
   ```

### Accessibility Testing
1. **Automated Testing**
   - Use axe-core for accessibility violations
   - Test keyboard navigation
   - Verify ARIA attributes

2. **Manual Testing**
   - Test with screen readers
   - Verify color contrast
   - Check focus management

## Performance Optimization

### Memoization
```tsx
import { memo } from 'react';

export const SAPButton = memo(({ 
  variant, 
  size, 
  children 
}: SAPButtonProps) => {
  // ... implementation
});
```

### Lazy Loading
```tsx
const SAPHeavyComponent = lazy(() => import('./SAPHeavyComponent'));

<Suspense fallback={<SAPLoading />}>
  <SAPHeavyComponent />
</Suspense>
```

### Bundle Optimization
1. **Tree Shaking**
   - Export components individually
   - Avoid default exports with multiple components
   - Use ES modules for better tree shaking

2. **Code Splitting**
   - Split large components into smaller modules
   - Load components on demand
   - Preload critical components

## Error Handling

### Component Errors
```tsx
try {
  // Component logic
} catch (error) {
  console.error('SAPComponent error:', error);
  // Fallback UI or error boundary
}
```

### Prop Validation
```tsx
if (process.env.NODE_ENV !== 'production') {
  if (variant && !['primary', 'secondary', 'ghost'].includes(variant)) {
    console.warn(`Invalid variant: ${variant}`);
  }
}
```

## Documentation Standards

### Component Documentation
Each component should include:
1. **Props Documentation**
   - Type definitions
   - Default values
   - Description of each prop

2. **Usage Examples**
   - Basic usage
   - Common patterns
   - Advanced customization

3. **Best Practices**
   - When to use the component
   - When not to use it
   - Performance considerations

### Example Documentation
```md
### SAPButton

A customizable button component with SAP styling.

**Props:**
- `variant`: `'primary' | 'secondary' | 'ghost' | 'action'` - Style variant
- `size`: `'sm' | 'md' | 'lg'` - Size of the button
- `loading`: `boolean` - Whether the button is in loading state

**Usage Example:**
```jsx
<SAPButton variant="primary" size="md">
  Click me
</SAPButton>
```

**Best Practices:**
- Use appropriate variants for different actions
- Include icons for better visual recognition
```

## Migration Guidelines

### From shadcn/ui
1. **Import Changes**
   ```diff
   - import { Button } from '@/components/ui/button';
   + import { SAPButton } from '@/components/sap/SAPButton';
   ```

2. **Prop Mapping**
   ```diff
   - <Button variant="default">Click</Button>
   + <SAPButton variant="primary">Click</SAPButton>
   ```

3. **Styling Adjustments**
   - Update CSS class names
   - Adjust spacing and sizing
   - Modify color schemes

## Versioning and Deprecation

### Versioning Strategy
- Follow semantic versioning (MAJOR.MINOR.PATCH)
- MAJOR: Breaking changes
- MINOR: New features, backward compatible
- PATCH: Bug fixes, backward compatible

### Deprecation Process
1. **Mark as Deprecated**
   - Add deprecation warnings in code
   - Update documentation
   - Provide migration path

2. **Migration Period**
   - Allow time for teams to migrate
   - Provide codemods when possible
   - Offer support during transition

3. **Removal**
   - Remove in next major version
   - Update all usage in codebase
   - Document breaking changes

## Contributing Guidelines

### Code Review Process
1. **Pull Request Requirements**
   - All new components must include documentation
   - Tests are required for new functionality
   - Follow established coding standards
   - Include usage examples

2. **Review Criteria**
   - Code quality and readability
   - Performance considerations
   - Accessibility compliance
   - Consistency with design system

### Component Creation Checklist
- [ ] Component implements required functionality
- [ ] TypeScript interfaces are properly defined
- [ ] Component is properly documented
- [ ] Unit tests are included
- [ ] Accessibility is considered
- [ ] Performance is optimized
- [ ] Examples are provided
- [ ] Best practices are documented

## Future Enhancements

### Roadmap
1. **Component Improvements**
   - Add more comprehensive prop validation
   - Implement additional variants and sizes
   - Add internationalization support

2. **Tooling**
   - Set up Storybook for component development
   - Implement automated accessibility testing
   - Add performance monitoring

3. **Documentation**
   - Create interactive examples
   - Add migration guides
   - Provide design guidelines

This styleguide serves as the foundation for maintaining consistency and quality across all SAP components. All contributors should familiarize themselves with these guidelines and follow them when creating or modifying components.