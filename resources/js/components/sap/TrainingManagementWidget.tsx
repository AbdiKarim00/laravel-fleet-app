import React from 'react';
import SAPCard from '@/components/sap/SAPCard';
import { SAPButton } from '@/components/sap/SAPButton';
import SAPMetricTile from '@/components/sap/SAPMetricTile';
import LineChart from '@/components/charts/LineChart';
import { BookOpen, CalendarCheck, Award, TrendingUp } from 'lucide-react';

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

interface TrainingManagementWidgetProps {
  totalTrainingsCompleted: number;
  expiringCertificationsCount: number;
  trainingEffectiveness: TrainingEffectivenessData[];
  onScheduleTraining: () => void;
  onViewAllTrainings: () => void;
  onViewExpiringCertifications: () => void;
}

export function TrainingManagementWidget({
  totalTrainingsCompleted,
  expiringCertificationsCount,
  trainingEffectiveness,
  onScheduleTraining,
  onViewAllTrainings,
  onViewExpiringCertifications,
}: TrainingManagementWidgetProps) {
  const chartData = [
    { name: 'Trainings Completed', data: trainingEffectiveness.map(item => ({ x: item.month, y: item.trainings })) },
    { name: 'Incidents Post Training', data: trainingEffectiveness.map(item => ({ x: item.month, y: item.incidents_post_training })) },
  ];

  return (
    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <SAPCard
        title="Training Overview"
        subtitle="Manage driver training and certifications"
        icon={<BookOpen className="h-5 w-5" />}
        className="lg:col-span-2"
        actions={
          <div className="flex flex-wrap gap-2">
            <SAPButton onClick={onScheduleTraining} icon={<CalendarCheck className="h-4 w-4 mr-2" />}>
              Schedule New Training
            </SAPButton>
            <SAPButton variant="secondary" onClick={onViewAllTrainings}>
              View All Trainings
            </SAPButton>
          </div>
        }
      >
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <SAPMetricTile
            title="Total Trainings Completed"
            value={totalTrainingsCompleted}
            icon={<Award className="h-6 w-6" />}
            variant="success"
          />
          <SAPMetricTile
            title="Expiring Certifications"
            value={expiringCertificationsCount}
            icon={<CalendarCheck className="h-6 w-6" />}
            variant="warning"
            onClick={onViewExpiringCertifications}
            className="cursor-pointer"
          />
        </div>

        <h3 className="text-lg font-semibold mt-6 mb-3">Training Effectiveness Trends</h3>
        {trainingEffectiveness.length > 0 ? (
          <LineChart
            data={chartData}
            title="Training vs. Incidents"
            description="Correlation between completed trainings and post-training incidents"
          />
        ) : (
          <p className="text-center text-gray-500">No effectiveness data available.</p>
        )}
      </SAPCard>

      {/* Placeholder for other training related info or actions */}
      <SAPCard
        title="Skill Gap Analysis"
        subtitle="Identify areas for driver development"
        icon={<TrendingUp className="h-5 w-5" />}
      >
        <p className="text-sm text-gray-500">Run competency assessments to identify and address skill gaps across your fleet. Recommend targeted training programs for continuous improvement and compliance.</p>
        <SAPButton size="sm" className="mt-4">
          Run Assessment
        </SAPButton>
      </SAPCard>
    </div>
  );
}
