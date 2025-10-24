import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPBadge } from '@/components/sap';
import { PageProps } from '@/types';
import {
  Search,
  Plus,
  FileText,
  Clock,
  CheckCircle,
  XCircle,
  AlertTriangle,
  Eye,
  Edit,
  Download
} from 'lucide-react';

interface DisposalEvaluation {
  id: number;
  vehicle: {
    id: number;
    registration_number: string;
    make_model: string;
    year: number;
  };
  evaluator: {
    id: number;
    name: string;
  };
  evaluation_date: string;
  evaluation_type: string;
  recommendation: string;
  condition_score: number;
  status: string;
  notes?: string;
  created_at: string;
}

interface EvaluationIndexProps extends PageProps {
  evaluations: {
    data: DisposalEvaluation[];
    links: any[];
    meta: any;
  };
  filters: {
    search?: string;
    status?: string;
    recommendation?: string;
    sort?: string;
    direction?: string;
  };
  evaluationTypes: Record<string, string>;
  recommendations: Record<string, string>;
  statuses: Record<string, string>;
  stats: {
    total: number;
    pending: number;
    dispose_recommended: number;
    overdue: number;
  };
}

export default function EvaluationIndex({
  auth,
  evaluations,
  filters,
  evaluationTypes,
  recommendations,
  statuses,
  stats,
}: EvaluationIndexProps) {
  const [searchTerm, setSearchTerm] = useState(filters.search || '');
  const [selectedStatus, setSelectedStatus] = useState(filters.status || '');
  const [selectedRecommendation, setSelectedRecommendation] = useState(filters.recommendation || '');

  const handleSearch = () => {
    router.get(route('transport.disposal.evaluation.index'), {
      ...filters,
      search: searchTerm,
      status: selectedStatus,
      recommendation: selectedRecommendation,
    });
  };

  const handleSort = (field: string) => {
    const direction = filters.sort === field && filters.direction === 'asc' ? 'desc' : 'asc';
    router.get(route('transport.disposal.evaluation.index'), {
      ...filters,
      sort: field,
      direction,
    });
  };

  const getStatusBadge = (status: string) => {
    const variants: Record<string, 'success' | 'warning' | 'error' | 'info'> = {
      pending: 'warning',
      approved: 'success',
      rejected: 'error',
      completed: 'info',
    };
    return <SAPBadge variant={variants[status] || 'info'}>{statuses[status] || status}</SAPBadge>;
  };

  const getRecommendationBadge = (recommendation: string) => {
    const variants: Record<string, 'success' | 'warning' | 'error' | 'info'> = {
      continue: 'success',
      repair: 'warning',
      dispose: 'error',
    };
    return <SAPBadge variant={variants[recommendation] || 'info'}>{recommendations[recommendation] || recommendation}</SAPBadge>;
  };

  return (
    <DashboardLayout
      title="Disposal Evaluations"
      subtitle="Vehicle inspection and disposal recommendations"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Disposal Evaluations" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Stats Cards */}
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: 'var(--sap-space-md)' }}>
          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#111827' }}>
                  {stats.total}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Total Evaluations</div>
              </div>
              <FileText size={32} color="#6b7280" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#f59e0b' }}>
                  {stats.pending}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Pending Review</div>
              </div>
              <Clock size={32} color="#f59e0b" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#ef4444' }}>
                  {stats.dispose_recommended}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Dispose Recommended</div>
              </div>
              <AlertTriangle size={32} color="#ef4444" />
            </div>
          </SAPCard>

          <SAPCard>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <div>
                <div style={{ fontSize: '2rem', fontWeight: '700', color: '#dc2626' }}>
                  {stats.overdue}
                </div>
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Overdue</div>
              </div>
              <XCircle size={32} color="#dc2626" />
            </div>
          </SAPCard>
        </div>

        {/* Main Content */}
        <SAPCard
          title="Vehicle Evaluations"
          subtitle="Manage vehicle disposal evaluations and recommendations"
          actions={
            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
              <SAPButton
                variant="secondary"
                size="sm"
                icon={<Download size={16} />}
                onClick={() => router.get(route('transport.disposal.evaluation.analytics'))}
              >
                Export
              </SAPButton>
              <Link href={route('transport.disposal.evaluation.create')}>
                <SAPButton size="sm" icon={<Plus size={16} />}>
                  New Evaluation
                </SAPButton>
              </Link>
            </div>
          }
        >
          {/* Filters */}
          <div style={{ 
            display: 'grid', 
            gridTemplateColumns: 'repeat(4, 1fr)', 
            gap: 'var(--sap-space-md)',
            marginBottom: 'var(--sap-space-lg)'
          }}>
            <SAPInput
              placeholder="Search vehicles..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              onKeyPress={(e) => e.key === 'Enter' && handleSearch()}
              icon={<Search size={16} />}
            />
            <SAPSelect
              value={selectedStatus}
              onChange={(e) => setSelectedStatus(e.target.value)}
              options={[
                { value: '', label: 'All Statuses' },
                ...Object.entries(statuses).map(([key, label]) => ({ value: key, label }))
              ]}
            />
            <SAPSelect
              value={selectedRecommendation}
              onChange={(e) => setSelectedRecommendation(e.target.value)}
              options={[
                { value: '', label: 'All Recommendations' },
                ...Object.entries(recommendations).map(([key, label]) => ({ value: key, label }))
              ]}
            />
            <SAPButton onClick={handleSearch} icon={<Search size={16} />}>
              Search
            </SAPButton>
          </div>

          {/* Table */}
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr style={{ borderBottom: '1px solid #e5e7eb' }}>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('vehicle.registration_number')}>
                    Vehicle
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left', cursor: 'pointer' }}
                      onClick={() => handleSort('evaluation_date')}>
                    Evaluation Date
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Evaluator
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Recommendation
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Condition Score
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'left' }}>
                    Status
                  </th>
                  <th style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody>
                {evaluations.data.map((evaluation) => (
                  <tr key={evaluation.id} style={{ borderBottom: '1px solid #f3f4f6' }}>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div>
                        <div style={{ fontWeight: '600' }}>{evaluation.vehicle.registration_number}</div>
                        <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                          {evaluation.vehicle.make_model} ({evaluation.vehicle.year})
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {new Date(evaluation.evaluation_date).toLocaleDateString()}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {evaluation.evaluator.name}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {getRecommendationBadge(evaluation.recommendation)}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      <div style={{ 
                        display: 'flex', 
                        alignItems: 'center', 
                        gap: 'var(--sap-space-xs)' 
                      }}>
                        <span style={{ fontWeight: '600' }}>{evaluation.condition_score}/10</span>
                        <div style={{
                          width: '60px',
                          height: '4px',
                          backgroundColor: '#e5e7eb',
                          borderRadius: '2px',
                          overflow: 'hidden'
                        }}>
                          <div style={{
                            width: `${evaluation.condition_score * 10}%`,
                            height: '100%',
                            backgroundColor: evaluation.condition_score >= 7 ? '#10b981' : 
                                           evaluation.condition_score >= 4 ? '#f59e0b' : '#ef4444'
                          }} />
                        </div>
                      </div>
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)' }}>
                      {getStatusBadge(evaluation.status)}
                    </td>
                    <td style={{ padding: 'var(--sap-space-md)', textAlign: 'center' }}>
                      <div style={{ display: 'flex', gap: 'var(--sap-space-xs)', justifyContent: 'center' }}>
                        <Link href={route('transport.disposal.evaluation.show', evaluation.id)}>
                          <SAPButton variant="ghost" size="sm" icon={<Eye size={14} />} />
                        </Link>
                        <Link href={route('transport.disposal.evaluation.edit', evaluation.id)}>
                          <SAPButton variant="ghost" size="sm" icon={<Edit size={14} />} />
                        </Link>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Pagination would go here */}
        </SAPCard>
      </div>
    </DashboardLayout>
  );
}