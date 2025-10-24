import React from 'react';
import { Bell, Clock, CheckCircle, XCircle, User, Calendar, FileText, MessageSquare } from 'lucide-react';
import SAPModal from '../sap/SAPModal';
import { SAPButton } from '../sap/SAPButton';
import { SAPBadge } from '../sap/SAPBadge';
import { SAPDetailItem } from '../sap/SAPDetailItem';

interface AccessRequest {
  id: number;
  name: string;
  email: string;
  department?: string;
  position?: string;
  requested_role: string;
  reason: string;
  status: 'pending' | 'approved' | 'rejected';
  priority: 'low' | 'medium' | 'high' | 'urgent';
  request_type: string;
  created_at: string;
  processed_at?: string;
  processed_by?: {
    id: number;
    name: string;
  };
  admin_notes?: string;
  rejection_reason?: string;
}

interface NotificationData {
  id: number;
  type: 'access_request_submitted' | 'access_request_approved' | 'access_request_rejected' | 'access_request_pending';
  title: string;
  message: string;
  created_at: string;
  read_at?: string;
  access_request?: AccessRequest;
  metadata?: {
    [key: string]: any;
  };
}

interface NotificationDetailsModalProps {
  isOpen: boolean;
  onClose: () => void;
  notification: NotificationData | null;
  loading?: boolean;
}

export default function NotificationDetailsModal({
  isOpen,
  onClose,
  notification,
  loading = false
}: NotificationDetailsModalProps) {
  if (!notification) return null;

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'approved':
        return <CheckCircle size={16} className="text-green-600" />;
      case 'rejected':
        return <XCircle size={16} className="text-red-600" />;
      case 'pending':
        return <Clock size={16} className="text-yellow-600" />;
      default:
        return <Bell size={16} className="text-blue-600" />;
    }
  };

  const getStatusBadgeVariant = (status: string) => {
    switch (status) {
      case 'approved':
        return 'success';
      case 'rejected':
        return 'destructive';
      case 'pending':
        return 'warning';
      default:
        return 'default';
    }
  };

  const getPriorityBadgeVariant = (priority: string) => {
    switch (priority) {
      case 'urgent':
        return 'destructive';
      case 'high':
        return 'warning';
      case 'medium':
        return 'default';
      case 'low':
        return 'secondary';
      default:
        return 'default';
    }
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  };

  const formatRequestType = (type: string) => {
    return type
      .split('_')
      .map(word => word.charAt(0).toUpperCase() + word.slice(1))
      .join(' ');
  };

  const getNotificationIcon = () => {
    if (notification.access_request) {
      return getStatusIcon(notification.access_request.status);
    }
    return <Bell size={20} className="text-blue-600" />;
  };

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={onClose}
      title="Notification Details"
      subtitle="Access request notification information"
      size="lg"
      variant="info"
      icon={getNotificationIcon()}
      loading={loading}
      actions={
        <SAPButton
          variant="outline"
          onClick={onClose}
        >
          Close
        </SAPButton>
      }
    >
      <div className="space-y-6">
        {/* Notification Summary */}
        <div className="bg-gray-50 rounded-lg p-4">
          <div className="flex items-start gap-3">
            <div className="flex-shrink-0 mt-1">
              {getNotificationIcon()}
            </div>
            <div className="flex-1">
              <h3 className="font-medium text-gray-900 mb-1">
                {notification.title}
              </h3>
              <p className="text-gray-600 text-sm mb-2">
                {notification.message}
              </p>
              <div className="flex items-center gap-2 text-xs text-gray-500">
                <Calendar size={12} />
                <span>Received {formatDate(notification.created_at)}</span>
                {notification.read_at && (
                  <>
                    <span>•</span>
                    <span>Read {formatDate(notification.read_at)}</span>
                  </>
                )}
              </div>
            </div>
          </div>
        </div>

        {/* Access Request Details */}
        {notification.access_request && (
          <div className="space-y-4">
            <div className="flex items-center justify-between">
              <h4 className="font-medium text-gray-900 flex items-center gap-2">
                <FileText size={16} />
                Access Request Details
              </h4>
              <div className="flex items-center gap-2">
                <SAPBadge 
                  variant={getStatusBadgeVariant(notification.access_request.status)}
                  size="sm"
                >
                  {notification.access_request.status === 'pending' 
                    ? 'Pending Admin Approval' 
                    : notification.access_request.status.charAt(0).toUpperCase() + notification.access_request.status.slice(1)
                  }
                </SAPBadge>
                <SAPBadge 
                  variant={getPriorityBadgeVariant(notification.access_request.priority)}
                  size="sm"
                >
                  {notification.access_request.priority.charAt(0).toUpperCase() + notification.access_request.priority.slice(1)} Priority
                </SAPBadge>
              </div>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <SAPDetailItem
                label="Requester"
                value={notification.access_request.name}
                icon={<User size={14} />}
              />
              <SAPDetailItem
                label="Email"
                value={notification.access_request.email}
              />
              <SAPDetailItem
                label="Department"
                value={notification.access_request.department || 'Not specified'}
              />
              <SAPDetailItem
                label="Position"
                value={notification.access_request.position || 'Not specified'}
              />
              <SAPDetailItem
                label="Requested Role"
                value={notification.access_request.requested_role}
              />
              <SAPDetailItem
                label="Request Type"
                value={formatRequestType(notification.access_request.request_type)}
              />
              <SAPDetailItem
                label="Submitted"
                value={formatDate(notification.access_request.created_at)}
                icon={<Calendar size={14} />}
              />
              {notification.access_request.processed_at && (
                <SAPDetailItem
                  label="Processed"
                  value={formatDate(notification.access_request.processed_at)}
                  icon={<Calendar size={14} />}
                />
              )}
            </div>

            {/* Request Reason */}
            <div>
              <SAPDetailItem
                label="Business Justification"
                value={notification.access_request.reason}
                multiline
              />
            </div>

            {/* Processing Information */}
            {notification.access_request.processed_by && (
              <div className="bg-blue-50 rounded-lg p-4">
                <h5 className="font-medium text-blue-900 mb-2 flex items-center gap-2">
                  <MessageSquare size={16} />
                  Processing Information
                </h5>
                <div className="space-y-2">
                  <SAPDetailItem
                    label="Processed By"
                    value={notification.access_request.processed_by.name}
                    icon={<User size={14} />}
                  />
                  {notification.access_request.admin_notes && (
                    <SAPDetailItem
                      label="Admin Notes"
                      value={notification.access_request.admin_notes}
                      multiline
                    />
                  )}
                  {notification.access_request.rejection_reason && (
                    <SAPDetailItem
                      label="Rejection Reason"
                      value={notification.access_request.rejection_reason}
                      multiline
                    />
                  )}
                </div>
              </div>
            )}
          </div>
        )}

        {/* Additional Metadata */}
        {notification.metadata && Object.keys(notification.metadata).length > 0 && (
          <div className="bg-gray-50 rounded-lg p-4">
            <h5 className="font-medium text-gray-900 mb-2">Additional Information</h5>
            <div className="space-y-1">
              {Object.entries(notification.metadata).map(([key, value]) => (
                <SAPDetailItem
                  key={key}
                  label={key.charAt(0).toUpperCase() + key.slice(1).replace(/_/g, ' ')}
                  value={typeof value === 'string' ? value : JSON.stringify(value)}
                />
              ))}
            </div>
          </div>
        )}
      </div>
    </SAPModal>
  );
}