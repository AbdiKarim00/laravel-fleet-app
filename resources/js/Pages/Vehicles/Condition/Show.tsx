import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function Show() {
  return (
    <DashboardLayout title="View Vehicle Condition">
      <Head title="View Vehicle Condition" />
      {/* Show content goes here */}
      <h1 className="text-2xl font-bold">View Vehicle Condition</h1>
      <p>This is the page to view a specific vehicle condition.</p>
    </DashboardLayout>
  );
}