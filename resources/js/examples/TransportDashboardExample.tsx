import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';

// Example usage of the enhanced DashboardLayout with transport configuration
export default function TransportDashboardExample() {
  return (
    <DashboardLayout
      title="Transport Operations Dashboard"
      subtitle="Manage your fleet, drivers, and assignments"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      breadcrumbs={[
        { label: 'Dashboard', href: '/transport' }
      ]}
    >
      <div className="space-y-6">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
          {/* Example transport dashboard content */}
          <div className="sap-card">
            <div className="sap-card-header">
              <h3 className="sap-card-title">Total Vehicles</h3>
            </div>
            <div className="sap-card-content">
              <div className="text-3xl font-bold">42</div>
              <p className="text-sm text-muted-foreground">+2 from last month</p>
            </div>
          </div>

          <div className="sap-card">
            <div className="sap-card-header">
              <h3 className="sap-card-title">Available Vehicles</h3>
            </div>
            <div className="sap-card-content">
              <div className="text-3xl font-bold">28</div>
              <p className="text-sm text-muted-foreground">Ready for assignment</p>
            </div>
          </div>

          <div className="sap-card">
            <div className="sap-card-header">
              <h3 className="sap-card-title">Active Assignments</h3>
            </div>
            <div className="sap-card-content">
              <div className="text-3xl font-bold">14</div>
              <p className="text-sm text-muted-foreground">Currently in progress</p>
            </div>
          </div>

          <div className="sap-card">
            <div className="sap-card-header">
              <h3 className="sap-card-title">Pending Approvals</h3>
            </div>
            <div className="sap-card-content">
              <div className="text-3xl font-bold">7</div>
              <p className="text-sm text-muted-foreground">Require attention</p>
            </div>
          </div>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <div className="sap-card">
            <div className="sap-card-header">
              <h3 className="sap-card-title">Recent Requests</h3>
            </div>
            <div className="sap-card-content">
              <p>Recent access requests and assignments would be displayed here.</p>
            </div>
          </div>

          <div className="sap-card">
            <div className="sap-card-header">
              <h3 className="sap-card-title">Fleet Status</h3>
            </div>
            <div className="sap-card-content">
              <p>Vehicle status overview and maintenance alerts would be shown here.</p>
            </div>
          </div>
        </div>
      </div>
    </DashboardLayout>
  );
}