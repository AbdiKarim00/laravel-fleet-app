import { describe, it, expect } from 'vitest';
import { 
  colors, 
  spacing, 
  borderRadius, 
  fontSize, 
  fontWeight, 
  shadows, 
  animation, 
  breakpoints, 
  fleet 
} from './design-tokens';

describe('design-tokens', () => {
  describe('colors', () => {
    it('should have all base semantic colors', () => {
      expect(colors.background).toBeDefined();
      expect(colors.foreground).toBeDefined();
      expect(colors.primary).toBeDefined();
      expect(colors.secondary).toBeDefined();
      expect(colors.destructive).toBeDefined();
    });

    it('should have fleet management specific colors', () => {
      expect(colors.fleet.primary).toBeDefined();
      expect(colors.fleet.success).toBeDefined();
      expect(colors.fleet.warning).toBeDefined();
    });

    it('should have status colors', () => {
      expect(colors.status.available).toBeDefined();
      expect(colors.status.assigned).toBeDefined();
      expect(colors.status.maintenance).toBeDefined();
    });
  });

  describe('spacing', () => {
    it('should have all spacing tokens', () => {
      expect(spacing.xs).toBe('0.25rem');
      expect(spacing.sm).toBe('0.5rem');
      expect(spacing.md).toBe('1rem');
      expect(spacing.lg).toBe('1.5rem');
      expect(spacing.xl).toBe('2rem');
    });
  });

  describe('borderRadius', () => {
    it('should have all border radius tokens', () => {
      expect(borderRadius.none).toBe('0');
      expect(borderRadius.sm).toBeDefined();
      expect(borderRadius.md).toBeDefined();
      expect(borderRadius.lg).toBeDefined();
    });
  });

  describe('fontSize', () => {
    it('should have all font size tokens', () => {
      expect(fontSize.xs).toEqual(['0.75rem', { lineHeight: '1rem' }]);
      expect(fontSize.sm).toEqual(['0.875rem', { lineHeight: '1.25rem' }]);
      expect(fontSize.base).toEqual(['1rem', { lineHeight: '1.5rem' }]);
    });
  });

  describe('fontWeight', () => {
    it('should have all font weight tokens', () => {
      expect(fontWeight.thin).toBe('100');
      expect(fontWeight.normal).toBe('400');
      expect(fontWeight.bold).toBe('700');
      expect(fontWeight.black).toBe('900');
    });
  });

  describe('shadows', () => {
    it('should have all shadow tokens', () => {
      expect(shadows.sm).toBeDefined();
      expect(shadows.md).toBeDefined();
      expect(shadows.lg).toBeDefined();
    });
  });

  describe('animation', () => {
    it('should have animation duration tokens', () => {
      expect(animation.duration.fast).toBe('150ms');
      expect(animation.duration.normal).toBe('300ms');
      expect(animation.duration.slow).toBe('500ms');
    });

    it('should have animation easing tokens', () => {
      expect(animation.easing.linear).toBe('linear');
      expect(animation.easing.in).toBeDefined();
      expect(animation.easing.out).toBeDefined();
    });
  });

  describe('breakpoints', () => {
    it('should have all breakpoint tokens', () => {
      expect(breakpoints.sm).toBe('640px');
      expect(breakpoints.md).toBe('768px');
      expect(breakpoints.lg).toBe('1024px');
    });
  });

  describe('fleet', () => {
    it('should have vehicle status colors mapping', () => {
      expect(fleet.vehicleStatusColors.available).toBeDefined();
      expect(fleet.vehicleStatusColors.assigned).toBeDefined();
      expect(fleet.vehicleStatusColors.maintenance).toBeDefined();
    });

    it('should have driver status colors mapping', () => {
      expect(fleet.driverStatusColors.active).toBeDefined();
      expect(fleet.driverStatusColors.inactive).toBeDefined();
    });

    it('should have request status colors mapping', () => {
      expect(fleet.requestStatusColors.pending).toBeDefined();
      expect(fleet.requestStatusColors.approved).toBeDefined();
      expect(fleet.requestStatusColors.rejected).toBeDefined();
    });

    it('should have component sizes', () => {
      expect(fleet.componentSizes.button.sm).toBeDefined();
      expect(fleet.componentSizes.button.md).toBeDefined();
      expect(fleet.componentSizes.input.sm).toBeDefined();
    });

    it('should have layout dimensions', () => {
      expect(fleet.layout.sidebarWidth).toBe('16rem');
      expect(fleet.layout.headerHeight).toBe('4rem');
      expect(fleet.layout.maxContentWidth).toBe('1200px');
    });
  });
});