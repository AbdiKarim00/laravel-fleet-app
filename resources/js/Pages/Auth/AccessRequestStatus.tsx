import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { 
    ArrowLeft, 
    User, 
    FileText,
    Shield
} from 'lucide-react';
import AccessRequestStatusIndicator, { getSimplifiedStatusText } from '@/components/AccessRequestStatusIndicator';

interface AccessRequestStatusProps {
    request: {
        id: number;
        name: string;
        email: string;
        request_type: string;
        priority: string;
        status: string;
        status_color: string;
        submitted_at: string;
        approved_at?: string;
        approved_by?: string;
        rejected_at?: string;
        rejected_by?: string;
        rejection_reason?: string;
        approval_notes?: string;
        is_implemented: boolean;
        implemented_at?: string;
    };
    workflow: {
        current_status: string;
        is_pending: boolean;
        is_approved: boolean;
        is_rejected: boolean;
    };
}

export default function AccessRequestStatus({ request, workflow }: AccessRequestStatusProps) {

    return (
        <>
            <Head title={`Request #${request.id} Status - SDATIMS`} />

            <div style={{
                minHeight: '100vh',
                backgroundColor: '#F9FAFB',
                padding: '16px'
            }}>
                <div style={{
                    maxWidth: '800px',
                    margin: '0 auto'
                }}>
                    {/* Header */}
                    <div style={{
                        backgroundColor: '#FFFFFF',
                        borderRadius: '12px',
                        boxShadow: '0 4px 6px rgba(0, 0, 0, 0.05)',
                        padding: '24px',
                        marginBottom: '24px'
                    }}>
                        <div style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            marginBottom: '16px'
                        }}>
                            <div>
                                <h1 style={{
                                    fontSize: '24px',
                                    fontWeight: '700',
                                    color: '#1F2937',
                                    marginBottom: '4px'
                                }}>
                                    Access Request #{request.id}
                                </h1>
                                <p style={{
                                    color: '#6B7280',
                                    fontSize: '14px'
                                }}>
                                    Submitted on {request.submitted_at}
                                </p>
                            </div>
                            
                            <AccessRequestStatusIndicator 
                                status={request.status}
                                size="md"
                            />
                        </div>

                        {/* Simplified Status Information */}
                        <div style={{ marginBottom: '16px' }}>
                            <div style={{
                                padding: '12px',
                                backgroundColor: '#F9FAFB',
                                borderRadius: '8px',
                                border: '1px solid #E5E7EB'
                            }}>
                                <div style={{
                                    fontSize: '14px',
                                    fontWeight: '600',
                                    color: '#374151',
                                    marginBottom: '4px'
                                }}>
                                    Current Status: {getSimplifiedStatusText(request.status)}
                                </div>
                                <div style={{
                                    fontSize: '12px',
                                    color: '#6B7280'
                                }}>
                                    {request.status === 'pending' && 'Your request is awaiting admin review and approval.'}
                                    {request.status === 'approved' && 'Your request has been approved by an administrator.'}
                                    {request.status === 'rejected' && 'Your request has been rejected. See details below.'}
                                </div>
                            </div>
                        </div>

                        {/* Request Details */}
                        <div style={{
                            display: 'grid',
                            gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
                            gap: '16px'
                        }}>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                <User size={16} style={{ color: '#6B7280' }} />
                                <div>
                                    <div style={{ fontSize: '12px', color: '#6B7280' }}>Requester</div>
                                    <div style={{ fontSize: '14px', fontWeight: '500', color: '#1F2937' }}>
                                        {request.name}
                                    </div>
                                </div>
                            </div>
                            
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                <FileText size={16} style={{ color: '#6B7280' }} />
                                <div>
                                    <div style={{ fontSize: '12px', color: '#6B7280' }}>Type</div>
                                    <div style={{ fontSize: '14px', fontWeight: '500', color: '#1F2937' }}>
                                        {request.request_type}
                                    </div>
                                </div>
                            </div>
                            
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                <Shield size={16} style={{ color: '#6B7280' }} />
                                <div>
                                    <div style={{ fontSize: '12px', color: '#6B7280' }}>Priority</div>
                                    <div style={{ fontSize: '14px', fontWeight: '500', color: '#1F2937' }}>
                                        {request.priority}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Simplified Status Details */}
                    <div style={{
                        backgroundColor: '#FFFFFF',
                        borderRadius: '12px',
                        boxShadow: '0 4px 6px rgba(0, 0, 0, 0.05)',
                        padding: '24px',
                        marginBottom: '24px'
                    }}>
                        <h2 style={{
                            fontSize: '18px',
                            fontWeight: '600',
                            color: '#1F2937',
                            marginBottom: '20px'
                        }}>
                            Request Status
                        </h2>

                        <div style={{
                            display: 'flex',
                            alignItems: 'center',
                            gap: '12px',
                            padding: '16px',
                            backgroundColor: request.status === 'approved' ? '#F0FDF4' : 
                                           request.status === 'rejected' ? '#FEF2F2' : '#FFFBEB',
                            border: `1px solid ${request.status === 'approved' ? '#BBF7D0' : 
                                                request.status === 'rejected' ? '#FECACA' : '#FDE68A'}`,
                            borderRadius: '8px'
                        }}>
                            <AccessRequestStatusIndicator 
                                status={request.status}
                                size="md"
                                showIcon={true}
                                showText={false}
                            />
                            
                            <div style={{ flex: 1 }}>
                                <h3 style={{
                                    fontSize: '16px',
                                    fontWeight: '600',
                                    color: request.status === 'approved' ? '#065F46' : 
                                          request.status === 'rejected' ? '#991B1B' : '#92400E',
                                    marginBottom: '4px'
                                }}>
                                    {getSimplifiedStatusText(request.status)}
                                </h3>
                                
                                <p style={{
                                    fontSize: '14px',
                                    color: '#6B7280',
                                    margin: 0
                                }}>
                                    {request.status === 'pending' && 'Your request is currently being reviewed by system administrators.'}
                                    {request.status === 'approved' && request.approved_at && `Approved on ${request.approved_at}`}
                                    {request.status === 'rejected' && request.rejected_at && `Rejected on ${request.rejected_at}`}
                                </p>
                                
                                {request.approval_notes && request.status === 'approved' && (
                                    <p style={{
                                        fontSize: '12px',
                                        color: '#374151',
                                        fontStyle: 'italic',
                                        marginTop: '8px'
                                    }}>
                                        Admin Notes: "{request.approval_notes}"
                                    </p>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Status Messages */}
                    {request.status.toLowerCase() === 'rejected' && request.rejection_reason && (
                        <div style={{
                            backgroundColor: '#FFFFFF',
                            borderRadius: '12px',
                            boxShadow: '0 4px 6px rgba(0, 0, 0, 0.05)',
                            padding: '24px',
                            marginBottom: '24px',
                            border: '1px solid #FECACA'
                        }}>
                            <h3 style={{
                                fontSize: '16px',
                                fontWeight: '600',
                                color: '#991B1B',
                                marginBottom: '8px'
                            }}>
                                Request Rejected
                            </h3>
                            <p style={{
                                color: '#374151',
                                fontSize: '14px',
                                lineHeight: '1.5'
                            }}>
                                <strong>Reason:</strong> {request.rejection_reason}
                            </p>
                            {request.rejected_by && request.rejected_at && (
                                <p style={{
                                    color: '#6B7280',
                                    fontSize: '12px',
                                    marginTop: '8px'
                                }}>
                                    Rejected by {request.rejected_by} on {request.rejected_at}
                                </p>
                            )}
                        </div>
                    )}

                    {request.status.toLowerCase() === 'approved' && request.is_implemented && (
                        <div style={{
                            backgroundColor: '#FFFFFF',
                            borderRadius: '12px',
                            boxShadow: '0 4px 6px rgba(0, 0, 0, 0.05)',
                            padding: '24px',
                            marginBottom: '24px',
                            border: '1px solid #BBF7D0'
                        }}>
                            <h3 style={{
                                fontSize: '16px',
                                fontWeight: '600',
                                color: '#065F46',
                                marginBottom: '8px'
                            }}>
                                Access Granted
                            </h3>
                            <p style={{
                                color: '#374151',
                                fontSize: '14px',
                                lineHeight: '1.5'
                            }}>
                                Your access request has been approved and implemented. You should now have the requested access.
                            </p>
                            {request.implemented_at && (
                                <p style={{
                                    color: '#6B7280',
                                    fontSize: '12px',
                                    marginTop: '8px'
                                }}>
                                    Implemented on {request.implemented_at}
                                </p>
                            )}
                        </div>
                    )}

                    {/* Back Button */}
                    <div style={{ textAlign: 'center' }}>
                        <Link
                            href="/login"
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '8px',
                                backgroundColor: '#F3F4F6',
                                color: '#374151',
                                padding: '12px 20px',
                                borderRadius: '8px',
                                textDecoration: 'none',
                                fontSize: '14px',
                                fontWeight: '500',
                                border: '1px solid #D1D5DB',
                                transition: 'background-color 0.2s'
                            }}
                        >
                            <ArrowLeft size={16} />
                            Back to Login
                        </Link>
                    </div>
                </div>
            </div>
        </>
    );
}