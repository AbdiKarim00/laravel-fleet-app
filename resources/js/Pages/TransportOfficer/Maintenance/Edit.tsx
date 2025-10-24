import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPAlert
} from '@/components/sap';
import {
  Save,
  X,
  Eye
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
  service_provider?: string;
  location?: string;
  contact_person?: string;
  contact_phone?: string;
  assigned_to?: number;
  work_performed?: string;
  parts_replaced?: string;
  quality_rating?: number;
  vehicle: Vehicle;
  created_by: User;
  assigned_to_user?: User;
  approved_by_user?: User;
}

interface EditMaintenanceProps extends PageProps {
  maintenance: MaintenanceData;
  vehicles: Vehicle[];
  users: User[];
  maintenanceTypes: Record<string, string>;
  priorities: Record<string, string>;
  statuses: Record<string, string>;
}

export default function EditMaintenance({
  maintenance,
  vehicles,
  users,
  maintenanceTypes,
  priorities,
  statuses
}: EditMaintenanceProps) {
  const { data, setData, patch, processing, errors } = useForm({
    vehicle_id: maintenance.vehicle_id.toString(),
    maintenance_type: maintenance.maintenance_type,
    title: maintenance.title,
    description: maintenance.description || '',
    scheduled_date: maintenance.scheduled_date.split('T')[0],
    completed_date: maintenance.completed_date ? maintenance.completed_date.split('T')[0] : '',
    priority: maintenance.priority,
    status: maintenance.status,
    estimated_cost: maintenance.estimated_cost?.toString() || '',
    actual_cost: maintenance.actual_cost?.toString() || '',
    estimated_duration: maintenance.estimated_duration?.toString() || '',
    actual_duration: maintenance.actual_duration?.toString() || '',
    service_provider: maintenance.service_provider || '',
    location: maintenance.location || '',
    contact_person: maintenance.contact_person || '',
    contact_phone: maintenance.contact_phone || '',
    assigned_to: maintenance.assigned_to?.toString() || '',
    work_performed: maintenance.work_performed || '',
    parts_replaced: maintenance.parts_replaced || '',
    quality_rating: maintenance.quality_rating?.toString() || '',
  });





  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    patch(`/transport/maintenance/${maintenance.id}`);
  };

  const handleCancel = () => {
    window.history.back();
  };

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

  return (
    <DashboardLayout
      title="Edit Maintenance"
      subtitle="Update maintenance record details"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Maintenance', href: '/transport/maintenance' },
        { label: `Maintenance #${maintenance.id}`, href: `/transport/maintenance/${maintenance.id}` },
        { label: 'Edit' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="secondary"
          onClick={() => window.location.href = `/transport/maintenance/${maintenance.id}`}
          icon={<Eye size={16} />}
        >
          View Details
        </SAPButton>
      }
    >
      <Head title={`Edit Maintenance #${maintenance.id} - Transport`} />

      {/* Current Status */}
      <SAPCard
        title="Current Status"
        subtitle="Current maintenance record information"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 'var(--sap-space-lg)' }}>
          <div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
              Status
            </div>
            <SAPBadge variant={getStatusBadgeVariant(maintenance.status)}>
              {statuses[maintenance.status] || maintenance.status}
            </SAPBadge>
          </div>
          <div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
              Priority
            </div>
            <SAPBadge variant={getPriorityBadgeVariant(maintenance.priority)}>
              {priorities[maintenance.priority] || maintenance.priority}
            </SAPBadge>
          </div>
          <div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
              Created By
            </div>
            <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
              {maintenance.created_by.name}
            </div>
          </div>
          <div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginBottom: 'var(--sap-space-xs)' }}>
              Assigned To
            </div>
            <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
              {maintenance.assigned_to_user?.name || 'Unassigned'}
            </div>
          </div>
        </div>
      </SAPCard>

      <SAPCard
        title="Edit Maintenance Details"
        subtitle="Update the maintenance information below"
      >
        <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
          
          {/* Vehicle Information (Read-only) */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Vehicle
              </label>
              <div style={{
                width: '100%',
                padding: 'var(--sap-space-sm)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-body)',
                backgroundColor: 'var(--sap-background-1)',
                color: 'var(--auth-gray-700)',
              }}>
                <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                  {maintenance.vehicle.registration_number}
                </div>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  {maintenance.vehicle.make_model}
                </div>
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)', marginTop: 'var(--sap-space-xs)' }}>
                Vehicle cannot be changed after creation
              </div>
            </div>

            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Status *
              </label>
              <select
                value={data.status}
                onChange={(e) => setData('status', e.target.value)}
                required
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.status ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              >
                {Object.entries(statuses).map(([key, label]) => (
                  <option key={key} value={key}>
                    {label}
                  </option>
                ))}
              </select>
              {errors.status && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.status}
                </div>
              )}
            </div>
          </div>

          {/* Title and Priority */}
          <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Title *
              </label>
              <input
                type="text"
                value={data.title}
                onChange={(e) => setData('title', e.target.value)}
                required
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.title ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.title && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.title}
                </div>
              )}
            </div>

            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Priority *
              </label>
              <select
                value={data.priority}
                onChange={(e) => setData('priority', e.target.value)}
                required
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.priority ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              >
                {Object.entries(priorities).map(([key, label]) => (
                  <option key={key} value={key}>
                    {label}
                  </option>
                ))}
              </select>
              {errors.priority && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.priority}
                </div>
              )}
            </div>
          </div>

          {/* Dates */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Scheduled Date *
              </label>
              <input
                type="date"
                value={data.scheduled_date}
                onChange={(e) => setData('scheduled_date', e.target.value)}
                required
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.scheduled_date ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.scheduled_date && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.scheduled_date}
                </div>
              )}
            </div>

            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Completed Date
              </label>
              <input
                type="date"
                value={data.completed_date}
                onChange={(e) => setData('completed_date', e.target.value)}
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.completed_date ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.completed_date && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.completed_date}
                </div>
              )}
            </div>
          </div>

          {/* Cost Tracking */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Estimated Cost (KES)
              </label>
              <input
                type="number"
                value={data.estimated_cost}
                onChange={(e) => setData('estimated_cost', e.target.value)}
                min="0"
                step="0.01"
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.estimated_cost ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.estimated_cost && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.estimated_cost}
                </div>
              )}
            </div>

            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Actual Cost (KES)
              </label>
              <input
                type="number"
                value={data.actual_cost}
                onChange={(e) => setData('actual_cost', e.target.value)}
                min="0"
                step="0.01"
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.actual_cost ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              />
              {errors.actual_cost && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.actual_cost}
                </div>
              )}
            </div>
          </div>

          {/* Work Details */}
          <div>
            <label style={{ 
              display: 'block', 
              marginBottom: 'var(--sap-space-sm)',
              fontSize: 'var(--sap-font-body)',
              fontWeight: 'var(--auth-font-semibold)',
              color: 'var(--auth-gray-900)'
            }}>
              Work Performed
            </label>
            <textarea
              value={data.work_performed}
              onChange={(e) => setData('work_performed', e.target.value)}
              rows={3}
              placeholder="Describe the work that was performed"
              style={{
                width: '100%',
                padding: 'var(--sap-space-sm)',
                border: `1px solid ${errors.work_performed ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                borderRadius: 'var(--sap-border-radius)',
                fontSize: 'var(--sap-font-body)',
                resize: 'vertical',
              }}
            />
            {errors.work_performed && (
              <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                {errors.work_performed}
              </div>
            )}
          </div>

          {/* Assignment and Quality */}
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}>
            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Assign To
              </label>
              <select
                value={data.assigned_to}
                onChange={(e) => setData('assigned_to', e.target.value)}
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.assigned_to ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              >
                <option value="">Unassigned</option>
                {users.map((user) => (
                  <option key={user.id} value={user.id}>
                    {user.name}
                  </option>
                ))}
              </select>
              {errors.assigned_to && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.assigned_to}
                </div>
              )}
            </div>

            <div>
              <label style={{ 
                display: 'block', 
                marginBottom: 'var(--sap-space-sm)',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Quality Rating (1-5)
              </label>
              <select
                value={data.quality_rating}
                onChange={(e) => setData('quality_rating', e.target.value)}
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-sm)',
                  border: `1px solid ${errors.quality_rating ? 'var(--sap-error)' : 'var(--sap-border-color)'}`,
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-body)',
                }}
              >
                <option value="">Not rated</option>
                <option value="1">1 - Poor</option>
                <option value="2">2 - Fair</option>
                <option value="3">3 - Good</option>
                <option value="4">4 - Very Good</option>
                <option value="5">5 - Excellent</option>
              </select>
              {errors.quality_rating && (
                <div style={{ color: 'var(--sap-error)', fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                  {errors.quality_rating}
                </div>
              )}
            </div>
          </div>



          {/* Form Actions */}
          <div style={{ 
            display: 'flex', 
            gap: 'var(--sap-space-md)', 
            justifyContent: 'flex-end',
            paddingTop: 'var(--sap-space-lg)',
            borderTop: '1px solid var(--sap-border-color)'
          }}>
            <SAPButton
              type="button"
              variant="secondary"
              onClick={handleCancel}
              disabled={processing}
              icon={<X size={16} />}
            >
              Cancel
            </SAPButton>
            <SAPButton
              type="submit"
              variant="primary"
              disabled={processing}
              icon={<Save size={16} />}
            >
              {processing ? 'Updating...' : 'Update Maintenance'}
            </SAPButton>
          </div>
        </form>
      </SAPCard>
    </DashboardLayout>
  );
}