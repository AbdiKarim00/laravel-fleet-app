/**
 * Maintenance utility functions
 */

// Maintenance types that typically require parts replacement
const PARTS_REQUIRED_TYPES = [
  'oil_change',
  'tire_replacement', 
  'brake_service',
  'engine_repair',
  'transmission_service',
  'electrical_repair',
  'air_conditioning',
  'suspension_repair',
  'emergency_repair',
  'preventive_maintenance',
  'other'
];

/**
 * Check if a maintenance type typically requires parts
 */
export function requiresParts(maintenanceType: string): boolean {
  return PARTS_REQUIRED_TYPES.includes(maintenanceType);
}

/**
 * Get suggested parts for a maintenance type
 */
export function getSuggestedParts(maintenanceType: string) {
  const suggestions: Record<string, Array<{name: string, part_number: string, quantity: number}>> = {
    'oil_change': [
      { name: 'Engine Oil Filter', part_number: '', quantity: 1 },
      { name: 'Engine Oil (5L)', part_number: '', quantity: 1 },
      { name: 'Drain Plug Gasket', part_number: '', quantity: 1 },
    ],
    'tire_replacement': [
      { name: 'Tire', part_number: '', quantity: 4 },
      { name: 'Valve Stem', part_number: '', quantity: 4 },
      { name: 'Wheel Weights', part_number: '', quantity: 1 },
    ],
    'brake_service': [
      { name: 'Brake Pads (Front)', part_number: '', quantity: 1 },
      { name: 'Brake Pads (Rear)', part_number: '', quantity: 1 },
      { name: 'Brake Fluid', part_number: '', quantity: 1 },
    ],
    'engine_repair': [
      { name: 'Engine Oil', part_number: '', quantity: 1 },
      { name: 'Oil Filter', part_number: '', quantity: 1 },
      { name: 'Spark Plugs', part_number: '', quantity: 4 },
    ],
    'transmission_service': [
      { name: 'Transmission Fluid', part_number: '', quantity: 1 },
      { name: 'Transmission Filter', part_number: '', quantity: 1 },
    ],
    'electrical_repair': [
      { name: 'Fuses', part_number: '', quantity: 1 },
      { name: 'Electrical Wire', part_number: '', quantity: 1 },
    ],
    'air_conditioning': [
      { name: 'AC Refrigerant', part_number: '', quantity: 1 },
      { name: 'AC Filter', part_number: '', quantity: 1 },
    ],
    'suspension_repair': [
      { name: 'Shock Absorber', part_number: '', quantity: 2 },
      { name: 'Suspension Bushings', part_number: '', quantity: 1 },
    ],
  };

  return suggestions[maintenanceType] || [];
}

/**
 * Format currency for display
 */
export function formatCurrency(amount: number): string {
  return new Intl.NumberFormat('en-KE', {
    style: 'currency',
    currency: 'KES',
    minimumFractionDigits: 2
  }).format(amount);
}