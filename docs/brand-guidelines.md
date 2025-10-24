# Fleet Management System - Brand Guidelines

## Overview
The Fleet Management System represents the State Department for Administration and Transport Information Management System (SDATIMS). This document outlines the visual identity, brand elements, and usage guidelines for maintaining consistency across all system interfaces.

## Brand Identity

### Primary Brand Elements

#### 1. Logo Assets
- **Primary Logo**: `/public/logo-sdatims.png`
  - Usage: Main navigation, headers, official documents
  - Minimum size: 120px width
  - Clear space: 1/2 logo height on all sides

- **Government Seal**: `/public/seal.png`
  - Usage: Official documents, maintenance pages, authentication screens
  - Minimum size: 80px width
  - Clear space: 1/4 seal height on all sides

#### 2. Color Palette

**Primary Colors**
- **Dark Emerald**: `#0B5D4C` (Primary brand color)
  - Usage: Primary buttons, headers, official elements
  - RGB: 11, 93, 76
  - HSL: 168, 79%, 20%

- **Metallic Gold**: `#C5A830` (Accent color)
  - Usage: Accent elements, buttons, highlights
  - RGB: 197, 168, 48
  - HSL: 48, 61%, 48%

**Secondary Colors**
- **Emerald Gradient Start**: `#E6F4EF`
  - Usage: Light backgrounds, subtle highlights
  - RGB: 230, 244, 239

- **Emerald Gradient End**: `#D4EBE4`
  - Usage: Background gradients, cards
  - RGB: 212, 235, 228

- **Jet Black**: `#1F2937`
  - Usage: Primary text, headers
  - RGB: 31, 41, 55

- **Medium Gray**: `#6B7280`
  - Usage: Secondary text, descriptions
  - RGB: 107, 114, 128

**Status Colors**
- **Success Green**: `#16a34a` (green-600)
- **Warning Orange**: `#ea580c` (orange-600)
- **Error Red**: `#dc2626` (red-600)
- **Info Blue**: `#2563eb` (blue-600)

**Neutral Colors**
- **Text Primary**: `#111827` (gray-900)
- **Text Secondary**: `#6b7280` (gray-500)
- **Background**: `#f9fafb` (gray-50)
- **Border**: `#e5e7eb` (gray-200)

#### 3. Typography

**Primary Font**: Inter
- Usage: All UI text, headings, body content
- Weights: 400 (regular), 500 (medium), 600 (semibold), 700 (bold)

**Monospace Font**: JetBrains Mono
- Usage: Code, technical data, system information
- Weights: 400 (regular), 500 (medium), 600 (semibold)

**Font Hierarchy**
- **H1**: 2rem (32px), font-weight: 700
- **H2**: 1.5rem (24px), font-weight: 600
- **H3**: 1.25rem (20px), font-weight: 600
- **Body**: 0.875rem (14px), font-weight: 400
- **Small**: 0.75rem (12px), font-weight: 400

## Brand Application Guidelines

### 1. System Pages

#### Maintenance Pages
- Must include government seal prominently
- Use official color palette
- Include "State Department for Administration and Transport" branding
- Maintain professional, authoritative appearance

#### Login/Authentication
- Primary logo in header
- Government seal as watermark or secondary element
- Official color scheme throughout

#### Dashboard/Internal Pages
- Primary logo in navigation
- Consistent color application
- Professional typography hierarchy

### 2. Visual Elements

#### Cards and Containers
- Border radius: 0.5rem (8px)
- Shadow: subtle, consistent with government aesthetic
- Background: clean whites and light grays

#### Buttons
- Primary: Government Blue background
- Secondary: White background with Government Blue border
- Accent: State Gold for important actions

#### Icons
- Style: Outline icons (Lucide React)
- Size: Consistent 16px, 20px, 24px scale
- Color: Inherit from parent or use semantic colors

### 3. Layout Principles

#### Spacing
- Base unit: 0.25rem (4px)
- Common spacing: 0.5rem, 1rem, 1.5rem, 2rem, 3rem
- Consistent margins and padding throughout

#### Grid System
- Responsive design with mobile-first approach
- Consistent breakpoints: sm (640px), md (768px), lg (1024px), xl (1280px)

## Usage Examples

### Correct Usage
✅ Government seal on maintenance pages
✅ Primary logo in main navigation
✅ Consistent color palette throughout
✅ Professional typography hierarchy
✅ Proper spacing and alignment

### Incorrect Usage
❌ Stretching or distorting logos
❌ Using non-brand colors for primary elements
❌ Inconsistent typography weights
❌ Cluttered layouts without proper spacing
❌ Missing official branding on public-facing pages

## Technical Implementation

### CSS Variables
```css
:root {
  /* Brand Colors */
  --brand-primary: #1e40af;
  --brand-secondary: #f59e0b;
  --brand-navy: #1e3a8a;
  --brand-light: #dbeafe;
  
  /* Status Colors */
  --status-success: #16a34a;
  --status-warning: #ea580c;
  --status-error: #dc2626;
  --status-info: #2563eb;
}
```

### Logo Implementation
```tsx
// Primary Logo
<img 
  src="/logo-sdatims.png" 
  alt="SDATIMS Logo" 
  className="h-8 w-auto"
/>

// Government Seal
<img 
  src="/seal.png" 
  alt="Government Seal" 
  className="h-16 w-16 opacity-90"
/>
```

## Maintenance and Updates

### Version Control
- All brand assets stored in `/public/` directory
- Version changes require documentation update
- Maintain backward compatibility when possible

### Quality Standards
- All images optimized for web delivery
- SVG preferred for scalable elements
- PNG for complex imagery with transparency
- Consistent naming conventions

## Contact Information

For questions about brand guidelines or asset usage:
- System Administrator: admin@fleetmanagement.com
- Design Team: design@fleetmanagement.com

---

**Document Version**: 1.0  
**Last Updated**: August 2025  
**Next Review**: February 2026