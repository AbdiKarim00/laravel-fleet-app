import React from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head } from '@inertiajs/react';

export default function Create() {
  return (
    <DashboardLayout title="Create Vehicle Request">
      <Head title="Create Vehicle Request" />
      {/* Create form content goes here */}
      <h1 className="text-2xl font-bold">Create Vehicle Request</h1>
      <p>This is the page to create new vehicle requests.</p>
    </DashboardLayout>
  );
}