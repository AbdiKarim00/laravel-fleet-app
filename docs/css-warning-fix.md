# CSS Warning Fix - Application Settings

## Issue
The Application Settings page was showing a Content Security Policy warning:
```
Unsupported style property :last-child. Did you mean :lastChild?
```

## Root Cause
The issue was caused by trying to use the CSS pseudo-selector `:last-child` in inline React styles, which is not supported. The problematic code was:

```javascript
style={{
  paddingBottom: 'var(--sap-space-lg)',
  borderBottom: '1px solid var(--sap-border-color)',
  ':last-child': { borderBottom: 'none', paddingBottom: 0 } // ❌ Not supported in inline styles
}}
```

## Solution
Replaced the pseudo-selector with conditional logic using the array index:

```javascript
style={{
  paddingBottom: index === configs.length - 1 ? 0 : 'var(--sap-space-lg)',
  borderBottom: index === configs.length - 1 ? 'none' : '1px solid var(--sap-border-color)'
}}
```

## Technical Details
- **File**: `resources/js/Pages/Admin/Config/Application/Index.tsx`
- **Line**: Around line 433
- **Fix**: Used `index === configs.length - 1` to detect the last item instead of CSS pseudo-selector
- **Result**: ✅ Build successful, no more CSS warnings

## Key Learning
CSS pseudo-selectors like `:last-child`, `:first-child`, `:hover`, etc. cannot be used in React inline styles. Instead, use:
- Conditional logic with array indices
- CSS classes with proper stylesheets
- CSS-in-JS libraries that support pseudo-selectors

The fix maintains the same visual behavior while being compatible with React's inline styling system.