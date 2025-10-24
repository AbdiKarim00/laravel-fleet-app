# Brand Assets Documentation

## Available Assets

### Logo Files
- **Primary Logo**: `/public/logo-sdatims.png` (245KB)
  - State Department for Administration and Transport Information Management System
  - Use in: Navigation headers, official documents, login pages
  - Recommended size: 120-200px width

- **Government Seal**: `/public/seal.png` (394KB)
  - Official government seal/coat of arms
  - Use in: Maintenance pages, authentication screens, official notices
  - Recommended size: 80-120px width

## Usage Guidelines

### Logo Placement
```tsx
// Primary Logo in Navigation
<img 
  src="/logo-sdatims.png" 
  alt="SDATIMS - State Department for Administration and Transport" 
  className="h-8 w-auto"
/>

// Government Seal for Official Pages
<img 
  src="/seal.png" 
  alt="Government of Kenya Seal" 
  className="h-16 w-16 opacity-90 official-seal"
/>

// Watermark Usage
<div className="government-watermark">
  <!-- Content with seal watermark -->
</div>
```

### CSS Classes Available
```css
/* Brand Colors */
.brand-primary        /* Government Blue #1e40af */
.brand-secondary      /* State Gold #f59e0b */
.brand-navy          /* Deep Navy #1e3a8a */
.brand-light         /* Light Blue #dbeafe */

/* Text Colors */
.text-brand-primary
.text-brand-secondary
.text-brand-navy

/* Border Colors */
.border-brand-primary
.border-brand-secondary

/* Special Effects */
.government-watermark  /* Adds seal as background watermark */
.official-header      /* Government gradient header */
.official-seal        /* Drop shadow for seals */
```

## Brand Color Palette

### Primary Colors
- **Government Blue**: `#1e40af` (RGB: 30, 64, 175)
- **State Gold**: `#f59e0b` (RGB: 245, 158, 11)
- **Deep Navy**: `#1e3a8a` (RGB: 30, 58, 138)
- **Light Blue**: `#dbeafe` (RGB: 219, 234, 254)

### Usage Context
- **Government Blue**: Primary buttons, headers, official elements
- **State Gold**: Accent elements, warnings, important highlights
- **Deep Navy**: Dark backgrounds, formal text
- **Light Blue**: Subtle backgrounds, light accents

## File Optimization
- Both assets are web-optimized PNG files
- Seal includes transparency for overlay usage
- Logo maintains clarity at various sizes
- Consider creating SVG versions for better scalability

## Maintenance Page Implementation
The maintenance page now includes:
- ✅ Government seal as watermark and header element
- ✅ Official government branding and colors
- ✅ Professional typography and layout
- ✅ State Department identification
- ✅ Proper government styling conventions

## Future Enhancements
- [ ] Create SVG versions of logos for better scalability
- [ ] Add favicon versions of the seal
- [ ] Create dark mode variants
- [ ] Add print-optimized versions
- [ ] Consider creating icon font for common government symbols