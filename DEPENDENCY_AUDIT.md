# Dependency Audit

This document provides an analysis of the dependencies in the package.json file to identify unused or unnecessary dependencies.

## Current Dependencies Analysis

### Dependencies (35)

| Package | Version | Usage | Status |
|---------|---------|-------|--------|
| @eslint/js | ^9.32.0 | ESLint JavaScript plugin | **Questionable** - Might be dev dependency |
| @hookform/resolvers | ^5.2.0 | Zod resolver for React Hook Form | **Used** - Form validation |
| @inertiajs/react | ^2.0.17 | Inertia.js React adapter | **Essential** - Core framework |
| @radix-ui/react-avatar | ^1.1.10 | Avatar component | **Used** - UI components |
| @radix-ui/react-checkbox | ^1.3.2 | Checkbox component | **Used** - UI components |
| @radix-ui/react-collapsible | ^1.1.11 | Collapsible component | **Used** - UI components |
| @radix-ui/react-dialog | ^1.1.14 | Dialog/Modal component | **Used** - UI components |
| @radix-ui/react-dropdown-menu | ^2.1.15 | Dropdown menu component | **Used** - UI components |
| @radix-ui/react-label | ^2.1.7 | Label component | **Used** - UI components |
| @radix-ui/react-popover | ^1.1.14 | Popover component | **Used** - UI components |
| @radix-ui/react-progress | ^1.1.7 | Progress component | **Used** - UI components |
| @radix-ui/react-select | ^2.2.5 | Select component | **Used** - UI components |
| @radix-ui/react-separator | ^1.1.7 | Separator component | **Used** - UI components |
| @radix-ui/react-slot | ^1.2.3 | Slot utility | **Used** - UI components |
| @radix-ui/react-switch | ^1.2.5 | Switch component | **Used** - UI components |
| @radix-ui/react-tabs | ^1.1.12 | Tabs component | **Used** - UI components |
| @tanstack/react-query | ^5.83.0 | Data fetching and state management | **Used** - API data management |
| @tanstack/react-table | ^8.21.3 | Table component | **Used** - Data tables |
| @types/react | ^19.1.8 | React TypeScript types | **Essential** - TypeScript support |
| @types/react-dom | ^19.1.6 | React DOM TypeScript types | **Essential** - TypeScript support |
| class-variance-authority | ^0.7.1 | Utility for managing component variants | **Used** - Styling utility |
| clsx | ^2.1.1 | Utility for constructing className strings | **Used** - Styling utility |
| cmdk | ^1.1.1 | Command menu component | **Used** - UI components |
| date-fns | ^4.1.0 | Date utility library | **Used** - Date manipulation |
| laravel-echo | ^2.2.0 | Laravel Echo for WebSockets | **Used** - Real-time features |
| lucide-react | ^0.525.0 | Icon library | **Used** - Icons throughout app |
| next-themes | ^0.4.6 | Theme management | **Used** - Dark/light theme |
| pusher-js | ^8.4.0 | Pusher JavaScript library | **Used** - WebSockets |
| react | ^19.1.0 | React core | **Essential** - Framework core |
| react-day-picker | ^9.8.1 | Date picker component | **Used** - UI components |
| react-dom | ^19.1.0 | React DOM | **Essential** - Framework core |
| react-hook-form | ^7.61.1 | Form library | **Used** - Form handling |
| recharts | ^3.1.0 | Charting library | **Used** - Data visualization |
| sonner | ^2.0.6 | Toast notification library | **Used** - Notifications |
| tailwind-merge | ^3.3.1 | Utility for merging Tailwind classes | **Used** - Styling utility |
| tailwindcss-animate | ^1.0.7 | Tailwind CSS animation plugin | **Used** - Animations |
| typescript | ^5.8.3 | TypeScript compiler | **Essential** - Language support |
| ziggy-js | ^2.6.0 | Laravel route helper for JavaScript | **Used** - Routing |
| zod | ^4.0.10 | Schema validation | **Used** - Form validation |

### Dev Dependencies (35)

| Package | Version | Usage | Status |
|---------|---------|-------|--------|
| @tailwindcss/forms | ^0.5.10 | Tailwind CSS form styling plugin | **Used** - Form styling |
| @tailwindcss/postcss | ^4.0.0 | Tailwind CSS PostCSS plugin | **Used** - Styling |
| @tailwindcss/typography | ^0.5.16 | Tailwind CSS typography plugin | **Used** - Content styling |
| @tailwindcss/vite | ^4.0.0 | Tailwind CSS Vite plugin | **Used** - Build process |
| @testing-library/jest-dom | ^6.6.3 | Jest DOM testing utilities | **Used** - Testing |
| @testing-library/react | ^16.3.0 | React testing utilities | **Used** - Testing |
| @testing-library/user-event | ^14.6.1 | User event simulation for testing | **Used** - Testing |
| @types/jest | ^30.0.0 | Jest TypeScript types | **Used** - Testing |
| @typescript-eslint/eslint-plugin | ^8.38.0 | TypeScript ESLint plugin | **Used** - Code linting |
| @typescript-eslint/parser | ^8.38.0 | TypeScript ESLint parser | **Used** - Code linting |
| @vitejs/plugin-react | ^4.7.0 | Vite React plugin | **Essential** - Build process |
| @vitest/ui | 3.2.4 | Vitest UI | **Used** - Testing |
| autoprefixer | ^10.4.21 | CSS autoprefixer | **Used** - Build process |
| axios | ^1.8.2 | HTTP client | **Used** - API requests |
| concurrently | ^9.0.1 | Run multiple commands concurrently | **Used** - Development scripts |
| eslint | ^9.32.0 | JavaScript/TypeScript linter | **Essential** - Code quality |
| eslint-config-prettier | ^10.1.8 | Prettier ESLint config | **Used** - Code formatting |
| eslint-plugin-prettier | ^5.5.3 | Prettier ESLint plugin | **Used** - Code formatting |
| eslint-plugin-react | ^7.37.5 | React ESLint plugin | **Used** - Code linting |
| eslint-plugin-react-hooks | ^5.2.0 | React Hooks ESLint plugin | **Used** - Code linting |
| eslint-plugin-react-refresh | ^0.4.20 | React Refresh ESLint plugin | **Used** - Development |
| globals | ^16.3.0 | Global variables for ESLint | **Used** - Code linting |
| husky | ^9.1.7 | Git hooks | **Used** - Development workflow |
| jsdom | ^26.1.0 | JavaScript DOM implementation | **Used** - Testing |
| laravel-vite-plugin | ^2.0.0 | Laravel Vite plugin | **Essential** - Build process |
| lint-staged | ^16.1.2 | Run linters on staged files | **Used** - Development workflow |
| prettier | ^3.6.2 | Code formatter | **Essential** - Code formatting |
| tailwindcss | ^4.0.0 | Tailwind CSS framework | **Essential** - Styling |
| vite | ^7.0.4 | Build tool | **Essential** - Build process |
| vitest | ^3.2.4 | Test framework | **Essential** - Testing |
| @eslint/js | ^9.32.0 | ESLint JavaScript plugin | **Used** - Code linting |

## Unused Dependencies Analysis

### ShadCN/UI Components
The project uses Radix UI components directly rather than the shadcn/ui wrapper. The following dependencies are used for UI components:
- @radix-ui/react-avatar
- @radix-ui/react-checkbox
- @radix-ui/react-collapsible
- @radix-ui/react-dialog
- @radix-ui/react-dropdown-menu
- @radix-ui/react-label
- @radix-ui/react-popover
- @radix-ui/react-progress
- @radix-ui/react-select
- @radix-ui/react-separator
- @radix-ui/react-slot
- @radix-ui/react-switch
- @radix-ui/react-tabs

These are all actively used based on the component structure and are necessary.

### Potential Candidates for Removal

1. **@eslint/js** - This is in dependencies but should likely be a dev dependency
2. **cmdk** - Command menu component, not actively used in the application
3. **sonner** - Toast notification library, actively used throughout the application

### Dependencies to Keep

All other dependencies appear to be actively used based on:
1. The component structure showing extensive use of Radix UI components
2. The presence of forms requiring react-hook-form and zod
3. The data fetching needs requiring @tanstack/react-query
4. The charting requirements using recharts
5. The date manipulation needs using date-fns
6. The styling system using Tailwind CSS and related utilities

## Recommendations

1. **Move @eslint/js to devDependencies** - This is a linting tool and should not be in production dependencies
2. **Remove cmdk** - The cmdk dependency is not actively used in the application. The Command component exists but is not imported or used anywhere in the codebase
3. **Keep sonner** - This toast notification library is actively used throughout the application
4. **Keep all other dependencies** - They all appear to serve specific purposes in the application
5. **Consider code splitting** - Some large dependencies like recharts could be dynamically imported only when needed
6. **Regular audit schedule** - Implement a monthly dependency audit to catch unused dependencies early

## Dependency Usage Verification

To verify the actual usage of dependencies, we should:

1. Run `pnpm why` commands to see why specific packages are installed
2. Use tools like `depcheck` to identify unused dependencies
3. Manually audit components to confirm usage of UI libraries

### Verification Results

- **cmdk**: The cmdk dependency and associated Command component are not used anywhere in the application. The component exists in the UI library but is never imported or used in any pages or components.
- **sonner**: This toast notification library is actively used in multiple pages for showing success and error messages.