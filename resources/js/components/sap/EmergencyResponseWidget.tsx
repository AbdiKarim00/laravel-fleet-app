import React from 'react';
import { SAPCard } from './SAPCard';
import { SAPAlert } from './SAPAlert';
import { SAPButton } from './SAPButton';
import { Bell, AlertTriangle, LifeBuoy } from 'lucide-react';

interface EmergencyIncident {
  id: string;
  type: string;
  description: string;
  location: string;
  status: 'active' | 'resolved' | 'pending';
  priority: 'low' | 'medium' | 'high' | 'critical';
  reportedAt: string;
  contactPerson: string;
  contactNumber: string;
}

interface EmergencyResponseWidgetProps {
  incidents: EmergencyIncident[];
  onReportIncident: () => void;
  onViewIncident: (id: string) => void;
  onResolveIncident: (id: string) => void;
}

export function EmergencyResponseWidget({
  incidents,
  onReportIncident,
  onViewIncident,
  onResolveIncident,
}: EmergencyResponseWidgetProps) {
  const getPriorityVariant = (priority: EmergencyIncident['priority']) => {
    switch (priority) {
      case 'critical':
        return 'destructive';
      case 'high':
        return 'warning';
      case 'medium':
        return 'info';
      default:
        return 'default';
    }
  };

  return (
    <SAPCard
      title="Emergency Response"
      subtitle="Manage active incidents and emergency alerts"
      icon={<LifeBuoy className="h-5 w-5" />}
      actions={
        <SAPButton onClick={onReportIncident} icon={<Bell className="h-4 w-4 mr-2" />}>
          Report New Incident
        </SAPButton>
      }
    >
      <div className="space-y-4">
        {incidents.length === 0 ? (
          <p className="text-center text-gray-500">No active emergencies or incidents.</p>
        ) : (
          incidents.map((incident) => (
            <SAPAlert
              key={incident.id}
              variant={getPriorityVariant(incident.priority)}
              title={`Incident: ${incident.type} - Priority: ${incident.priority.toUpperCase()}`}
              icon={<AlertTriangle className="h-5 w-5" />}
            >
              <div className="flex flex-col md:flex-row md:justify-between">
                <div>
                  <p><strong>Description:</strong> {incident.description}</p>
                  <p><strong>Location:</strong> {incident.location}</p>
                  <p><strong>Status:</strong> {incident.status}</p>
                  <p><strong>Reported At:</strong> {new Date(incident.reportedAt).toLocaleString()}</p>
                  <p><strong>Contact:</strong> {incident.contactPerson} ({incident.contactNumber})</p>
                </div>
                <div className="flex flex-col gap-2 md:ml-4 mt-2 md:mt-0">
                  <SAPButton size="sm" onClick={() => onViewIncident(incident.id)}>
                    View Details
                  </SAPButton>
                  {incident.status === 'active' && (
                    <SAPButton size="sm" variant="secondary" onClick={() => onResolveIncident(incident.id)}>
                      Resolve
                    </SAPButton>
                  )}
                </div>
              </div>
            </SAPAlert>
          ))
        )}
      </div>
    </SAPCard>
  );
}
