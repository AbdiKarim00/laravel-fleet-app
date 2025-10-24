/**
 * Kenyan Phone Number Validation and Formatting Utilities
 */

export interface PhoneValidationResult {
  isValid: boolean;
  formatted?: string;
  error?: string;
}

/**
 * Validates and formats Kenyan phone numbers
 * Supports formats: +254XXXXXXXXX, 254XXXXXXXXX, 0XXXXXXXXX
 */
export function validateKenyanPhone(phone: string): PhoneValidationResult {
  if (!phone || phone.trim() === '') {
    return { isValid: true }; // Allow empty phone numbers (optional field)
  }

  // Remove all spaces, dashes, and parentheses
  const cleaned = phone.replace(/[\s\-\(\)]/g, '');
  
  // Kenyan phone number patterns
  const patterns = [
    /^\+254[17]\d{8}$/, // +254XXXXXXXXX (9 digits after 254)
    /^254[17]\d{8}$/,   // 254XXXXXXXXX (9 digits after 254)
    /^0[17]\d{8}$/,     // 0XXXXXXXXX (9 digits after 0)
  ];

  // Check if it matches any valid pattern
  const isValid = patterns.some(pattern => pattern.test(cleaned));
  
  if (!isValid) {
    return {
      isValid: false,
      error: 'Please enter a valid Kenyan phone number (e.g., +254 XXX XXX XXX)'
    };
  }

  // Format to standard international format
  let formatted = cleaned;
  if (cleaned.startsWith('0')) {
    // Convert 0XXXXXXXXX to +254XXXXXXXXX
    formatted = '+254' + cleaned.substring(1);
  } else if (cleaned.startsWith('254')) {
    // Convert 254XXXXXXXXX to +254XXXXXXXXX
    formatted = '+' + cleaned;
  }

  return {
    isValid: true,
    formatted
  };
}

/**
 * Formats phone number for display (adds spaces for readability)
 */
export function formatPhoneForDisplay(phone: string): string {
  const validation = validateKenyanPhone(phone);
  if (!validation.isValid || !validation.formatted) {
    return phone;
  }

  const formatted = validation.formatted;
  // Format as +254 XXX XXX XXX
  if (formatted.startsWith('+254')) {
    const number = formatted.substring(4);
    return `+254 ${number.substring(0, 3)} ${number.substring(3, 6)} ${number.substring(6)}`;
  }

  return formatted;
}

/**
 * Auto-formats phone number as user types
 */
export function autoFormatPhone(input: string): string {
  // Remove all non-digits except + at the start
  let cleaned = input.replace(/[^\d+]/g, '');
  
  // Ensure + only appears at the start
  if (cleaned.includes('+')) {
    const plusIndex = cleaned.indexOf('+');
    if (plusIndex === 0) {
      cleaned = '+' + cleaned.substring(1).replace(/\+/g, '');
    } else {
      cleaned = cleaned.replace(/\+/g, '');
    }
  }

  // Auto-format based on input
  if (cleaned.startsWith('+254')) {
    const digits = cleaned.substring(4);
    if (digits.length <= 3) {
      return `+254 ${digits}`;
    } else if (digits.length <= 6) {
      return `+254 ${digits.substring(0, 3)} ${digits.substring(3)}`;
    } else {
      return `+254 ${digits.substring(0, 3)} ${digits.substring(3, 6)} ${digits.substring(6, 9)}`;
    }
  } else if (cleaned.startsWith('254')) {
    const digits = cleaned.substring(3);
    if (digits.length <= 3) {
      return `+254 ${digits}`;
    } else if (digits.length <= 6) {
      return `+254 ${digits.substring(0, 3)} ${digits.substring(3)}`;
    } else {
      return `+254 ${digits.substring(0, 3)} ${digits.substring(3, 6)} ${digits.substring(6, 9)}`;
    }
  } else if (cleaned.startsWith('0')) {
    const digits = cleaned.substring(1);
    if (digits.length <= 3) {
      return `+254 ${digits}`;
    } else if (digits.length <= 6) {
      return `+254 ${digits.substring(0, 3)} ${digits.substring(3)}`;
    } else {
      return `+254 ${digits.substring(0, 3)} ${digits.substring(3, 6)} ${digits.substring(6, 9)}`;
    }
  }

  return cleaned;
}

/**
 * Common Kenyan mobile network prefixes
 */
export const KENYAN_NETWORK_PREFIXES: Record<string, readonly string[]> = {
  safaricom: ['70', '71', '72', '74', '75', '76', '77', '78', '79'],
  airtel: ['73', '78', '10', '11'],
  telkom: ['77'],
};

/**
 * Get network provider from phone number
 */
export function getNetworkProvider(phone: string): string | null {
  const validation = validateKenyanPhone(phone);
  if (!validation.isValid || !validation.formatted) {
    return null;
  }

  const number = validation.formatted.replace('+254', '');
  const prefix = number.substring(0, 2);

  for (const [provider, prefixes] of Object.entries(KENYAN_NETWORK_PREFIXES)) {
    if (prefixes.includes(prefix)) {
      return provider.charAt(0).toUpperCase() + provider.slice(1);
    }
  }

  return 'Unknown';
}