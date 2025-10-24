/**
 * ACCESS REQUEST SYSTEM - ADMIN INTERFACE
 * Redirects to the main admin access requests page
 */
import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPMetricTile,
  SAPTable,
  SAPButton,
  SAPFilterCard,
  SAPAlert
} from '@/components/sap';
import { 
  Shield, 
  Clock,
  CheckCircle,
  AlertTriangle,
  Settings,
  Key,
  UserCheck,
  Calendar,
  Zap,
  FileText,
  Eye,
  Info
} from 'lucide-react';

interface AccessControlProps extends PageProps {
  // This component redirects to the main access requests admin page
}

export default function AccessControl({ auth }: AccessControlProps) {
  // This component redirects to the main access requests admin page
  React.useEffect(() => {
    // Use Inertia for proper SPA navigation instead of window.location
    window.location.replace('/admin/access-requests');
  }, []);

  const [searchTerm, setSearchTerm] = useState('');
  const [selectedStatus, setSelectedStatus] = useState('all');
  const [selectedType, setSelectedType] = useState('all');
  const [selectedPriority, setSelectedPriority] = useState('all');

  // Disabled handlers - functionality removed
  const handleSearch = () => {
    // Functionality disabled
  };

  const handleReset = () => {
    setSearchTerm('');
    setSelectedStatus('all');
    setSelectedType('all');
    setSelectedPriority('all');
  };

  const tableColumns = [
    {
      key: 'request',
      label: 'Request',
      render: () => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: 'var(--sap-space-xs)' }}>
            No Data Available
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            Access request system disabled
          </div>
        </div>
      )
    },
    {
      key: 'user',
      label: 'User',
      render: () => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
            -
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            -
          </div>
        </div>
      )
    },
    {
      key: 'type',
      label: 'Type',
      render: () => (
        <div style={{ color: 'var(--auth-gray-500)' }}>
          -
        </div>
      )
    },
    {
      key: 'priority',
      label: 'Priority',
      render: () => (
        <div style={{ color: 'var(--auth-gray-500)' }}>
          -
        </div>
      )
    },
    {
      key: 'status',
      label: 'Status',
      render: () => (
        <div style={{ color: 'var(--auth-gray-500)' }}>
          -
        </div>
      )
    },
    {
      key: 'created',
      label: 'Created',
      render: () => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
            -
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            -
          </div>
        </div>
      )
    },
    {
      key: 'actions',
      label: 'Actions',
      render: () => (
        <div className="sap-action-group">
          <SAPButton
            variant="action"
            actionType="view"
            disabled
            title="Functionality Disabled"
          >
            <Eye size={16} />
          </SAPButton>
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Access Control"
      subtitle="Access request management has been disabled"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Security', href: '/admin/security' },
        { label: 'Access Control' }
      ]}
      actions={
        <>
          <SAPButton
            variant="secondary"
            disabled
            icon={<Settings size={16} />}
          >
            Functionality Disabled
          </SAPButton>
        </>
      }
    >
      <Head title="Access Control - Admin" />
      
      {/* System Disabled Notice */}
      <SAPAlert
        variant="info"
        title="Access Request System Disabled"
        icon={<Info size={16} />}
      >
        The access request management system has been disabled. This page is preserved for layout reference only.
      </SAPAlert>

      {/* Metrics Overview (Disabled) */}
      <div className="sap-metrics-grid">
        <SAPMetricTile
          title="Total Requests"
          value="-"
          icon={<FileText size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Pending Review"
          value="-"
          icon={<Clock size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Approved"
          value="-"
          icon={<CheckCircle size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Urgent"
          value="-"
          icon={<Zap size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Security Clearance"
          value="-"
          icon={<Shield size={16} />}
          variant="neutral"
        />

        <SAPMetricTile
          title="Temporary Access"
          value="-"
          icon={<Calendar size={16} />}
          variant="neutral"
        />
      </div>

      {/* Filters (Disabled) */}
      <SAPFilterCard
        title="Filters"
        subtitle="Functionality has been disabled"
        fields={[
          {
            name: 'search',
            label: 'Search',
            type: 'search',
            placeholder: 'Functionality disabled',
            value: searchTerm,
            onChange: setSearchTerm,
            disabled: true
          },
          {
            name: 'status',
            label: 'Status',
            type: 'select',
            value: selectedStatus,
            onChange: setSelectedStatus,
            disabled: true,
            options: [
              { value: 'all', label: 'All statuses' }
            ]
          },
          {
            name: 'type',
            label: 'Type',
            type: 'select',
            value: selectedType,
            onChange: setSelectedType,
            disabled: true,
            options: [
              { value: 'all', label: 'All types' }
            ]
          },
          {
            name: 'priority',
            label: 'Priority',
            type: 'select',
            value: selectedPriority,
            onChange: setSelectedPriority,
            disabled: true,
            options: [
              { value: 'all', label: 'All priorities' }
            ]
          }
        ]}
        onSearch={handleSearch}
        onReset={handleReset}
        disabled={true}
      />

      {/* Access Requests Table (Empty) */}
      <SAPCard
        title="Access Requests (0)"
        subtitle="Access request functionality has been removed"
      >
        <SAPTable
          columns={tableColumns}
          data={[]}
          emptyMessage="Access request system has been disabled"
          emptyIcon={<Shield size={48} style={{ opacity: 0.5 }} />}
        />
      </SAPCard>
    </DashboardLayout>
  );
}