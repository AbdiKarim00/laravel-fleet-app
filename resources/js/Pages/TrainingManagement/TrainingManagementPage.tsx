import React, { useState, useEffect } from 'react';
import SAPDashboardLayout from '@/layouts/SAPDashboardLayout';
import { Head } from '@inertiajs/react';
import { TrainingManagementWidget } from '@/components/sap/TrainingManagementWidget';
import { trainingManagementApiService } from '@/services/trainingManagementApiService';

interface DriverTrainingRecord {
  id: string;
  driver_id: number;
  training_type: string;
  institution?: string;
  completion_date: string;
  expiry_date?: string;
  certificate_path?: string;
  status: 'completed' | 'scheduled' | 'expired' | 'cancelled';
  notes?: string;
}

interface TrainingEffectivenessData {
  month: string;
  trainings: number;
  incidents_post_training: number;
}

export default function TrainingManagementPage() {
  const [totalTrainingsCompleted, setTotalTrainingsCompleted] = useState<number>(0);
  const [expiringCertificationsCount, setExpiringCertificationsCount] = useState<number>(0);
  const [trainingEffectiveness, setTrainingEffectiveness] = useState<TrainingEffectivenessData[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);

  const fetchTrainingData = async () => {
    setLoading(true);
    setError(null);
    try {
      const [allTrainings, expiringCerts, effectivenessAnalysis] = await Promise.all([
        trainingManagementApiService.getAllTrainings(),
        trainingManagementApiService.getExpiringCertifications(),
        trainingManagementApiService.analyzeEffectiveness(),
      ]);

      setTotalTrainingsCompleted(allTrainings.filter(t => t.status === 'completed').length);
      setExpiringCertificationsCount(expiringCerts.length);
      setTrainingEffectiveness(effectivenessAnalysis.correlation_data);
    } catch (err: any) {
      setError(err.message || 'Failed to fetch training data.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchTrainingData();
  }, []);

  const handleScheduleTraining = () => {
    alert('Opening form to schedule new training!');
    // In a real application, this would open a modal or navigate to a form.
  };

  const handleViewAllTrainings = () => {
    alert('Viewing all training records!');
    // In a real application, this would navigate to a detailed list view.
  };

  const handleViewExpiringCertifications = () => {
    alert('Viewing expiring certifications!');
    // In a real application, this would navigate to a filtered list view.
  };

  if (loading) {
    return (
      <SAPDashboardLayout
        title="Training Management"
        subtitle="Manage driver training and certifications"
        breadcrumbs={[{ label: 'Training Management'}]}
      >
        <Head title="Training Management" />
        <div className="p-6 text-center">Loading training data...</div>
      </SAPDashboardLayout>
    );
  }

  if (error) {
    return (
      <SAPDashboardLayout
        title="Training Management"
        subtitle="Manage driver training and certifications"
        breadcrumbs={[{ label: 'Training Management'}]}
      >
        <Head title="Training Management" />
        <div className="p-6 text-red-500 text-center">Error: {error}</div>
      </SAPDashboardLayout>
    );
  }

  return (
    <SAPDashboardLayout
      title="Training Management"
      subtitle="Manage driver training and certifications"
      breadcrumbs={[{ label: 'Training Management'}]}
    >
      <Head title="Training Management" />
      <div className="p-6">
        <TrainingManagementWidget
          totalTrainingsCompleted={totalTrainingsCompleted}
          expiringCertificationsCount={expiringCertificationsCount}
          trainingEffectiveness={trainingEffectiveness}
          onScheduleTraining={handleScheduleTraining}
          onViewAllTrainings={handleViewAllTrainings}
          onViewExpiringCertifications={handleViewExpiringCertifications}
        />
      </div>
    </SAPDashboardLayout>
  );
}
