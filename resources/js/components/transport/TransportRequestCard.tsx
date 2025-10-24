import React, { ReactNode, CSSProperties } from 'react';
import { SAPCard, SAPBadge, SAPButton } from '@/components/sap';
import { Eye, Clock } from 'lucide-react';

interface TransportRequest {
  id: number;
  title?: string;
  user_name?: string;
  status: 'pending' | 'approved' | 'rejected' | 'cancelled';
  created_at?: string;
  priority?: 'low' | 'medium' | 'high';
  type?: string;
  description?: string;
}

interface TransportRequestCardProps {
  title: string;
  subtitle?: string;
  requests: TransportRequest[];
  onViewAll?: () => void;
  onViewRequest?: (request: TransportRequest) => void;
  className?: string;
  style?: CSSProperties;
  maxItems?: number;
  showEmpty?: boolean;
  emptyMessage?: string;
  emptyIcon?: ReactNode;
}

export function TransportRequestCard({
  title,
  subtitle,
  requests,
  onViewAll,
  onViewRequest,
  className = '',
  style = {},
  maxItems = 5,
  showEmpty = true,
  emptyMessage = 'No recent requests',
  emptyIcon = <Clock size={48} />,
}: TransportRequestCardProps) {
  const displayRequests = requests.slice(0, maxItems);

  const getBadgeVariant = (status: string) => {
    switch (status) {
      case 'pending':
        return 'warning';
      case 'approved':
        return 'success';
      case 'rejected':
        return 'error';
      case 'cancelled':
        return 'neutral';
      default:
        return 'neutral';
    }
  };

  const getPriorityColor = (priority?: string) => {
    switch (priority) {
      case 'high':
        return 'var(--sap-error)';
      case 'medium':
        return 'var(--sap-warning)';
      case 'low':
        return 'var(--sap-success)';
      default:
        return 'var(--auth-gray-600)';
    }
  };

  const formatDate = (dateString?: string) => {
    if (!dateString) return '';
    try {
      return new Date(dateString).toLocaleDateString();
    } catch {
      return dateString;
    }
  };

  return (
    <SAPCard
      title={title}
      subtitle={subtitle}
      className={`transport-request-card ${className}`}
      style={{
        border: '2px solid var(--auth-primary)',
        ...style,
      }}
      actions={
        onViewAll && (
          <SAPButton variant="secondary" size="sm" onClick={onViewAll}>
            <Eye size={16} />
            View All
          </SAPButton>
        )
      }
    >
      {displayRequests.length > 0 ? (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
          {displayRequests.map((request) => (
            <div
              key={request.id}
              style={{
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                padding: 'var(--sap-space-md)',
                backgroundColor: 'var(--sap-background-2)',
                borderRadius: 'var(--sap-border-radius)',
                cursor: onViewRequest ? 'pointer' : 'default',
                transition: 'all 0.2s ease',
                border: request.priority === 'high' ? '1px solid var(--sap-error)' : 'none',
              }}
              onMouseEnter={(e) => {
                if (onViewRequest) {
                  e.currentTarget.style.backgroundColor = 'var(--sap-background-3)';
                }
              }}
              onMouseLeave={(e) => {
                if (onViewRequest) {
                  e.currentTarget.style.backgroundColor = 'var(--sap-background-2)';
                }
              }}
              onClick={() => onViewRequest?.(request)}
              role={onViewRequest ? 'button' : undefined}
              tabIndex={onViewRequest ? 0 : -1}
              onKeyDown={(e) => {
                if (onViewRequest && (e.key === 'Enter' || e.key === ' ')) {
                  e.preventDefault();
                  onViewRequest(request);
                }
              }}
            >
              <div style={{ flex: 1 }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)', marginBottom: '4px' }}>
                  <div
                    style={{
                      fontSize: 'var(--sap-font-body)',
                      fontWeight: 'var(--auth-font-semibold)',
                      color: 'var(--auth-gray-900)',
                    }}
                  >
                    {request.title || `Request #${request.id}`}
                  </div>
                  {request.priority && (
                    <div
                      style={{
                        width: '8px',
                        height: '8px',
                        borderRadius: '50%',
                        backgroundColor: getPriorityColor(request.priority),
                      }}
                      title={`Priority: ${request.priority}`}
                    />
                  )}
                </div>
                <div
                  style={{
                    fontSize: 'var(--sap-font-caption)',
                    color: 'var(--auth-gray-600)',
                    marginBottom: '2px',
                  }}
                >
                  {request.user_name || 'Unknown User'}
                </div>
                {request.type && (
                  <div
                    style={{
                      fontSize: 'var(--sap-font-caption)',
                      color: 'var(--auth-gray-500)',
                    }}
                  >
                    Type: {request.type}
                  </div>
                )}
                {request.created_at && (
                  <div
                    style={{
                      fontSize: 'var(--sap-font-caption)',
                      color: 'var(--auth-gray-500)',
                    }}
                  >
                    {formatDate(request.created_at)}
                  </div>
                )}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <SAPBadge variant={getBadgeVariant(request.status)}>
                  {request.status}
                </SAPBadge>
              </div>
            </div>
          ))}
        </div>
      ) : (
        showEmpty && (
          <div
            style={{
              textAlign: 'center',
              padding: 'var(--sap-space-xl)',
              color: 'var(--auth-gray-600)',
            }}
          >
            <div style={{ margin: '0 auto var(--sap-space-md)', opacity: 0.5, display: 'flex', justifyContent: 'center' }}>
              {emptyIcon}
            </div>
            <div style={{ fontSize: 'var(--sap-font-body)', marginBottom: '4px' }}>
              {emptyMessage}
            </div>
            <div style={{ fontSize: 'var(--sap-font-caption)' }}>
              New requests will appear here
            </div>
          </div>
        )
      )}
    </SAPCard>
  );
}

export default TransportRequestCard;