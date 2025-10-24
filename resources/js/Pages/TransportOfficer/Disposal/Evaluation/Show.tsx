import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPBadge } from '@/components/sap';
import { PageProps } from '@/types';
import {
  ArrowLeft,
  Edit,
  Download,
  FileText,
  Calendar,
  User,
  Star,
  DollarSign,
  AlertTriangle,
  CheckCircle,
  XCircle,
  Clock,
  Camera,
  Trash2
} from 'lucide-react';

interface DisposalEvaluation {
  id: number;
  vehicle: {
    id: number;
    registration_number: string;
    make_model: string;
    year: number;
    current_mileage: number;
    asset_condition: string;
    purchase_date: string;
    book_value: number;
  };
  evaluator: {
    id: number;
    name: string;
    email: string;
  };
  evaluation_date: string;
  evaluation_type: string;
  evaluation_type_label: string;
  recommendation: string;
  recommendation_label: string;
  condition_score: number;
  estimated_repair_cost?: number;
  notes?: string;
  status: string;
  status_label: string;
  inspection_photos: Array<{
    id: number;
    file_path: string;
    file_name: string;
    file_size: number;
  }>;
  created_at: string;
  updated_at: string;
  approved_by?: {
    id: number;
    name: string;
  };
  approved_at?: string;
}

interface EvaluationShowProps extends PageProps {
  evaluation: DisposalEvaluation;
  canEdit: boolean;
  canDelete: boolean;
}

export default function EvaluationShow({
  auth,
  evaluation,
  canEdit,
  canDelete,
}: EvaluationShowProps) {
  const getStatusBadge = (status: string) => {
    const variants: Record<string, { variant: 'success' | 'warning' | 'error' | 'info'; icon: React.ReactNode }> = {
      pending: { variant: 'warning', icon: <Clock size={14} /> },
      approved: { variant: 'success', icon: <CheckCircle size={14} /> },
      rejected: { variant: 'error', icon: <XCircle size={14} /> },
      completed: { variant: 'info', icon: <CheckCircle size={14} /> },
    };
    
    const config = variants[status] || { variant: 'info', icon: <AlertTriangle size={14} /> };
    
    return (
      <SAPBadge variant={config.variant}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
          {config.icon}
          {evaluation.status_label}
        </div>
      </SAPBadge>
    );
  };

  const getRecommendationBadge = (recommendation: string) => {
    const variants: Record<string, { variant: 'success' | 'warning' | 'error' | 'info'; icon: React.ReactNode }> = {
      continue: { variant: 'success', icon: <CheckCircle size={14} /> },
      repair: { variant: 'warning', icon: <AlertTriangle size={14} /> },
      dispose: { variant: 'error', icon: <XCircle size={14} /> },
    };
    
    const config = variants[recommendation] || { variant: 'info', icon: <FileText size={14} /> };
    
    return (
      <SAPBadge variant={config.variant}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
          {config.icon}
          {evaluation.recommendation_label}
        </div>
      </SAPBadge>
    );
  };

  const getConditionColor = (score: number) => {
    if (score >= 8) return '#10b981';
    if (score >= 6) return '#f59e0b';
    if (score >= 4) return '#f97316';
    return '#ef4444';
  };

  const handleDelete = () => {
    if (confirm('Are you sure you want to delete this evaluation? This action cannot be undone.')) {
      router.delete(route('transport.disposal.evaluation.destroy', evaluation.id));
    }
  };

  return (
    <DashboardLayout
      title="Disposal Evaluation Details"
      subtitle={`Evaluation for ${evaluation.vehicle.registration_number}`}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title={`Evaluation - ${evaluation.vehicle.registration_number}`} />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Header */}
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)' }}>
            <SAPButton
              variant="ghost"
              size="sm"
              icon={<ArrowLeft size={16} />}
              onClick={() => router.get(route('transport.disposal.evaluation.index'))}
            >
              Back to Evaluations
            </SAPButton>
            
            <div>
              <h1 style={{ fontSize: '1.5rem', fontWeight: '700', margin: 0 }}>
                Evaluation #{evaluation.id}
              </h1>
              <div style={{ fontSize: '0.875rem', color: '#6b7280', marginTop: '4px' }}>
                Created {new Date(evaluation.created_at).toLocaleDateString()}
              </div>
            </div>
          </div>

          <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
            <SAPButton
              variant="secondary"
              size="sm"
              icon={<Download size={16} />}
              onClick={() => router.get(route('transport.disposal.evaluation.export', evaluation.id))}
            >
              Export PDF
            </SAPButton>
            
            {canEdit && (
              <Link href={route('transport.disposal.evaluation.edit', evaluation.id)}>
                <SAPButton size="sm" icon={<Edit size={16} />}>
                  Edit Evaluation
                </SAPButton>
              </Link>
            )}
            
            {canDelete && evaluation.status === 'pending' && (
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<Trash2 size={16} />}
                onClick={handleDelete}
                style={{ backgroundColor: '#ef4444', color: 'white' }}
              >
                Delete
              </SAPButton>
            )}
          </div>
        </div>

        <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
          {/* Main Content */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Evaluation Overview */}
            <SAPCard title="Evaluation Overview">
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 'var(--sap-space-lg)' }}>
                <div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                    <Calendar size={20} color="#6b7280" />
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Evaluation Date</div>
                      <div style={{ fontWeight: '600' }}>
                        {new Date(evaluation.evaluation_date).toLocaleDateString()}
                      </div>
                    </div>
                  </div>

                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                    <User size={20} color="#6b7280" />
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Evaluator</div>
                      <div style={{ fontWeight: '600' }}>{evaluation.evaluator.name}</div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>{evaluation.evaluator.email}</div>
                    </div>
                  </div>

                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <FileText size={20} color="#6b7280" />
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Evaluation Type</div>
                      <div style={{ fontWeight: '600' }}>{evaluation.evaluation_type_label}</div>
                    </div>
                  </div>
                </div>

                <div>
                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: '4px' }}>Status</div>
                    {getStatusBadge(evaluation.status)}
                  </div>

                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: '4px' }}>Recommendation</div>
                    {getRecommendationBadge(evaluation.recommendation)}
                  </div>

                  {evaluation.approved_by && evaluation.approved_at && (
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Approved By</div>
                      <div style={{ fontWeight: '600' }}>{evaluation.approved_by.name}</div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                        {new Date(evaluation.approved_at).toLocaleDateString()}
                      </div>
                    </div>
                  )}
                </div>
              </div>
            </SAPCard>

            {/* Assessment Results */}
            <SAPCard title="Assessment Results">
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 'var(--sap-space-lg)' }}>
                <div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: 'var(--sap-space-md)' }}>
                    <Star size={20} color={getConditionColor(evaluation.condition_score)} />
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Condition Score</div>
                      <div style={{ 
                        fontSize: '1.5rem', 
                        fontWeight: '700', 
                        color: getConditionColor(evaluation.condition_score) 
                      }}>
                        {evaluation.condition_score}/10
                      </div>
                    </div>
                  </div>

                  {/* Condition Score Bar */}
                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{
                      width: '100%',
                      height: '8px',
                      backgroundColor: '#e5e7eb',
                      borderRadius: '4px',
                      overflow: 'hidden'
                    }}>
                      <div style={{
                        width: `${evaluation.condition_score * 10}%`,
                        height: '100%',
                        backgroundColor: getConditionColor(evaluation.condition_score),
                        transition: 'width 0.3s ease'
                      }} />
                    </div>
                    <div style={{ 
                      display: 'flex', 
                      justifyContent: 'space-between', 
                      fontSize: '0.75rem', 
                      color: '#6b7280',
                      marginTop: '4px'
                    }}>
                      <span>Poor</span>
                      <span>Fair</span>
                      <span>Good</span>
                      <span>Excellent</span>
                    </div>
                  </div>
                </div>

                {evaluation.estimated_repair_cost && (
                  <div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                      <DollarSign size={20} color="#6b7280" />
                      <div>
                        <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Estimated Repair Cost</div>
                        <div style={{ fontSize: '1.5rem', fontWeight: '700', color: '#111827' }}>
                          ${evaluation.estimated_repair_cost.toLocaleString()}
                        </div>
                      </div>
                    </div>
                  </div>
                )}
              </div>

              {evaluation.notes && (
                <div style={{ marginTop: 'var(--sap-space-lg)' }}>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280', marginBottom: 'var(--sap-space-sm)' }}>
                    Inspection Notes
                  </div>
                  <div style={{ 
                    padding: 'var(--sap-space-md)', 
                    backgroundColor: '#f9fafb', 
                    borderRadius: 'var(--sap-border-radius)',
                    lineHeight: '1.6'
                  }}>
                    {evaluation.notes}
                  </div>
                </div>
              )}
            </SAPCard>

            {/* Inspection Photos */}
            {evaluation.inspection_photos.length > 0 && (
              <SAPCard title="Inspection Photos">
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
                  {evaluation.inspection_photos.map((photo) => (
                    <div key={photo.id} style={{ position: 'relative' }}>
                      <img
                        src={`/storage/${photo.file_path}`}
                        alt={photo.file_name}
                        style={{
                          width: '100%',
                          height: '150px',
                          objectFit: 'cover',
                          borderRadius: 'var(--sap-border-radius)',
                          border: '1px solid #e5e7eb',
                          cursor: 'pointer'
                        }}
                        onClick={() => window.open(`/storage/${photo.file_path}`, '_blank')}
                      />
                      <div style={{
                        position: 'absolute',
                        bottom: '8px',
                        left: '8px',
                        right: '8px',
                        backgroundColor: 'rgba(0, 0, 0, 0.7)',
                        color: 'white',
                        padding: '4px 8px',
                        borderRadius: '4px',
                        fontSize: '0.75rem',
                        display: 'flex',
                        alignItems: 'center',
                        gap: '4px'
                      }}>
                        <Camera size={12} />
                        {photo.file_name}
                      </div>
                    </div>
                  ))}
                </div>
              </SAPCard>
            )}
          </div>

          {/* Sidebar */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* Vehicle Information */}
            <SAPCard title="Vehicle Information">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Registration Number</div>
                  <div style={{ fontSize: '1.125rem', fontWeight: '700' }}>
                    {evaluation.vehicle.registration_number}
                  </div>
                </div>
                
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Make & Model</div>
                  <div style={{ fontWeight: '600' }}>{evaluation.vehicle.make_model}</div>
                </div>
                
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Year</div>
                    <div>{evaluation.vehicle.year}</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Mileage</div>
                    <div>{evaluation.vehicle.current_mileage?.toLocaleString()} km</div>
                  </div>
                </div>
                
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Current Condition</div>
                  <div>{evaluation.vehicle.asset_condition}</div>
                </div>
                
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Book Value</div>
                  <div style={{ fontSize: '1.125rem', fontWeight: '700', color: '#059669' }}>
                    ${evaluation.vehicle.book_value?.toLocaleString()}
                  </div>
                </div>
                
                <div>
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Purchase Date</div>
                  <div>{new Date(evaluation.vehicle.purchase_date).toLocaleDateString()}</div>
                </div>
              </div>
            </SAPCard>

            {/* Quick Actions */}
            <SAPCard title="Quick Actions">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <Link href={route('transport.vehicles.show', evaluation.vehicle.id)}>
                  <SAPButton variant="secondary" size="sm" style={{ width: '100%' }}>
                    View Vehicle Details
                  </SAPButton>
                </Link>
                
                <Link href={route('transport.disposal.create', { vehicle_id: evaluation.vehicle.id })}>
                  <SAPButton variant="secondary" size="sm" style={{ width: '100%' }}>
                    Create Disposal Request
                  </SAPButton>
                </Link>
                
                <SAPButton 
                  variant="secondary" 
                  size="sm" 
                  style={{ width: '100%' }}
                  onClick={() => router.get(route('transport.disposal.evaluation.index', { 
                    vehicle_id: evaluation.vehicle.id 
                  }))}
                >
                  View All Evaluations
                </SAPButton>
              </div>
            </SAPCard>

            {/* Evaluation Timeline */}
            <SAPCard title="Timeline">
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                  <div style={{
                    width: '8px',
                    height: '8px',
                    backgroundColor: '#10b981',
                    borderRadius: '50%'
                  }} />
                  <div>
                    <div style={{ fontSize: '0.875rem', fontWeight: '600' }}>Evaluation Created</div>
                    <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                      {new Date(evaluation.created_at).toLocaleString()}
                    </div>
                  </div>
                </div>
                
                {evaluation.updated_at !== evaluation.created_at && (
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <div style={{
                      width: '8px',
                      height: '8px',
                      backgroundColor: '#f59e0b',
                      borderRadius: '50%'
                    }} />
                    <div>
                      <div style={{ fontSize: '0.875rem', fontWeight: '600' }}>Last Updated</div>
                      <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                        {new Date(evaluation.updated_at).toLocaleString()}
                      </div>
                    </div>
                  </div>
                )}
                
                {evaluation.approved_at && (
                  <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <div style={{
                      width: '8px',
                      height: '8px',
                      backgroundColor: '#059669',
                      borderRadius: '50%'
                    }} />
                    <div>
                      <div style={{ fontSize: '0.875rem', fontWeight: '600' }}>Approved</div>
                      <div style={{ fontSize: '0.75rem', color: '#6b7280' }}>
                        {new Date(evaluation.approved_at).toLocaleString()}
                      </div>
                    </div>
                  </div>
                )}
              </div>
            </SAPCard>
          </div>
        </div>
      </div>
    </DashboardLayout>
  );
}