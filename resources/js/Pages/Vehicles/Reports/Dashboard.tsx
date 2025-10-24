import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function Dashboard() {
  return (
    <DashboardLayout title="Vehicle Reports Dashboard">
      <Head title="Vehicle Reports Dashboard" />
      {/* Dashboard content goes here */}
      <h1 className="text-2xl font-bold">Vehicle Reports Dashboard</h1>
      <p>This is the dashboard for vehicle reports.</p>
    </DashboardLayout>
  );
}