import React from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPTable,
  SAPWorkflowStatus
} from '@/components/sap';
import {
  Edit,
  Calendar,
  DollarSign,
  Clock,
  User,
  Car,
  FileText,
  Download,
  CheckCircle
} from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  current_mileage: number;
}

interface User {
  id: number;
  name: string;
  email: string;
}

interface MaintenancePart {
  id: number;
  part_name: string;
  part_number: string;
  quantity: number;
  unit_cost: number;
  total_cost: number;
  supplier: string;
  warranty_period: string;
}

interface MaintenanceDocument {
  id: number;
  document_type: string;
  file_name: string;
  file_path: string;
  file_size: number;
  description: string;
  uploaded_by: User;
  created_at: string;
}

interface MaintenanceData {
  id: number;
  vehicle_id: number;
  maintenance_type: string;
  title: string;
  description: string;
  scheduled_date: string;
  completed_date?: string;
  priority: string;
  status: string;
  estimated_cost?: number;
  actual_cost?: number;
  estimated_duration?: number;
  actual_duration?: number;
  mileage_at_service?: number;
  service_provider?: string;
  location?: string;
  contact_person?: string;
  contact_phone?: string;
  work_performed?: string;
  parts_replaced?: string;
  quality_rating?: number;
  warranty_period_months?: number;
  warranty_expiry_date?: string;
  vehicle: Vehicle;
  created_by: User;
  assigned_to?: User;
  approved_by?: User;
  parts: MaintenancePart[];
  documents: MaintenanceDocument[];
  created_at: string;
  updated_at: string;
}

interface ShowMaintenanceProps extends PageProps {
  maintenance: MaintenanceData;
}

export default function ShowMaintenance({ maintenance }: ShowMaintenanceProps) {
  const getStatusBadgeVariant = (status: string) => {
    switch (status.toLowerCase()) {
      case 'completed':
        return 'success';
      case 'in_progress':
        return 'warning';
      case 'pending':
        return 'neutral';
      case 'cancelled':
        return 'error';
      default:
        return 'neutral';
    }
  };

  const getPriorityBadgeVariant = (priority: string) => {
    switch (priority.toLowerCase()) {
      case 'critical':
      case 'urgent':
        return 'error';
      case 'high':
        return 'warning';
      case 'medium':
        return 'neutral';
      case 'low':
        return 'success';
      default:
        return 'neutral';
    }
  };

  const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('en-KE', {
      style: 'currency',
      currency: 'KES'
    }).format(amount);
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-KE', {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  };

  const formatFileSize = (bytes: number) => {
    const units = ['B', 'KB', 'MB', 'GB'];
    let size = bytes;
    let unitIndex = 0;
    
    while (size >= 1024 && unitIndex < units.length - 1) {
      size /= 1024;
      unitIndex++;
    }
    
    return `${size.toFixed(1)} ${units[unitIndex]}`;
  };

  const partsColumns = [
    {
      key: 'part_info',
      label: 'Part Information',
      render: (part: MaintenancePart) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {part.part_name}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            Part #: {part.part_number || 'N/A'}
          </div>
        </div>
      )
    },
    {
      key: 'quantity',
      label: 'Quantity',
      render: (part: MaintenancePart) => part.quantity
    },
    {
      key: 'cost',
      label: 'Cost',
      render: (part: MaintenancePart) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {formatCurrency(part.total_cost)}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {formatCurrency(part.unit_cost)} each
          </div>
        </div>
      )
    },
    {
      key: 'supplier',
      label: 'Supplier',
      render: (part: MaintenancePart) => (
        <div>
          <div>{part.supplier}</div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            Warranty: {part.warranty_period || 'N/A'}
          </div>
        </div>
      )
    }
  ];

  const documentsColumns = [
    {
      key: 'document_info',
      label: 'Document',
      render: (doc: MaintenanceDocument) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {doc.file_name}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {doc.document_type.replace('_', ' ')} • {formatFileSize(doc.file_size)}
          </div>
        </div>
      )
    },
    {
      key: 'description',
      label: 'Description',
      render: (doc: MaintenanceDocument) => doc.description || 'No description'
    },
    {
      key: 'uploaded_info',
      label: 'Uploaded',
      render: (doc: MaintenanceDocument) => (
        <div>
          <div style={{ fontSize: 'var(--sap-font-caption)' }}>
            {formatDate(doc.created_at)}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            by {doc.uploaded_by.name}
          </div>
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: (doc: MaintenanceDocument) => (
        <SAPButton
          variant="action"
          actionType="view"
          onClick={() => window.open(doc.file_path, '_blank')}
          title="Download Document"
        >
          <Download size={16} />
        </SAPButton>
      )
    }
  ];

  return (
    <DashboardLayout
      title={`Maintenance #${maintenance.id}`}
      subtitle={maintenance.title}
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Maintenance', href: '/transport/maintenance' },
        { label: `Maintenance #${maintenance.id}` }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          {maintenance.status !== 'completed' && maintenance.status !== 'cancelled' && (
            <SAPButton
              variant="success"
              onClick={() => router.patch(`/transport/maintenance/${maintenance.id}`, {
                status: 'completed',
                completed_date: new Date().toISOString()
              })}
              icon={<CheckCircle size={16} />}
            >
              Mark Complete
            </SAPButton>
          )}
          <SAPButton
            variant="primary"
            onClick={() => router.visit(`/transport/maintenance/${maintenance.id}/edit`)}
            icon={<Edit size={16} />}
          >
            Edit Maintenance
          </SAPButton>
        </div>
      }
    >
      <Head title={`Maintenance #${maintenance.id} - Transport`} />

      {/* Status Overview */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 'var(--sap-space-lg)', marginBottom: 'var(--sap-space-lg)' }}>
        <SAPCard style={{ textAlign: 'center' }}>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            Status
          </div>
          <SAPBadge variant={getStatusBadgeVariant(maintenance.status)} size="lg">
            {maintenance.status.replace('_', ' ')}
          </SAPBadge>
        </SAPCard>

        <SAPCard style={{ textAlign: 'center' }}>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            Priority
          </div>
          <SAPBadge variant={getPriorityBadgeVariant(maintenance.priority)} size="lg">
            {maintenance.priority}
          </SAPBadge>
        </SAPCard>

        <SAPCard style={{ textAlign: 'center' }}>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            Estimated Cost
          </div>
          <div style={{ fontSize: 'var(--sap-font-header-3)', fontWeight: 'var(--auth-font-bold)', color: 'var(--auth-primary)' }}>
            {maintenance.estimated_cost ? formatCurrency(maintenance.estimated_cost) : 'Not set'}
          </div>
        </SAPCard>

        <SAPCard style={{ textAlign: 'center' }}>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
            Actual Cost
          </div>
          <div style={{ fontSize: 'var(--sap-font-header-3)', fontWeight: 'var(--auth-font-bold)', color: maintenance.actual_cost ? 'var(--sap-success)' : 'var(--auth-gray-500)' }}>
            {maintenance.actual_cost ? formatCurrency(maintenance.actual_cost) : 'Pending'}
          </div>
        </SAPCard>
      </div>

      {/* Main Information */}
      <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
        
        {/* Left Column */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
          
          {/* Basic Information */}
          <SAPCard
            title="Maintenance Details"
            subtitle="Basic maintenance information"
          >
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
              <div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                  Maintenance Type
                </div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)', textTransform: 'capitalize' }}>
                  {maintenance.maintenance_type.replace('_', ' ')}
                </div>
              </div>
              
              <div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                  Service Provider
                </div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                  {maintenance.service_provider || 'Not specified'}
                </div>
              </div>

              <div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                  Location
                </div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                  {maintenance.location || 'Not specified'}
                </div>
              </div>

              <div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                  Contact Person
                </div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                  {maintenance.contact_person || 'Not specified'}
                </div>
                {maintenance.contact_phone && (
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    {maintenance.contact_phone}
                  </div>
                )}
              </div>
            </div>

            {maintenance.description && (
              <div style={{ marginTop: 'var(--sap-space-lg)', paddingTop: 'var(--sap-space-lg)', borderTop: '1px solid var(--sap-border-color)' }}>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                  Description
                </div>
                <div>{maintenance.description}</div>
              </div>
            )}
          </SAPCard>

          {/* Work Details */}
          {(maintenance.work_performed || maintenance.parts_replaced) && (
            <SAPCard
              title="Work Performed"
              subtitle="Details of completed maintenance work"
            >
              {maintenance.work_performed && (
                <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                    Work Performed
                  </div>
                  <div>{maintenance.work_performed}</div>
                </div>
              )}

              {maintenance.parts_replaced && (
                <div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                    Parts Replaced
                  </div>
                  <div>{maintenance.parts_replaced}</div>
                </div>
              )}

              {maintenance.quality_rating && (
                <div style={{ marginTop: 'var(--sap-space-lg)', paddingTop: 'var(--sap-space-lg)', borderTop: '1px solid var(--sap-border-color)' }}>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                    Quality Rating
                  </div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <div style={{ fontSize: 'var(--sap-font-header-3)', fontWeight: 'var(--auth-font-bold)' }}>
                      {maintenance.quality_rating}/5
                    </div>
                    <div style={{ display: 'flex', gap: '2px' }}>
                      {[1, 2, 3, 4, 5].map((star) => (
                        <div
                          key={star}
                          style={{
                            width: '16px',
                            height: '16px',
                            backgroundColor: star <= maintenance.quality_rating! ? 'var(--sap-warning)' : 'var(--sap-border-color)',
                            borderRadius: '2px'
                          }}
                        />
                      ))}
                    </div>
                  </div>
                </div>
              )}
            </SAPCard>
          )}

          {/* Parts Used */}
          {maintenance.parts.length > 0 && (
            <SAPCard
              title="Parts Used"
              subtitle="Parts and materials used in this maintenance"
            >
              <SAPTable
                columns={partsColumns}
                data={maintenance.parts}
                emptyMessage="No parts recorded"
              />
            </SAPCard>
          )}

          {/* Documents */}
          {maintenance.documents.length > 0 && (
            <SAPCard
              title="Documents"
              subtitle="Maintenance related documents and files"
            >
              <SAPTable
                columns={documentsColumns}
                data={maintenance.documents}
                emptyMessage="No documents uploaded"
              />
            </SAPCard>
          )}
        </div>

        {/* Right Column */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
          
          {/* Vehicle Information */}
          <SAPCard
            title="Vehicle Information"
            subtitle="Associated vehicle details"
            actions={
              <SAPButton
                variant="secondary"
                size="sm"
                onClick={() => router.visit(`/transport/vehicles/${maintenance.vehicle.id}`)}
                icon={<Car size={16} />}
              >
                View Vehicle
              </SAPButton>
            }
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              <div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                  Registration Number
                </div>
                <div style={{ fontWeight: 'var(--auth-font-semibold)', fontSize: 'var(--sap-font-header-4)' }}>
                  {maintenance.vehicle.registration_number}
                </div>
              </div>
              
              <div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                  Make & Model
                </div>
                <div>{maintenance.vehicle.make_model}</div>
              </div>

              <div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                  Current Mileage
                </div>
                <div>{maintenance.vehicle.current_mileage?.toLocaleString() || 'Not recorded'} km</div>
              </div>

              {maintenance.mileage_at_service && (
                <div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
                    Mileage at Service
                  </div>
                  <div>{maintenance.mileage_at_service.toLocaleString()} km</div>
                </div>
              )}
            </div>
          </SAPCard>

          {/* Workflow Status */}
          <SAPCard
            title="Maintenance Workflow"
            subtitle="Current status and progress"
          >
            <SAPWorkflowStatus
              steps={[
                {
                  id: 'scheduled',
                  label: 'Scheduled',
                  status: 'completed',
                  description: 'Maintenance has been scheduled',
                  timestamp: formatDate(maintenance.created_at)
                },
                {
                  id: 'assigned',
                  label: 'Assigned',
                  status: maintenance.assigned_to ? 'completed' : 'pending',
                  description: maintenance.assigned_to 
                    ? `Assigned to ${maintenance.assigned_to.name}`
                    : 'Waiting for assignment',
                  timestamp: maintenance.assigned_to ? formatDate(maintenance.updated_at) : undefined
                },
                {
                  id: 'in_progress',
                  label: 'In Progress',
                  status: maintenance.status === 'in_progress' ? 'current' : 
                          maintenance.status === 'completed' ? 'completed' : 'pending',
                  description: maintenance.status === 'in_progress' 
                    ? 'Maintenance work is ongoing'
                    : maintenance.status === 'completed'
                    ? 'Work has been completed'
                    : 'Waiting to start work'
                },
                {
                  id: 'completed',
                  label: 'Completed',
                  status: maintenance.status === 'completed' ? 'completed' : 
                          maintenance.status === 'cancelled' ? 'error' : 'pending',
                  description: maintenance.status === 'completed' 
                    ? 'Maintenance successfully completed'
                    : maintenance.status === 'cancelled'
                    ? 'Maintenance was cancelled'
                    : 'Awaiting completion',
                  timestamp: maintenance.completed_date ? formatDate(maintenance.completed_date) : undefined
                }
              ]}
            />
          </SAPCard>

          {/* Timeline */}
          <SAPCard
            title="Timeline"
            subtitle="Important dates and milestones"
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <Calendar size={16} style={{ color: 'var(--auth-primary)' }} />
                <div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    Scheduled Date
                  </div>
                  <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                    {formatDate(maintenance.scheduled_date)}
                  </div>
                </div>
              </div>

              {maintenance.completed_date && (
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                  <Clock size={16} style={{ color: 'var(--sap-success)' }} />
                  <div>
                    <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                      Completed Date
                    </div>
                    <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                      {formatDate(maintenance.completed_date)}
                    </div>
                  </div>
                </div>
              )}

              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <FileText size={16} style={{ color: 'var(--auth-gray-600)' }} />
                <div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    Created Date
                  </div>
                  <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                    {formatDate(maintenance.created_at)}
                  </div>
                </div>
              </div>
            </div>
          </SAPCard>

          {/* Team */}
          <SAPCard
            title="Team"
            subtitle="People involved in this maintenance"
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <User size={16} style={{ color: 'var(--auth-primary)' }} />
                <div>
                  <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                    Created By
                  </div>
                  <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                    {maintenance.created_by.name}
                  </div>
                </div>
              </div>

              {maintenance.assigned_to && (
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                  <User size={16} style={{ color: 'var(--sap-warning)' }} />
                  <div>
                    <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                      Assigned To
                    </div>
                    <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                      {maintenance.assigned_to.name}
                    </div>
                  </div>
                </div>
              )}

              {maintenance.approved_by && (
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                  <User size={16} style={{ color: 'var(--sap-success)' }} />
                  <div>
                    <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                      Approved By
                    </div>
                    <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                      {maintenance.approved_by.name}
                    </div>
                  </div>
                </div>
              )}
            </div>
          </SAPCard>

          {/* Cost Summary */}
          <SAPCard
            title="Cost Summary"
            subtitle="Financial breakdown"
          >
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span>Estimated Cost:</span>
                <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                  {maintenance.estimated_cost ? formatCurrency(maintenance.estimated_cost) : 'Not set'}
                </span>
              </div>

              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span>Actual Cost:</span>
                <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                  {maintenance.actual_cost ? formatCurrency(maintenance.actual_cost) : 'Pending'}
                </span>
              </div>

              {maintenance.parts.length > 0 && (
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                  <span>Parts Cost:</span>
                  <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                    {formatCurrency(maintenance.parts.reduce((sum, part) => {
                      const cost = parseFloat(part.total_cost) || 0;
                      return sum + cost;
                    }, 0))}
                  </span>
                </div>
              )}

              {maintenance.estimated_cost && maintenance.actual_cost && (
                <div style={{ 
                  paddingTop: 'var(--sap-space-md)', 
                  borderTop: '1px solid var(--sap-border-color)',
                  display: 'flex', 
                  justifyContent: 'space-between', 
                  alignItems: 'center' 
                }}>
                  <span>Variance:</span>
                  <span style={{ 
                    fontWeight: 'var(--auth-font-semibold)',
                    color: maintenance.actual_cost > maintenance.estimated_cost ? 'var(--sap-error)' : 'var(--sap-success)'
                  }}>
                    {maintenance.actual_cost > maintenance.estimated_cost ? '+' : ''}
                    {formatCurrency(maintenance.actual_cost - maintenance.estimated_cost)}
                  </span>
                </div>
              )}
            </div>
          </SAPCard>
        </div>
      </div>
    </DashboardLayout>
  );
}