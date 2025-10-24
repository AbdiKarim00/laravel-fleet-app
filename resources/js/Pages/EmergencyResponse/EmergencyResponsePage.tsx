import React, { useState, useEffect } from 'react';
import SAPDashboardLayout from '@/layouts/SAPDashboardLayout';
import { EmergencyResponseWidget } from '@/components/sap/EmergencyResponseWidget';
import { Head, usePage } from '@inertiajs/react';
import { emergencyResponseApiService } from '@/services/emergencyResponseApiService';

interface EmergencyIncident {
  id: string;
  type: string;
  description: string;
  location: string;
  status: 'active' | 'resolved' | 'pending' | 'closed'; // Added 'closed' status
  priority: 'low' | 'medium' | 'high' | 'critical';
  reportedAt: string;
  contactPerson: string;
  contactNumber: string;
  resolution_notes?: string; // Added optional resolution notes
  assigned_to?: number; // Added optional assigned user ID
}

export default function EmergencyResponsePage() {
  const [incidents, setIncidents] = useState<EmergencyIncident[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);
  const { auth } = usePage().props as { auth: { user: { id: number, name: string } } };
  const currentUser = auth.user;

  const fetchIncidents = async () => {
    setLoading(true);
    setError(null);
    try {
      const fetchedIncidents = await emergencyResponseApiService.getAllIncidents();
      setIncidents(fetchedIncidents.map(inc => ({
        ...inc,
        status: inc.status === 'reported' || inc.status === 'in_progress' ? 'active' : inc.status as any, // Map backend status to frontend status
        contactPerson: currentUser.name, // Placeholder, ideally fetched from backend user relationship
        contactNumber: 'N/A', // Placeholder
      })));
    } catch (err: any) {
      setError(err.message || 'Failed to fetch incidents.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchIncidents();
  }, []);

  const handleReportIncident = async () => {
    const newIncidentData = {
      type: 'New Incident',
      description: 'Incident reported from frontend',
      location: 'Unknown',
      priority: 'medium',
      user_id: currentUser.id, 
    };
    try {
      await emergencyResponseApiService.reportIncident(newIncidentData as any);
      alert('Incident reported successfully!');
      fetchIncidents(); // Refresh the list of incidents
    } catch (err: any) {
      alert(`Failed to report incident: ${err.message}`);
    }
  };

  const handleViewIncident = (id: string) => {
    alert(`Viewing incident ${id}`);
    // In a real application, this would open a modal with incident details or navigate to a dedicated page.
  };

  const handleResolveIncident = async (id: string) => {
    const resolutionNotes = prompt('Enter resolution notes:');
    if (resolutionNotes) {
      try {
        await emergencyResponseApiService.updateIncident(id, { 
          status: 'resolved', 
          resolution_notes: resolutionNotes,
          assigned_to: currentUser.id // Assign to current user on resolve
        });
        alert(`Incident ${id} resolved successfully!`);
        fetchIncidents(); // Refresh the list of incidents
      } catch (err: any) {
        alert(`Failed to resolve incident: ${err.message}`);
      }
    }
  };

  if (loading) {
    return (
      <SAPDashboardLayout
        title="Emergency Response"
        subtitle="Overview of active emergencies and incidents"
        breadcrumbs={[{ label: 'Emergency Response'}]}
      >
        <Head title="Emergency Response" />
        <div className="p-6 text-center">Loading incidents...</div>
      </SAPDashboardLayout>
    );
  }

  if (error) {
    return (
      <SAPDashboardLayout
        title="Emergency Response"
        subtitle="Overview of active emergencies and incidents"
        breadcrumbs={[{ label: 'Emergency Response'}]}
      >
        <Head title="Emergency Response" />
        <div className="p-6 text-red-500 text-center">Error: {error}</div>
      </SAPDashboardLayout>
    );
  }

  return (
    <SAPDashboardLayout
      title="Emergency Response"
      subtitle="Overview of active emergencies and incidents"
      breadcrumbs={[{ label: 'Emergency Response'}]}
    >
      <Head title="Emergency Response" />
      <div className="p-6">
        <EmergencyResponseWidget
          incidents={incidents.filter(inc => inc.status === 'active')}
          onReportIncident={handleReportIncident}
          onViewIncident={handleViewIncident}
          onResolveIncident={handleResolveIncident}
        />
      </div>
    </SAPDashboardLayout>
  );
}
