import { Badge } from '@/components/ui/badge'
import { cn } from '@/lib/utils'

export type VehicleStatus = 'available' | 'assigned' | 'maintenance' | 'retired' | 'damaged'
export type DriverStatus = 'active' | 'inactive' | 'on_leave' | 'suspended'
export type RequestStatus = 'pending' | 'approved' | 'rejected' | 'completed' | 'cancelled'

interface StatusBadgeProps {
  status: VehicleStatus | DriverStatus | RequestStatus
  className?: string
}

const statusConfig = {
  // Vehicle statuses
  available: {
    label: 'Available',
    variant: 'available' as const,
  },
  assigned: {
    label: 'Assigned',
    variant: 'assigned' as const,
  },
  maintenance: {
    label: 'Maintenance',
    variant: 'maintenance' as const,
  },
  retired: {
    label: 'Retired',
    variant: 'retired' as const,
  },
  damaged: {
    label: 'Damaged',
    variant: 'damaged' as const,
  },
  
  // Driver statuses
  active: {
    label: 'Active',
    variant: 'available' as const,
  },
  inactive: {
    label: 'Inactive',
    variant: 'retired' as const,
  },
  on_leave: {
    label: 'On Leave',
    variant: 'maintenance' as const,
  },
  suspended: {
    label: 'Suspended',
    variant: 'damaged' as const,
  },
  
  // Request statuses
  pending: {
    label: 'Pending',
    variant: 'maintenance' as const,
  },
  approved: {
    label: 'Approved',
    variant: 'available' as const,
  },
  rejected: {
    label: 'Rejected',
    variant: 'damaged' as const,
  },
  completed: {
    label: 'Completed',
    variant: 'available' as const,
  },
  cancelled: {
    label: 'Cancelled',
    variant: 'retired' as const,
  },
}

export function StatusBadge({ status, className }: StatusBadgeProps) {
  const config = statusConfig[status]
  
  if (!config) {
    return (
      <Badge variant="outline" className={className}>
        Unknown
      </Badge>
    )
  }

  return (
    <Badge 
      variant={config.variant} 
      className={cn('capitalize', className)}
    >
      {config.label}
    </Badge>
  )
}