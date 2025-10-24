import { Head, router, useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPMetricTile,
  SAPTable,
  SAPButton,
  SAPFilterCard,
  SAPBadge,
  SAPPagination,
  SAPAlert,
  SAPSelect,
  SAPInput,
  SAPTextarea
} from '@/components/sap';
import {
  ArrowLeft,
  CheckCircle,
  AlertTriangle,
  Users,
  Car,
  Target,
  Shield,
  FileText,
  Check,
  X,
  Eye
} from 'lucide-react';
import { useState, useEffect } from 'react';
import { format, parseISO } from 'date-fns';

interface AssignmentForVerification {
  id: number;
  assignment_number: string;
  purpose: string;
  status: string;
  closure_status: string;
  driver: {
    name: string;
    personal_number: string;
  };
  vehicle: {
    registration_number: string;
    make_model: string;
  };
  completed_date: string;
  quality_rating?: number;
  completion_notes?: string;
  issues_encountered?: string[];
  fuel_level_end?: number;
  mileage_end?: number;
  vehicle_condition?: string;
}

interface VerificationHistory {
  id: number;
  verified_by: {
    name: string;
  };
  verification_status: string;
  verification_notes: string;
  created_at: string;
}

interface AssignmentsClosureVerifyProps extends PageProps {
  assignment: AssignmentForVerification;
  verificationHistory: VerificationHistory[];
  filters: {
    verification_status?: string;
  };
}

export default function AssignmentsClosureVerify({ 
  assignment, 
  verificationHistory,
  filters
}: AssignmentsClosureVerifyProps) {
  const { data, setData, post, processing, errors } = useForm({
    verification_status: 'approved',
    verification_notes: '',
    quality_score_adjustment: 0,
    follow_up_required: false as boolean,
    follow_up_notes: '',
  });

  const handleBack = () => {
    router.visit('/transport/assignments/closure');
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post(`/transport/assignments/closure/${assignment.id}/verify`, {
      onSuccess: () => {
        router.visit('/transport/assignments/closure');
      },
      onError: (errors) => {
        console.error('Verification failed:', errors);
      }
    });
  };

  const getClosureStatusBadgeVariant = (status: string): 'success' | 'warning' | 'error' | 'info' | 'neutral' => {
    switch (status.toLowerCase()) {
      case 'completed':
        return 'success';
      case 'pending':
        return 'warning';
      case 'verified':
        return 'info'; // Changed from 'primary' to 'info' since 'primary' is not supported
      case 'rejected':
        return 'error';
      case 'requires_review':
        return 'info';
      default:
        return 'neutral';
    }
  };

  const getQualityRatingBadgeVariant = (rating: number) => {
    if (rating >= 8) return 'success';
    if (rating >= 6) return 'warning';
    if (rating >= 4) return 'neutral';
    return 'error';
  };

  return (
    <DashboardLayout
      title={`Verify Assignment Closure #${assignment.assignment_number}`}
      subtitle="Review and verify assignment completion"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Assignment Management', href: '/transport/assignments' },
        { label: 'Assignment Closure', href: '/transport/assignments/closure' },
        { label: 'Verify' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <SAPButton
          variant="secondary"
          onClick={handleBack}
          icon={<ArrowLeft size={16} />}
        >
          Back to Closure
        </SAPButton>
      }
    >
      <Head title={`Verify Assignment Closure #${assignment.assignment_number} - Transport`} />

      <div className="max-w-6xl mx-auto">
        <form onSubmit={handleSubmit} className="space-y-6">
          <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div className="lg:col-span-2 space-y-6">
              <SAPCard
                title="Assignment Details"
                subtitle="Key information about this assignment"
              >
                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <div>
                    <h4 className="font-medium text-gray-900 mb-2">Assignment Information</h4>
                    <div className="space-y-2">
                      <div className="flex justify-between">
                        <span className="text-gray-600">Assignment #</span>
                        <span className="font-medium">{assignment.assignment_number}</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Purpose</span>
                        <span className="font-medium">{assignment.purpose}</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Status</span>
                        <SAPBadge variant={getClosureStatusBadgeVariant(assignment.status)}>
                          {assignment.status}
                        </SAPBadge>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Closure Status</span>
                        <SAPBadge variant={getClosureStatusBadgeVariant(assignment.closure_status)}>
                          {assignment.closure_status}
                        </SAPBadge>
                      </div>
                    </div>
                  </div>
                  
                  <div>
                    <h4 className="font-medium text-gray-900 mb-2">Resource Information</h4>
                    <div className="space-y-2">
                      <div className="flex justify-between">
                        <span className="text-gray-600">Driver</span>
                        <span className="font-medium">{assignment.driver?.name}</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Driver ID</span>
                        <span className="font-medium">#{assignment.driver?.personal_number}</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Vehicle</span>
                        <span className="font-medium">{assignment.vehicle?.registration_number}</span>
                      </div>
                      <div className="flex justify-between">
                        <span className="text-gray-600">Vehicle Model</span>
                        <span className="font-medium">{assignment.vehicle?.make_model}</span>
                      </div>
                    </div>
                  </div>
                </div>
              </SAPCard>

              <SAPCard
                title="Completion Details"
                subtitle="Information provided during assignment completion"
              >
                <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <div>
                    <h4 className="font-medium text-gray-900 mb-2">Performance Metrics</h4>
                    <div className="space-y-3">
                      <div>
                        <div className="flex justify-between mb-1">
                          <span className="text-gray-600">Quality Rating</span>
                          <SAPBadge variant={getQualityRatingBadgeVariant(assignment.quality_rating || 0)}>
                            {assignment.quality_rating}/10
                          </SAPBadge>
                        </div>
                        <div className="w-full bg-gray-200 rounded-full h-2">
                          <div 
                            className="bg-blue-600 h-2 rounded-full" 
                            style={{ width: `${(assignment.quality_rating || 0) * 10}%` }}
                          ></div>
                        </div>
                      </div>
                      
                      <div className="flex justify-between">
                        <span className="text-gray-600">Completion Date</span>
                        <span className="font-medium">
                          {assignment.completed_date ? format(parseISO(assignment.completed_date), 'MMM dd, yyyy') : 'N/A'}
                        </span>
                      </div>
                      
                      <div className="flex justify-between">
                        <span className="text-gray-600">End Mileage</span>
                        <span className="font-medium">{assignment.mileage_end || 'N/A'} km</span>
                      </div>
                      
                      <div className="flex justify-between">
                        <span className="text-gray-600">End Fuel Level</span>
                        <span className="font-medium">{assignment.fuel_level_end || 'N/A'}%</span>
                      </div>
                      
                      <div className="flex justify-between">
                        <span className="text-gray-600">Vehicle Condition</span>
                        <SAPBadge variant={assignment.vehicle_condition === 'excellent' ? 'success' : assignment.vehicle_condition === 'good' ? 'info' : 'warning'}>
                          {assignment.vehicle_condition || 'N/A'}
                        </SAPBadge>
                      </div>
                    </div>
                  </div>
                  
                  <div>
                    <h4 className="font-medium text-gray-900 mb-2">Notes & Issues</h4>
                    <div className="space-y-3">
                      <div>
                        <span className="text-gray-600 text-sm">Completion Notes</span>
                        <div className="mt-1 p-3 bg-gray-50 rounded text-sm">
                          {assignment.completion_notes || 'No completion notes provided'}
                        </div>
                      </div>
                      
                      <div>
                        <span className="text-gray-600 text-sm">Issues Encountered</span>
                        <div className="mt-1">
                          {assignment.issues_encountered && assignment.issues_encountered.length > 0 ? (
                            <ul className="list-disc list-inside text-sm space-y-1">
                              {assignment.issues_encountered.map((issue, index) => (
                                <li key={index} className="text-gray-700">{issue}</li>
                              ))}
                            </ul>
                          ) : (
                            <div className="text-sm text-gray-500">No issues reported</div>
                          )}
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </SAPCard>
            </div>
            
            <div className="space-y-6">
              <SAPCard
                title="Verification"
                subtitle="Review and verify this assignment closure"
              >
                <div className="space-y-4">
                  <div className="space-y-2">
                    <label className="block text-sm font-medium text-gray-700">
                      Verification Status
                    </label>
                    <div className="space-y-2">
                      <div className="flex items-center">
                        <input
                          type="radio"
                          id="verification-approved"
                          name="verification_status"
                          value="approved"
                          checked={data.verification_status === 'approved'}
                          onChange={(e) => setData('verification_status', e.target.value)}
                          className="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500"
                        />
                        <label htmlFor="verification-approved" className="ml-3 flex items-center">
                          <Check className="h-4 w-4 text-green-500 mr-2" />
                          <span className="block text-sm text-gray-700">Approve Closure</span>
                        </label>
                      </div>
                      <div className="flex items-center">
                        <input
                          type="radio"
                          id="verification-rejected"
                          name="verification_status"
                          value="rejected"
                          checked={data.verification_status === 'rejected'}
                          onChange={(e) => setData('verification_status', e.target.value)}
                          className="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500"
                        />
                        <label htmlFor="verification-rejected" className="ml-3 flex items-center">
                          <X className="h-4 w-4 text-red-500 mr-2" />
                          <span className="block text-sm text-gray-700">Reject Closure</span>
                        </label>
                      </div>
                      <div className="flex items-center">
                        <input
                          type="radio"
                          id="verification-review"
                          name="verification_status"
                          value="requires_review"
                          checked={data.verification_status === 'requires_review'}
                          onChange={(e) => setData('verification_status', e.target.value)}
                          className="h-4 w-4 text-blue-600 border-gray-300 focus:ring-blue-500"
                        />
                        <label htmlFor="verification-review" className="ml-3 flex items-center">
                          <Eye className="h-4 w-4 text-yellow-500 mr-2" />
                          <span className="block text-sm text-gray-700">Requires Further Review</span>
                        </label>
                      </div>
                    </div>
                  </div>
                  
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">
                      Quality Score Adjustment
                    </label>
                    <div className="flex items-center gap-2">
                      <input
                        type="range"
                        min="-2"
                        max="2"
                        value={data.quality_score_adjustment}
                        onChange={(e) => setData('quality_score_adjustment', parseInt(e.target.value) || 0)}
                        className="w-full"
                      />
                      <span className="text-sm font-medium w-8">
                        {data.quality_score_adjustment > 0 ? `+${data.quality_score_adjustment}` : data.quality_score_adjustment}
                      </span>
                    </div>
                    <p className="text-xs text-gray-500 mt-1">
                      Adjust the quality score based on your review
                    </p>
                  </div>
                  
                  <SAPTextarea
                    label="Verification Notes"
                    value={data.verification_notes}
                    onChange={(e) => setData('verification_notes', e.target.value)}
                    placeholder="Add notes about your verification decision..."
                    rows={3}
                  />
                  
                  <div className="flex items-center">
                    <input
                      type="checkbox"
                      id="follow_up_required"
                      checked={data.follow_up_required}
                      onChange={(e) => setData('follow_up_required', e.target.checked as any)}
                      className="h-4 w-4 text-blue-600 rounded"
                    />
                    <label htmlFor="follow_up_required" className="ml-2 block text-sm text-gray-700">
                      Follow-up Required
                    </label>
                  </div>
                  
                  {data.follow_up_required && (
                    <SAPTextarea
                      label="Follow-up Notes"
                      value={data.follow_up_notes}
                      onChange={(e) => setData('follow_up_notes', e.target.value)}
                      placeholder="Specify what follow-up actions are needed..."
                      rows={2}
                    />
                  )}
                </div>
                
                <div className="mt-6 flex gap-3">
                  <SAPButton
                    type="button"
                    variant="secondary"
                    onClick={handleBack}
                    disabled={processing}
                  >
                    Cancel
                  </SAPButton>
                  <SAPButton
                    type="submit"
                    variant="primary"
                    disabled={processing}
                    icon={processing ? undefined : <Shield size={16} />}
                  >
                    {processing ? 'Verifying...' : 'Submit Verification'}
                  </SAPButton>
                </div>
              </SAPCard>
              
              <SAPCard
                title="Quick Actions"
                subtitle="Common verification operations"
              >
                <div className="grid grid-cols-2 gap-2">
                  <SAPButton
                    variant="secondary"
                    size="sm"
                    icon={<Eye size={14} />}
                  >
                    View Details
                  </SAPButton>
                  <SAPButton
                    variant="secondary"
                    size="sm"
                    icon={<FileText size={14} />}
                  >
                    Generate Report
                  </SAPButton>
                  <SAPButton
                    variant="secondary"
                    size="sm"
                    icon={<CheckCircle size={14} />}
                  >
                    Approve All
                  </SAPButton>
                  <SAPButton
                    variant="secondary"
                    size="sm"
                    icon={<AlertTriangle size={14} />}
                  >
                    Flag Issues
                  </SAPButton>
                </div>
              </SAPCard>
            </div>
          </div>
          
          {verificationHistory && verificationHistory.length > 0 && (
            <SAPCard
              title="Verification History"
              subtitle="Previous verification actions for this assignment"
            >
              <div className="space-y-4">
                {verificationHistory.map((history, index) => (
                  <div key={history.id} className="border border-gray-200 rounded-lg p-4">
                    <div className="flex justify-between items-start">
                      <div>
                        <div className="font-medium">{history.verified_by?.name || 'Unknown User'}</div>
                        <div className="text-sm text-gray-600">
                          {format(parseISO(history.created_at), 'MMM dd, yyyy HH:mm')}
                        </div>
                      </div>
                      <SAPBadge variant={getClosureStatusBadgeVariant(history.verification_status)}>
                        {history.verification_status}
                      </SAPBadge>
                    </div>
                    {history.verification_notes && (
                      <div className="mt-2 p-3 bg-gray-50 rounded text-sm">
                        {history.verification_notes}
                      </div>
                    )}
                  </div>
                ))}
              </div>
            </SAPCard>
          )}
        </form>
      </div>
    </DashboardLayout>
  );
}