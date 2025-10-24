// Vehicle condition constants matching backend
export const VEHICLE_CONDITIONS = {
  SERVICEABLE: 'SERVICEABLE',
  UNSERVICEABLE: 'UNSERVICEABLE',
  MARKED_FOR_DISPOSAL: 'MARKED FOR DISPOSAL', // Note: space, not underscore
  UNKNOWN: 'UNKNOWN',
} as const;

// Display names for conditions
export const CONDITION_DISPLAY_NAMES = {
  [VEHICLE_CONDITIONS.SERVICEABLE]: 'Serviceable',
  [VEHICLE_CONDITIONS.UNSERVICEABLE]: 'Unserviceable',
  [VEHICLE_CONDITIONS.MARKED_FOR_DISPOSAL]: 'Marked for Disposal',
  [VEHICLE_CONDITIONS.UNKNOWN]: 'Unknown',
} as const;

// Badge variants for conditions
export const CONDITION_BADGE_VARIANTS = {
  [VEHICLE_CONDITIONS.SERVICEABLE]: 'success',
  [VEHICLE_CONDITIONS.UNSERVICEABLE]: 'error',
  [VEHICLE_CONDITIONS.MARKED_FOR_DISPOSAL]: 'neutral',
  [VEHICLE_CONDITIONS.UNKNOWN]: 'neutral',
} as const;

// Normalize condition value for consistent mapping
export function normalizeCondition(condition: string | null | undefined): string {
  if (!condition) return VEHICLE_CONDITIONS.UNKNOWN;
  
  const upperCondition = condition.toUpperCase();
  
  // Handle common variations
  switch (upperCondition) {
    case 'SERVICEABLE':
      return VEHICLE_CONDITIONS.SERVICEABLE;
    case 'UNSERVICEABLE':
    case 'MAINTENANCE': // Legacy mapping - maintenance vehicles are considered unserviceable
      return VEHICLE_CONDITIONS.UNSERVICEABLE;
    case 'MARKED_FOR_DISPOSAL':
    case 'MARKED FOR DISPOSAL':
      return VEHICLE_CONDITIONS.MARKED_FOR_DISPOSAL;
    case 'UNKNOWN':
    case '':
      return VEHICLE_CONDITIONS.UNKNOWN;
    default:
      return VEHICLE_CONDITIONS.UNKNOWN;
  }
}

// Get display name for condition
export function getConditionDisplayName(condition: string): string {
  const normalizedCondition = normalizeCondition(condition);
  return CONDITION_DISPLAY_NAMES[normalizedCondition as keyof typeof CONDITION_DISPLAY_NAMES] || 'Unknown';
}

// Get badge variant for condition
export function getConditionBadgeVariant(condition: string): 'success' | 'error' | 'warning' | 'neutral' {
  const normalizedCondition = normalizeCondition(condition);
  return CONDITION_BADGE_VARIANTS[normalizedCondition as keyof typeof CONDITION_BADGE_VARIANTS] || 'neutral';
}

// Validate if condition is valid
export function isValidCondition(condition: string): boolean {
  const normalizedCondition = normalizeCondition(condition);
  return Object.values(VEHICLE_CONDITIONS).includes(normalizedCondition as any);
}

// Get all valid conditions for select options
export function getConditionOptions() {
  return Object.entries(CONDITION_DISPLAY_NAMES).map(([value, label]) => ({
    value,
    label,
  }));
}