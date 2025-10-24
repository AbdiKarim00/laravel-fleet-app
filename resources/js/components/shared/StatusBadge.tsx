import React from 'react';
import { Badge } from '@/components/ui/badge';

export type StatusKind =
  | 'active'
  | 'inactive'
  | 'suspended'
  | 'lost'
  | 'stolen'
  | 'expired'
  | string;

/**
 * Maps business statuses to existing Badge variants defined in `components/ui/badge.tsx`.
 */
function mapVariant(status: StatusKind): React.ComponentProps<typeof Badge>['variant'] {
  const s = (status || '').toLowerCase();
  switch (s) {
    case 'active':
      return 'available';
    case 'inactive':
      return 'retired';
    case 'suspended':
      return 'maintenance';
    case 'lost':
    case 'stolen':
    case 'expired':
      return 'damaged';
    default:
      return 'secondary';
  }
}

export const StatusBadge: React.FC<{ status: StatusKind; className?: string }> = ({ status, className }) => (
  <Badge variant={mapVariant(status)} className={className}>
    {String(status || '').replace('_', ' ') || '—'}
  </Badge>
);

export default StatusBadge;
