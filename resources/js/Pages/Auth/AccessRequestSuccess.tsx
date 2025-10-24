import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { CheckCircle, Mail, Phone, ArrowLeft, ExternalLink } from 'lucide-react';

interface AccessRequestSuccessProps {
    request: {
        id: number;
        name: string;
        email: string;
        request_type: string;
        priority: string;
        status: string;
        submitted_at: string;
    };
    contactInfo: {
        email: string;
        phone: string;
    };
}

export default function AccessRequestSuccess({ request, contactInfo }: AccessRequestSuccessProps) {
    return (
        <>
            <Head title="Request Submitted Successfully - SDATIMS" />

            <div style={{
                minHeight: '100vh',
                backgroundColor: '#F9FAFB',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                padding: '16px'
            }}>
                <div style={{
                    maxWidth: '600px',
                    width: '100%',
                    backgroundColor: '#FFFFFF',
                    borderRadius: '12px',
                    boxShadow: '0 10px 25px rgba(0, 0, 0, 0.1)',
                    overflow: 'hidden'
                }}>
                    {/* Header */}
                    <div style={{
                        backgroundColor: '#0B5D4C',
                        padding: '32px',
                        textAlign: 'center',
                        color: '#FFFFFF'
                    }}>
                        <div style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            width: '80px',
                            height: '80px',
                            backgroundColor: 'rgba(255, 255, 255, 0.2)',
                            borderRadius: '50%',
                            marginBottom: '16px'
                        }}>
                            <CheckCircle size={40} />
                        </div>
                        <h1 style={{
                            fontSize: '28px',
                            fontWeight: '700',
                            marginBottom: '8px'
                        }}>
                            Request Submitted Successfully!
                        </h1>
                        <p style={{
                            fontSize: '16px',
                            opacity: 0.9
                        }}>
                            Your access request has been received and is being processed
                        </p>
                    </div>

                    {/* Content */}
                    <div style={{ padding: '32px' }}>
                        {/* Request Details */}
                        <div style={{
                            backgroundColor: '#F8FAFC',
                            border: '1px solid #E2E8F0',
                            borderRadius: '8px',
                            padding: '24px',
                            marginBottom: '24px'
                        }}>
                            <h3 style={{
                                fontSize: '18px',
                                fontWeight: '600',
                                color: '#1F2937',
                                marginBottom: '16px'
                            }}>
                                Request Details
                            </h3>
                            
                            <div style={{ display: 'grid', gap: '12px' }}>
                                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                                    <span style={{ color: '#6B7280', fontWeight: '500' }}>Request ID:</span>
                                    <span style={{ color: '#1F2937', fontWeight: '600' }}>#{request.id}</span>
                                </div>
                                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                                    <span style={{ color: '#6B7280', fontWeight: '500' }}>Requester:</span>
                                    <span style={{ color: '#1F2937' }}>{request.name}</span>
                                </div>
                                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                                    <span style={{ color: '#6B7280', fontWeight: '500' }}>Email:</span>
                                    <span style={{ color: '#1F2937' }}>{request.email}</span>
                                </div>
                                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                                    <span style={{ color: '#6B7280', fontWeight: '500' }}>Request Type:</span>
                                    <span style={{ color: '#1F2937' }}>{request.request_type}</span>
                                </div>
                                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                                    <span style={{ color: '#6B7280', fontWeight: '500' }}>Priority:</span>
                                    <span style={{
                                        color: '#1F2937',
                                        backgroundColor: request.priority === 'Urgent' ? '#FEE2E2' : 
                                                        request.priority === 'High' ? '#FEF3C7' : '#DBEAFE',
                                        padding: '2px 8px',
                                        borderRadius: '4px',
                                        fontSize: '12px',
                                        fontWeight: '500'
                                    }}>
                                        {request.priority}
                                    </span>
                                </div>
                                <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                                    <span style={{ color: '#6B7280', fontWeight: '500' }}>Submitted:</span>
                                    <span style={{ color: '#1F2937' }}>{request.submitted_at}</span>
                                </div>
                            </div>
                        </div>

                        {/* Next Steps */}
                        <div style={{
                            backgroundColor: '#EFF6FF',
                            border: '1px solid #BFDBFE',
                            borderRadius: '8px',
                            padding: '20px',
                            marginBottom: '24px'
                        }}>
                            <h3 style={{
                                fontSize: '16px',
                                fontWeight: '600',
                                color: '#1E40AF',
                                marginBottom: '12px'
                            }}>
                                What Happens Next?
                            </h3>
                            <ul style={{
                                color: '#1E40AF',
                                fontSize: '14px',
                                lineHeight: '1.6',
                                paddingLeft: '20px'
                            }}>
                                <li>You will receive a confirmation email within the next few minutes</li>
                                <li>Your request will be reviewed by the appropriate approvers</li>
                                <li>You will be notified via email of any status changes</li>
                                <li>Processing typically takes 3-5 business days</li>
                            </ul>
                        </div>

                        {/* Contact Information */}
                        <div style={{
                            backgroundColor: '#F0FDF4',
                            border: '1px solid #BBF7D0',
                            borderRadius: '8px',
                            padding: '20px',
                            marginBottom: '24px'
                        }}>
                            <h3 style={{
                                fontSize: '16px',
                                fontWeight: '600',
                                color: '#166534',
                                marginBottom: '12px'
                            }}>
                                Need Help?
                            </h3>
                            <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                    <Mail size={16} style={{ color: '#166534' }} />
                                    <span style={{ color: '#166534', fontSize: '14px' }}>
                                        Email: {contactInfo.email}
                                    </span>
                                </div>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                                    <Phone size={16} style={{ color: '#166534' }} />
                                    <span style={{ color: '#166534', fontSize: '14px' }}>
                                        Phone: {contactInfo.phone}
                                    </span>
                                </div>
                            </div>
                        </div>

                        {/* Action Buttons */}
                        <div style={{
                            display: 'flex',
                            gap: '12px',
                            flexWrap: 'wrap'
                        }}>
                            <Link
                                href={`/access-request/status/${request.id}`}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '8px',
                                    backgroundColor: '#0B5D4C',
                                    color: '#FFFFFF',
                                    padding: '12px 20px',
                                    borderRadius: '8px',
                                    textDecoration: 'none',
                                    fontSize: '14px',
                                    fontWeight: '500',
                                    transition: 'background-color 0.2s'
                                }}
                            >
                                <ExternalLink size={16} />
                                Track Request Status
                            </Link>
                            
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
            </div>
        </>
    );
}