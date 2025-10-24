import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import DashboardLayout from '@/layouts/DashboardLayout';
import {
    SAPCard,
    SAPButton,
    SAPBadge,
    SAPAlert
} from '@/components/sap';
import AccessRequestApprovalModal from '@/components/modals/AccessRequestApprovalModal';
import AccessRequestRejectionModal from '@/components/modals/AccessRequestRejectionModal';
import AccessRequestStatusIndicator, { getStatusIcon, getSimplifiedStatusText } from '@/components/AccessRequestStatusIndicator';
import { AccessRequest as AccessRequestType, ApprovalData, RejectionData } from '@/types/AccessRequestTypes';
import { 
    ArrowLeft,
    User,
    Mail,
    Phone,
    Building,
    Calendar,
    Shield,
    FileText,
    Clock,
    CheckCircle,
    XCircle,
    AlertTriangle,
    ThumbsUp,
    ThumbsDown,
    Settings,
    Eye,
    Zap
} from 'lucide-react';

interface AccessRequestShowProps extends PageProps {
    accessRequest: AccessRequestType;
    workflowStatus: {
        current_status: string;
        is_pending: boolean;
        is_approved: boolean;
        is_rejected: boolean;
    };
    provisioningSummary: any;
    canApprove: boolean;
}

export default function AccessRequestShow({ 
    auth, 
    accessRequest, 
    workflowStatus, 
    provisioningSummary, 
    canApprove 
}: AccessRequestShowProps) {
    const [showApprovalModal, setShowApprovalModal] = useState(false);
    const [showRejectionModal, setShowRejectionModal] = useState(false);
    const [modalLoading, setModalLoading] = useState(false);

    const handleApprove = async (data: ApprovalData): Promise<void> => {
        setModalLoading(true);
        
        return new Promise((resolve, reject) => {
            router.post(route('admin.access-requests.approve', accessRequest.id), {
                admin_notes: data.adminNotes
            }, {
                onSuccess: () => {
                    setModalLoading(false);
                    resolve();
                },
                onError: (errors) => {
                    setModalLoading(false);
                    reject(new Error(errors.message || 'Failed to approve request'));
                }
            });
        });
    };

    const handleReject = async (data: RejectionData): Promise<void> => {
        setModalLoading(true);
        
        return new Promise((resolve, reject) => {
            router.post(route('admin.access-requests.reject', accessRequest.id), {
                rejection_reason: data.rejectionReason,
                admin_notes: data.adminNotes
            }, {
                onSuccess: () => {
                    setModalLoading(false);
                    resolve();
                },
                onError: (errors) => {
                    setModalLoading(false);
                    reject(new Error(errors.message || 'Failed to reject request'));
                }
            });
        });
    };

    const closeModals = () => {
        setShowApprovalModal(false);
        setShowRejectionModal(false);
    };

    // Status functions are now imported from AccessRequestStatusIndicator component



    return (
        <DashboardLayout
            title={`Access Request #${accessRequest.id}`}
            subtitle={`${accessRequest.formatted_request_type} for ${accessRequest.name}`}
            breadcrumbs={[
                { label: 'Admin', href: '/admin' },
                { label: 'Access Requests', href: route('admin.access-requests.index') },
                { label: `Request #${accessRequest.id}` }
            ]}
            actions={
                <>
                    <Link
                        href={route('admin.access-requests.index')}
                        className="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150"
                    >
                        <ArrowLeft size={16} className="mr-2" />
                        Back to List
                    </Link>
                    
                    {canApprove && accessRequest.status === 'pending' && (
                        <>
                            <SAPButton
                                variant="action"
                                icon={<ThumbsUp size={16} />}
                                onClick={() => setShowApprovalModal(true)}
                            >
                                Approve
                            </SAPButton>
                            
                            <SAPButton
                                variant="primary"
                                icon={<ThumbsDown size={16} />}
                                onClick={() => setShowRejectionModal(true)}
                            >
                                Reject
                            </SAPButton>
                        </>
                    )}
                </>
            }
        >
            <Head title={`Request #${accessRequest.id} - Admin`} />

            {/* Status Overview */}
            <SAPCard>
                <div style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    marginBottom: 'var(--sap-space-lg)'
                }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)' }}>
                        <AccessRequestStatusIndicator 
                            status={accessRequest.status}
                            size="lg"
                            showIcon={true}
                            showText={false}
                        />
                        <div>
                            <h2 style={{ margin: 0, fontSize: 'var(--sap-font-size-lg)' }}>
                                {getSimplifiedStatusText(accessRequest.status)}
                            </h2>
                            <p style={{ margin: 0, color: 'var(--auth-gray-600)', fontSize: 'var(--sap-font-caption)' }}>
                                Submitted on {accessRequest.created_at}
                            </p>
                        </div>
                    </div>
                    
                    <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                        <SAPBadge 
                            variant={accessRequest.priority === 'urgent' ? 'error' : 
                                    accessRequest.priority === 'high' ? 'warning' : 'neutral'}
                        >
                            {accessRequest.formatted_priority} Priority
                        </SAPBadge>
                        
                        {accessRequest.is_temporary && (
                            <SAPBadge variant="warning">
                                Temporary Access
                            </SAPBadge>
                        )}
                        

                    </div>
                </div>

                {/* Simplified Status Info */}
                <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <div style={{
                        padding: 'var(--sap-space-sm)',
                        backgroundColor: 'var(--sap-color-neutral-50)',
                        borderRadius: 'var(--sap-border-radius)',
                        border: '1px solid var(--sap-color-neutral-200)'
                    }}>
                        <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                            Current Status
                        </div>
                        <div style={{ fontSize: 'var(--sap-font-size)', fontWeight: 'var(--auth-font-medium)', marginTop: 'var(--sap-space-xs)' }}>
                            {getSimplifiedStatusText(accessRequest.status)}
                        </div>
                        {accessRequest.status === 'pending' && (
                            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginTop: 'var(--sap-space-xs)' }}>
                                Awaiting admin review and decision
                            </div>
                        )}
                        {accessRequest.processed_at && (
                            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginTop: 'var(--sap-space-xs)' }}>
                                Processed on {accessRequest.processed_at ? new Date(accessRequest.processed_at).toLocaleDateString() : 'N/A'}
                            </div>
                        )}
                    </div>
                </div>
            </SAPCard>

            <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
                {/* Main Content */}
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
                    {/* Requester Information */}
                    <SAPCard title="Requester Information" icon={<User size={16} />}>
                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                            <div>
                                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                    Full Name
                                </label>
                                <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                                    {accessRequest.name}
                                </div>
                            </div>
                            
                            <div>
                                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                    Email Address
                                </label>
                                <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                                    {accessRequest.email}
                                </div>
                            </div>
                            
                            <div>
                                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                    Personal Number
                                </label>
                                <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                                    {accessRequest.personal_number}
                                </div>
                            </div>
                            
                            {accessRequest.phone && (
                                <div>
                                    <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                        Phone Number
                                    </label>
                                    <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                                        {accessRequest.phone}
                                    </div>
                                </div>
                            )}
                            
                            <div>
                                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                    Department
                                </label>
                                <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                                    {accessRequest.department}
                                </div>
                            </div>
                            
                            <div>
                                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                    Position
                                </label>
                                <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                                    {accessRequest.position}
                                </div>
                            </div>
                            
                            <div>
                                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                    Job Group
                                </label>
                                <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                                    {accessRequest.job_group}
                                </div>
                            </div>
                        </div>
                    </SAPCard>

                    {/* Access Request Details */}
                    <SAPCard title="Access Request Details" icon={<Shield size={16} />}>
                        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                            <div>
                                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                    Request Type
                                </label>
                                <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                                    {accessRequest.formatted_request_type}
                                </div>
                            </div>
                            
                            <div>
                                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                    Requested Role
                                </label>
                                <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                                    {accessRequest.requested_role.replace('_', ' ')}
                                </div>
                            </div>
                            

                            {accessRequest.requested_start_date && (
                                <div>
                                    <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                        Start Date
                                    </label>
                                    <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                                        {new Date(accessRequest.requested_start_date).toLocaleDateString()}
                                    </div>
                                </div>
                            )}
                            
                            {accessRequest.requested_end_date && (
                                <div>
                                    <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                        End Date
                                    </label>
                                    <div style={{ fontWeight: 'var(--auth-font-medium)' }}>
                                        {new Date(accessRequest.requested_end_date).toLocaleDateString()}
                                    </div>
                                </div>
                            )}
                        </div>
                        
                        <div style={{ marginTop: 'var(--sap-space-md)' }}>
                            <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                Business Justification
                            </label>
                            <div style={{ 
                                marginTop: 'var(--sap-space-xs)',
                                padding: 'var(--sap-space-sm)',
                                backgroundColor: 'var(--sap-color-neutral-50)',
                                borderRadius: 'var(--sap-border-radius)',
                                lineHeight: '1.5'
                            }}>
                                {accessRequest.reason}
                            </div>
                        </div>
                        
                        {accessRequest.business_justification && (
                            <div style={{ marginTop: 'var(--sap-space-md)' }}>
                                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                    Additional Business Justification
                                </label>
                                <div style={{ 
                                    marginTop: 'var(--sap-space-xs)',
                                    padding: 'var(--sap-space-sm)',
                                    backgroundColor: 'var(--sap-color-neutral-50)',
                                    borderRadius: 'var(--sap-border-radius)',
                                    lineHeight: '1.5'
                                }}>
                                    {accessRequest.business_justification}
                                </div>
                            </div>
                        )}
                        
                        {accessRequest.technical_requirements && (
                            <div style={{ marginTop: 'var(--sap-space-md)' }}>
                                <label style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                                    Technical Requirements
                                </label>
                                <div style={{ 
                                    marginTop: 'var(--sap-space-xs)',
                                    padding: 'var(--sap-space-sm)',
                                    backgroundColor: 'var(--sap-color-neutral-50)',
                                    borderRadius: 'var(--sap-border-radius)',
                                    lineHeight: '1.5'
                                }}>
                                    {accessRequest.technical_requirements}
                                </div>
                            </div>
                        )}
                    </SAPCard>

                    {/* Status Messages */}
                    {accessRequest.status === 'rejected' && accessRequest.rejection_reason && (
                        <SAPAlert
                            variant="error"
                            title="Request Rejected"
                            icon={<XCircle size={16} />}
                        >
                            <div style={{ marginTop: 'var(--sap-space-sm)' }}>
                                <strong>Reason:</strong> {accessRequest.rejection_reason}
                            </div>
                            {accessRequest.rejected_by && accessRequest.rejected_at && (
                                <div style={{ 
                                    marginTop: 'var(--sap-space-xs)', 
                                    fontSize: 'var(--sap-font-caption)', 
                                    color: 'var(--auth-gray-600)' 
                                }}>
                                    Rejected by {accessRequest.rejected_by} on {accessRequest.rejected_at}
                                </div>
                            )}
                        </SAPAlert>
                    )}

                    {accessRequest.status === 'approved' && accessRequest.is_implemented && (
                        <SAPAlert
                            variant="success"
                            title="Access Granted"
                            icon={<CheckCircle size={16} />}
                        >
                            <div style={{ marginTop: 'var(--sap-space-sm)' }}>
                                This access request has been approved and implemented. The user now has the requested access.
                            </div>
                            {accessRequest.implemented_at && (
                                <div style={{ 
                                    marginTop: 'var(--sap-space-xs)', 
                                    fontSize: 'var(--sap-font-caption)', 
                                    color: 'var(--auth-gray-600)' 
                                }}>
                                    Implemented on {accessRequest.implemented_at}
                                </div>
                            )}
                        </SAPAlert>
                    )}
                </div>

                {/* Sidebar */}
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
                    {/* Simplified Request Status */}
                    <SAPCard title="Request Status" icon={<Settings size={16} />}>
                        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                            <div style={{
                                display: 'flex',
                                alignItems: 'center',
                                gap: 'var(--sap-space-sm)',
                                padding: 'var(--sap-space-sm)',
                                backgroundColor: accessRequest.status === 'approved' ? 'var(--sap-color-success-50)' :
                                    accessRequest.status === 'rejected' ? 'var(--sap-color-error-50)' : 'var(--sap-color-warning-50)',
                                border: `1px solid ${accessRequest.status === 'approved' ? 'var(--sap-color-success-200)' :
                                    accessRequest.status === 'rejected' ? 'var(--sap-color-error-200)' : 'var(--sap-color-warning-200)'}`,
                                borderRadius: 'var(--sap-border-radius)'
                            }}>
                                <AccessRequestStatusIndicator 
                                    status={accessRequest.status}
                                    size="md"
                                    showIcon={true}
                                    showText={false}
                                />
                                <div style={{ flex: 1 }}>
                                    <div style={{
                                        fontSize: 'var(--sap-font-size)',
                                        fontWeight: 'var(--auth-font-semibold)',
                                        color: accessRequest.status === 'approved' ? 'var(--sap-color-success-700)' :
                                            accessRequest.status === 'rejected' ? 'var(--sap-color-error-700)' : 'var(--sap-color-warning-700)',
                                        marginBottom: 'var(--sap-space-xs)'
                                    }}>
                                        {getSimplifiedStatusText(accessRequest.status)}
                                    </div>
                                    
                                    <div style={{
                                        fontSize: 'var(--sap-font-caption)',
                                        color: 'var(--auth-gray-600)'
                                    }}>
                                        Submitted: {new Date(accessRequest.created_at).toLocaleDateString()}
                                    </div>
                                    
                                    {accessRequest.processed_at && (
                                        <div style={{
                                            fontSize: 'var(--sap-font-caption)',
                                            color: 'var(--auth-gray-600)'
                                        }}>
                                            Processed: {accessRequest.processed_at ? new Date(accessRequest.processed_at).toLocaleDateString() : 'N/A'}
                                        </div>
                                    )}
                                </div>
                            </div>

                            {/* Admin Notes */}
                            {accessRequest.admin_notes && (
                                <div style={{
                                    padding: 'var(--sap-space-sm)',
                                    backgroundColor: 'var(--sap-color-neutral-50)',
                                    borderRadius: 'var(--sap-border-radius)',
                                    border: '1px solid var(--sap-color-neutral-200)'
                                }}>
                                    <div style={{
                                        fontSize: 'var(--sap-font-caption)',
                                        fontWeight: 'var(--auth-font-semibold)',
                                        color: 'var(--auth-gray-700)',
                                        marginBottom: 'var(--sap-space-xs)'
                                    }}>
                                        Admin Notes
                                    </div>
                                    <div style={{
                                        fontSize: 'var(--sap-font-caption)',
                                        color: 'var(--auth-gray-700)',
                                        lineHeight: '1.4'
                                    }}>
                                        {accessRequest.admin_notes ?? 'No admin notes provided.'}
                                    </div>
                                </div>
                            )}

                            {/* Quick Actions for Pending Requests */}
                            {canApprove && accessRequest.status === 'pending' && (
                                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                                    <SAPButton
                                        variant="action"
                                        icon={<ThumbsUp size={16} />}
                                        onClick={() => setShowApprovalModal(true)}
                                        style={{ width: '100%' }}
                                    >
                                        Approve Request
                                    </SAPButton>
                                    
                                    <SAPButton
                                        variant="action"
                                        icon={<ThumbsDown size={16} />}
                                        onClick={() => setShowRejectionModal(true)}
                                        style={{ width: '100%' }}
                                    >
                                        Reject Request
                                    </SAPButton>
                                </div>
                            )}
                        </div>
                    </SAPCard>


                </div>
            </div>

            {/* Approval Modal */}
            {showApprovalModal && (
                <AccessRequestApprovalModal
                    isOpen={showApprovalModal}
                    onClose={closeModals}
                    request={accessRequest}
                    onApprove={handleApprove}
                    loading={modalLoading}
                />
            )}

            {/* Rejection Modal */}
            {showRejectionModal && (
                <AccessRequestRejectionModal
                    isOpen={showRejectionModal}
                    onClose={closeModals}
                    request={accessRequest}
                    onReject={handleReject}
                    loading={modalLoading}
                />
            )}
        </DashboardLayout>
    );
}