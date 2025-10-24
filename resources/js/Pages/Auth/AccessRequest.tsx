import React, { useState, useEffect } from 'react';
import { Head, router, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, User, Mail, Phone, Building, Calendar, FileText, CheckCircle, AlertCircle } from 'lucide-react';

interface AccessRequestProps {
    systemInfo: {
        name: string;
        organization: string;
        department: string;
    };
    contactInfo: {
        email: string;
        phone: string;
        hours: string;
    };
    requestTypes: Record<string, string>;
    priorities: Record<string, string>;
    securityClearances: Record<string, string>;
    availableDepartments: Record<string, string>;
    availableRoles: Record<string, string>;
    flash?: Array<{
        type: string;
        message: string;
    }>;
    errors?: Record<string, string>;
}

interface AccessRequestFormData {
    // Personal Information
    name: string;
    email: string;
    personal_number: string;
    phone: string;
    job_group: string;
    position: string;
    department: string;

    // Access Details
    request_type: string;
    priority: string;
    requested_role: string;
    business_justification: string;
    technical_requirements: string;

    // Timeline
    requested_start_date: string;
    requested_end_date: string;
    is_temporary: boolean;

    // Security
    security_clearance_required: string;
    manager_approval_required: boolean;
    security_team_approval_required: boolean;

    // Index signature to allow string indexing
    [key: string]: string | boolean;
}

const STEPS = [
    { id: 1, title: 'Personal Information', description: 'Your details and contact information', icon: User },
    { id: 2, title: 'Access Requirements', description: 'What access you need', icon: FileText },
    { id: 3, title: 'Timeline & Justification', description: 'When and why you need access', icon: Calendar },
    { id: 4, title: 'Review & Submit', description: 'Confirm your request', icon: CheckCircle },
];

export default function AccessRequest({
    systemInfo,
    contactInfo,
    requestTypes,
    priorities,
    securityClearances,
    availableDepartments,
    availableRoles,
    flash,
    errors: serverErrors = {}
}: AccessRequestProps) {
    const [currentStep, setCurrentStep] = useState(1);
    const [isLoading, setIsLoading] = useState(false);
    const [formData, setFormData] = useState<AccessRequestFormData>({
        name: '',
        email: '',
        personal_number: '',
        phone: '',
        job_group: '',
        position: '',
        department: '',
        request_type: '',
        priority: 'medium',
        requested_role: '',
        business_justification: '',
        technical_requirements: '',
        requested_start_date: '',
        requested_end_date: '',
        is_temporary: false,
        security_clearance_required: 'none',
        manager_approval_required: true,
        security_team_approval_required: false,
    });
    const [errors, setErrors] = useState<Record<string, string>>(serverErrors || {});

    // Load saved data on component mount
    useEffect(() => {
        loadStepData(currentStep);
    }, []);

    // Update errors when server errors change
    useEffect(() => {
        if (serverErrors && Object.keys(serverErrors).length > 0) {
            setErrors(serverErrors);
            // Scroll to top to show validation errors
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }, [serverErrors]);

    // Handle flash messages
    useEffect(() => {
        if (flash && flash.length > 0) {
            const successMessage = flash.find(msg => msg.type === 'success');
            const errorMessage = flash.find(msg => msg.type === 'error');

            if (successMessage) {
                // Scroll to top to show success message
                window.scrollTo({ top: 0, behavior: 'smooth' });

                // Clear form data and reset to step 1 on success
                setFormData({
                    name: '',
                    email: '',
                    personal_number: '',
                    phone: '',
                    job_group: '',
                    position: '',
                    department: '',
                    request_type: '',
                    priority: 'medium',
                    requested_role: '',
                    business_justification: '',
                    technical_requirements: '',
                    requested_start_date: '',
                    requested_end_date: '',
                    is_temporary: false,
                    security_clearance_required: 'none',
                    manager_approval_required: true,
                    security_team_approval_required: false,
                });
                setCurrentStep(1);
                setErrors({});

                // Clear saved step data
                STEPS.forEach(step => {
                    sessionStorage.removeItem(`access_request_step_${step.id}`);
                });
            }

            if (errorMessage) {
                // Scroll to top to show error message
                window.scrollTo({ top: 0, behavior: 'smooth' });

                // Clear any existing general errors when there's a flash error
                setErrors(prev => ({ ...prev, general: '' }));
            }
        }
    }, [flash]);

    const loadStepData = async (step: number) => {
        try {
            const response = await fetch(`/access-request/get-step?step=${step}`);
            const result = await response.json();

            if (result.data && Object.keys(result.data).length > 0) {
                setFormData(prev => ({ ...prev, ...result.data }));
            }
        } catch (error) {
            console.error('Failed to load step data:', error);
        }
    };

    const saveStepData = async (step: number, data: Partial<AccessRequestFormData>) => {
        try {
            await fetch('/access-request/save-step', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: JSON.stringify({ step, data }),
            });
        } catch (error) {
            console.error('Failed to save step data:', error);
        }
    };



    const validateStep = async (step: number, data: Partial<AccessRequestFormData>) => {
        try {
            const response = await fetch('/access-request/validate-step', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: JSON.stringify({
                    step: step,
                    data: data,
                }),
            });

            const result = await response.json();
            
            if (!response.ok) {
                return {
                    success: false,
                    message: result.message || 'Validation failed',
                    errors: result.errors || {},
                };
            }

            return {
                success: true,
                message: result.message || 'Validation successful',
            };
        } catch (error) {
            console.error('Step validation failed:', error);
            return {
                success: false,
                message: 'Unable to validate step data. Please try again.',
                errors: { general: 'Unable to validate step data. Please try again.' },
            };
        }
    };

    const handleNext = async () => {
        setIsLoading(true);
        setErrors({}); // Clear previous errors

        try {
            // Save current step data
            await saveStepData(currentStep, formData);

            // Validate current step
            const validationResult = await validateStep(currentStep, formData);
            
            if (!validationResult.success) {
                // Show validation errors
                setErrors(validationResult.errors || { general: validationResult.message });
                
                // Scroll to top to show errors
                window.scrollTo({ top: 0, behavior: 'smooth' });
                
                setIsLoading(false);
                return;
            }

            // Validation passed, move to next step
            if (currentStep < STEPS.length) {
                setCurrentStep(currentStep + 1);
                // Load data for next step
                await loadStepData(currentStep + 1);
            }
        } catch (error) {
            console.error('Error in handleNext:', error);
            setErrors({ general: 'An error occurred. Please try again.' });
        } finally {
            setIsLoading(false);
        }
    };

    const handleBack = async () => {
        if (currentStep > 1) {
            await saveStepData(currentStep, formData);
            setCurrentStep(currentStep - 1);
            await loadStepData(currentStep - 1);
        }
    };

    const handleSubmit = async () => {
        setIsLoading(true);
        setErrors({}); // Clear any existing errors

        try {
            router.post('/access-request', formData, {
                onSuccess: (page) => {
                    // Success is handled by the useEffect that watches for flash messages
                    console.log('Access request submitted successfully');
                },
                onError: (validationErrors) => {
                    console.error('Validation errors:', validationErrors);
                    setErrors(validationErrors);

                    // Scroll to top to show errors
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },
                onFinish: () => {
                    setIsLoading(false);
                }
            });
        } catch (error) {
            console.error('Submission failed:', error);
            setErrors({ general: 'An unexpected error occurred. Please try again.' });
            setIsLoading(false);
        }
    };

    const updateFormData = (updates: Partial<AccessRequestFormData>) => {
        setFormData(prev => ({ ...prev, ...updates }));
    };

    const renderStepContent = () => {
        switch (currentStep) {
            case 1:
                return renderPersonalInfoStep();
            case 2:
                return renderAccessDetailsStep();
            case 3:
                return renderTimelineStep();
            case 4:
                return renderReviewStep();
            default:
                return null;
        }
    };

    const renderPersonalInfoStep = () => (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
            <div style={{ textAlign: 'center', marginBottom: '32px' }}>
                <div style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    width: '64px',
                    height: '64px',
                    backgroundColor: 'rgba(11, 93, 76, 0.1)',
                    borderRadius: '50%',
                    marginBottom: '16px'
                }}>
                    <User style={{ width: '32px', height: '32px', color: '#0B5D4C' }} />
                </div>
                <h3 style={{ fontSize: '20px', fontWeight: '600', color: '#1F2937', marginBottom: '8px' }}>
                    Personal Information
                </h3>
                <p style={{ color: '#6B7280', fontSize: '14px' }}>
                    Please provide your personal and employment details for verification
                </p>
            </div>

            <div style={{ display: 'grid', gap: '20px' }}>
                <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                    <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                        Full Name <span style={{ color: '#EF4444' }}>*</span>
                    </label>
                    <div style={{ position: 'relative' }}>
                        <User style={{
                            position: 'absolute',
                            left: '12px',
                            top: '50%',
                            transform: 'translateY(-50%)',
                            width: '16px',
                            height: '16px',
                            color: '#9CA3AF'
                        }} />
                        <input
                            type="text"
                            value={formData.name || ''}
                            onChange={(e) => updateFormData({ name: e.target.value })}
                            placeholder="Enter your full name"
                            style={{
                                width: '100%',
                                padding: '12px 12px 12px 40px',
                                border: errors.name ? '2px solid #EF4444' : '1px solid #D1D5DB',
                                borderRadius: '8px',
                                fontSize: '14px',
                                backgroundColor: '#FFFFFF',
                                color: '#111827'
                            }}
                        />
                    </div>
                    {errors.name && (
                        <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.name}</span>
                    )}
                </div>

                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                        <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                            Email Address <span style={{ color: '#EF4444' }}>*</span>
                        </label>
                        <div style={{ position: 'relative' }}>
                            <Mail style={{
                                position: 'absolute',
                                left: '12px',
                                top: '50%',
                                transform: 'translateY(-50%)',
                                width: '16px',
                                height: '16px',
                                color: '#9CA3AF'
                            }} />
                            <input
                                type="email"
                                value={formData.email || ''}
                                onChange={(e) => updateFormData({ email: e.target.value })}
                                placeholder="your.email@organization.gov"
                                style={{
                                    width: '100%',
                                    padding: '12px 12px 12px 40px',
                                    border: errors.email ? '2px solid #EF4444' : '1px solid #D1D5DB',
                                    borderRadius: '8px',
                                    fontSize: '14px',
                                    backgroundColor: '#FFFFFF',
                                    color: '#111827'
                                }}
                            />
                        </div>
                        {errors.email && (
                            <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.email}</span>
                        )}
                    </div>

                    <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                        <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                            Personal Number <span style={{ color: '#EF4444' }}>*</span>
                        </label>
                        <div style={{ position: 'relative' }}>
                            <User style={{
                                position: 'absolute',
                                left: '12px',
                                top: '50%',
                                transform: 'translateY(-50%)',
                                width: '16px',
                                height: '16px',
                                color: '#9CA3AF'
                            }} />
                            <input
                                type="text"
                                value={formData.personal_number || ''}
                                onChange={(e) => updateFormData({ personal_number: e.target.value })}
                                placeholder="Enter your personal number"
                                style={{
                                    width: '100%',
                                    padding: '12px 12px 12px 40px',
                                    border: errors.personal_number ? '2px solid #EF4444' : '1px solid #D1D5DB',
                                    borderRadius: '8px',
                                    fontSize: '14px',
                                    backgroundColor: '#FFFFFF',
                                    color: '#111827'
                                }}
                            />
                        </div>
                        {errors.personal_number && (
                            <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.personal_number}</span>
                        )}
                    </div>
                </div>

                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                        <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                            Phone Number <span style={{ color: '#EF4444' }}>*</span>
                        </label>
                        <div style={{ position: 'relative' }}>
                            <Phone style={{
                                position: 'absolute',
                                left: '12px',
                                top: '50%',
                                transform: 'translateY(-50%)',
                                width: '16px',
                                height: '16px',
                                color: '#9CA3AF'
                            }} />
                            <input
                                type="tel"
                                value={formData.phone || ''}
                                onChange={(e) => updateFormData({ phone: e.target.value })}
                                placeholder="Enter your phone number"
                                style={{
                                    width: '100%',
                                    padding: '12px 12px 12px 40px',
                                    border: errors.phone ? '2px solid #EF4444' : '1px solid #D1D5DB',
                                    borderRadius: '8px',
                                    fontSize: '14px',
                                    backgroundColor: '#FFFFFF',
                                    color: '#111827'
                                }}
                            />
                        </div>
                        {errors.phone && (
                            <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.phone}</span>
                        )}
                    </div>

                    <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                        <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                            Job Group <span style={{ color: '#EF4444' }}>*</span>
                        </label>
                        <div style={{ position: 'relative' }}>
                            <Building style={{
                                position: 'absolute',
                                left: '12px',
                                top: '50%',
                                transform: 'translateY(-50%)',
                                width: '16px',
                                height: '16px',
                                color: '#9CA3AF'
                            }} />
                            <input
                                type="text"
                                value={formData.job_group || ''}
                                onChange={(e) => updateFormData({ job_group: e.target.value })}
                                placeholder="Enter your job group or grade"
                                style={{
                                    width: '100%',
                                    padding: '12px 12px 12px 40px',
                                    border: errors.job_group ? '2px solid #EF4444' : '1px solid #D1D5DB',
                                    borderRadius: '8px',
                                    fontSize: '14px',
                                    backgroundColor: '#FFFFFF',
                                    color: '#111827'
                                }}
                            />
                        </div>
                        {errors.job_group && (
                            <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.job_group}</span>
                        )}
                    </div>
                </div>

                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                        <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                            Position/Title <span style={{ color: '#EF4444' }}>*</span>
                        </label>
                        <div style={{ position: 'relative' }}>
                            <Building style={{
                                position: 'absolute',
                                left: '12px',
                                top: '50%',
                                transform: 'translateY(-50%)',
                                width: '16px',
                                height: '16px',
                                color: '#9CA3AF'
                            }} />
                            <input
                                type="text"
                                value={formData.position || ''}
                                onChange={(e) => updateFormData({ position: e.target.value })}
                                placeholder="Your job title"
                                style={{
                                    width: '100%',
                                    padding: '12px 12px 12px 40px',
                                    border: errors.position ? '2px solid #EF4444' : '1px solid #D1D5DB',
                                    borderRadius: '8px',
                                    fontSize: '14px',
                                    backgroundColor: '#FFFFFF',
                                    color: '#111827'
                                }}
                            />
                        </div>
                        {errors.position && (
                            <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.position}</span>
                        )}
                    </div>

                    <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                        <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                            Department <span style={{ color: '#EF4444' }}>*</span>
                        </label>
                        <div style={{ position: 'relative' }}>
                            <Building style={{
                                position: 'absolute',
                                left: '12px',
                                top: '50%',
                                transform: 'translateY(-50%)',
                                width: '16px',
                                height: '16px',
                                color: '#9CA3AF'
                            }} />
                            <input
                                type="text"
                                value={formData.department || ''}
                                onChange={(e) => updateFormData({ department: e.target.value })}
                                placeholder="Your department or division"
                                style={{
                                    width: '100%',
                                    padding: '12px 12px 12px 40px',
                                    border: errors.department ? '2px solid #EF4444' : '1px solid #D1D5DB',
                                    borderRadius: '8px',
                                    fontSize: '14px',
                                    backgroundColor: '#FFFFFF',
                                    color: '#111827'
                                }}
                            />
                        </div>
                        {errors.department && (
                            <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.department}</span>
                        )}
                    </div>
                </div>
            </div>

            <div style={{
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                border: '1px solid rgba(59, 130, 246, 0.2)',
                borderRadius: '8px',
                padding: '16px',
                display: 'flex',
                gap: '12px'
            }}>
                <AlertCircle style={{ width: '20px', height: '20px', color: '#3B82F6', flexShrink: 0, marginTop: '2px' }} />
                <div>
                    <h4 style={{ fontSize: '14px', fontWeight: '600', color: '#1E40AF', marginBottom: '4px' }}>
                        Information Verification
                    </h4>
                    <p style={{ fontSize: '13px', color: '#1E40AF', lineHeight: '1.4' }}>
                        Your personal information will be verified against government records.
                        Please ensure all details are accurate and match your official documents.
                    </p>
                </div>
            </div>
        </div>
    );

    const renderAccessDetailsStep = () => (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
            <div style={{ textAlign: 'center', marginBottom: '32px' }}>
                <div style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    width: '64px',
                    height: '64px',
                    backgroundColor: 'rgba(11, 93, 76, 0.1)',
                    borderRadius: '50%',
                    marginBottom: '16px'
                }}>
                    <FileText style={{ width: '32px', height: '32px', color: '#0B5D4C' }} />
                </div>
                <h3 style={{ fontSize: '20px', fontWeight: '600', color: '#1F2937', marginBottom: '8px' }}>
                    Access Requirements
                </h3>
                <p style={{ color: '#6B7280', fontSize: '14px' }}>
                    Specify what type of access you need and the role you're requesting
                </p>
            </div>

            <div style={{ display: 'grid', gap: '20px' }}>
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                        <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                            Request Type <span style={{ color: '#EF4444' }}>*</span>
                        </label>
                        <select
                            value={formData.request_type || ''}
                            onChange={(e) => updateFormData({ request_type: e.target.value })}
                            style={{
                                width: '100%',
                                padding: '12px',
                                border: errors.request_type ? '2px solid #EF4444' : '1px solid #D1D5DB',
                                borderRadius: '8px',
                                fontSize: '14px',
                                backgroundColor: '#FFFFFF',
                                color: '#111827'
                            }}
                        >
                            <option value="">Select request type</option>
                            {Object.entries(requestTypes).map(([key, value]) => (
                                <option key={key} value={key}>{value}</option>
                            ))}
                        </select>
                        {errors.request_type && (
                            <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.request_type}</span>
                        )}
                    </div>

                    <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                        <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                            Priority <span style={{ color: '#EF4444' }}>*</span>
                        </label>
                        <select
                            value={formData.priority || 'medium'}
                            onChange={(e) => updateFormData({ priority: e.target.value })}
                            style={{
                                width: '100%',
                                padding: '12px',
                                border: errors.priority ? '2px solid #EF4444' : '1px solid #D1D5DB',
                                borderRadius: '8px',
                                fontSize: '14px',
                                backgroundColor: '#FFFFFF',
                                color: '#111827'
                            }}
                        >
                            {Object.entries(priorities).map(([key, value]) => (
                                <option key={key} value={key}>{value}</option>
                            ))}
                        </select>
                        {errors.priority && (
                            <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.priority}</span>
                        )}
                    </div>
                </div>

                <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                    <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                        Requested Role/Access <span style={{ color: '#EF4444' }}>*</span>
                    </label>
                    <select
                        value={formData.requested_role || ''}
                        onChange={(e) => updateFormData({ requested_role: e.target.value })}
                        style={{
                            width: '100%',
                            padding: '12px',
                            border: errors.requested_role ? '2px solid #EF4444' : '1px solid #D1D5DB',
                            borderRadius: '8px',
                            fontSize: '14px',
                            backgroundColor: '#FFFFFF',
                            color: '#111827'
                        }}
                    >
                        <option value="">Select the role you are requesting</option>
                        {availableRoles && Object.entries(availableRoles).map(([key, value]) => (
                            <option key={key} value={key}>{value}</option>
                        ))}
                    </select>
                    {errors.requested_role && (
                        <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.requested_role}</span>
                    )}
                </div>

                <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                    <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                        Business Justification <span style={{ color: '#EF4444' }}>*</span>
                    </label>
                    <textarea
                        value={formData.business_justification || ''}
                        onChange={(e) => updateFormData({ business_justification: e.target.value })}
                        placeholder="Explain why you need this access and how it relates to your job responsibilities..."
                        rows={4}
                        style={{
                            width: '100%',
                            padding: '12px',
                            border: errors.business_justification ? '2px solid #EF4444' : '1px solid #D1D5DB',
                            borderRadius: '8px',
                            fontSize: '14px',
                            backgroundColor: '#FFFFFF',
                            color: '#111827',
                            resize: 'vertical'
                        }}
                    />
                    {errors.business_justification && (
                        <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.business_justification}</span>
                    )}
                </div>

                <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                    <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                        Technical Requirements (Optional)
                    </label>
                    <textarea
                        value={formData.technical_requirements || ''}
                        onChange={(e) => updateFormData({ technical_requirements: e.target.value })}
                        placeholder="Any specific technical requirements or system access needs..."
                        rows={3}
                        style={{
                            width: '100%',
                            padding: '12px',
                            border: '1px solid #D1D5DB',
                            borderRadius: '8px',
                            fontSize: '14px',
                            backgroundColor: '#FFFFFF',
                            color: '#111827',
                            resize: 'vertical'
                        }}
                    />
                </div>
            </div>
        </div>
    );

    const renderTimelineStep = () => (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
            <div style={{ textAlign: 'center', marginBottom: '32px' }}>
                <div style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    width: '64px',
                    height: '64px',
                    backgroundColor: 'rgba(11, 93, 76, 0.1)',
                    borderRadius: '50%',
                    marginBottom: '16px'
                }}>
                    <Calendar style={{ width: '32px', height: '32px', color: '#0B5D4C' }} />
                </div>
                <h3 style={{ fontSize: '20px', fontWeight: '600', color: '#1F2937', marginBottom: '8px' }}>
                    Timeline & Access Duration
                </h3>
                <p style={{ color: '#6B7280', fontSize: '14px' }}>
                    Specify when you need access and for how long
                </p>
            </div>

            <div style={{ display: 'grid', gap: '20px' }}>
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                        <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                            Requested Start Date <span style={{ color: '#EF4444' }}>*</span>
                        </label>
                        <input
                            type="date"
                            value={formData.requested_start_date || ''}
                            onChange={(e) => updateFormData({ requested_start_date: e.target.value })}
                            min={new Date().toISOString().split('T')[0]}
                            style={{
                                width: '100%',
                                padding: '12px',
                                border: errors.requested_start_date ? '2px solid #EF4444' : '1px solid #D1D5DB',
                                borderRadius: '8px',
                                fontSize: '14px',
                                backgroundColor: '#FFFFFF',
                                color: '#111827'
                            }}
                        />
                        {errors.requested_start_date && (
                            <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.requested_start_date}</span>
                        )}
                    </div>

                    <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                        <label style={{ fontSize: '14px', fontWeight: '500', color: '#374151' }}>
                            Requested End Date (Optional)
                        </label>
                        <input
                            type="date"
                            value={formData.requested_end_date || ''}
                            onChange={(e) => updateFormData({ requested_end_date: e.target.value })}
                            min={formData.requested_start_date || new Date().toISOString().split('T')[0]}
                            style={{
                                width: '100%',
                                padding: '12px',
                                border: errors.requested_end_date ? '2px solid #EF4444' : '1px solid #D1D5DB',
                                borderRadius: '8px',
                                fontSize: '14px',
                                backgroundColor: '#FFFFFF',
                                color: '#111827'
                            }}
                        />
                        {errors.requested_end_date && (
                            <span style={{ color: '#EF4444', fontSize: '12px' }}>{errors.requested_end_date}</span>
                        )}
                    </div>
                </div>

                <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                    <input
                        type="checkbox"
                        id="is_temporary"
                        checked={formData.is_temporary}
                        onChange={(e) => updateFormData({ is_temporary: e.target.checked })}
                        style={{
                            width: '16px',
                            height: '16px',
                            accentColor: '#0B5D4C'
                        }}
                    />
                    <label htmlFor="is_temporary" style={{ fontSize: '14px', color: '#374151', cursor: 'pointer' }}>
                        This is a temporary access request
                    </label>
                </div>
            </div>

            <div style={{
                backgroundColor: 'rgba(245, 158, 11, 0.1)',
                border: '1px solid rgba(245, 158, 11, 0.2)',
                borderRadius: '8px',
                padding: '16px',
                display: 'flex',
                gap: '12px'
            }}>
                <AlertCircle style={{ width: '20px', height: '20px', color: '#D97706', flexShrink: 0, marginTop: '2px' }} />
                <div>
                    <h4 style={{ fontSize: '14px', fontWeight: '600', color: '#92400E', marginBottom: '4px' }}>
                        Access Timeline
                    </h4>
                    <p style={{ fontSize: '13px', color: '#92400E', lineHeight: '1.4' }}>
                        Access requests typically take 3-5 business days to process. Urgent requests may be expedited
                        but require additional justification and manager approval.
                    </p>
                </div>
            </div>
        </div>
    );

    const renderReviewStep = () => (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
            <div style={{ textAlign: 'center', marginBottom: '32px' }}>
                <div style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    width: '64px',
                    height: '64px',
                    backgroundColor: 'rgba(11, 93, 76, 0.1)',
                    borderRadius: '50%',
                    marginBottom: '16px'
                }}>
                    <CheckCircle style={{ width: '32px', height: '32px', color: '#0B5D4C' }} />
                </div>
                <h3 style={{ fontSize: '20px', fontWeight: '600', color: '#1F2937', marginBottom: '8px' }}>
                    Review Your Request
                </h3>
                <p style={{ color: '#6B7280', fontSize: '14px' }}>
                    Please review all information before submitting your access request
                </p>
            </div>

            <div style={{ display: 'grid', gap: '24px' }}>
                {/* Personal Information Section */}
                <div style={{
                    backgroundColor: '#F9FAFB',
                    border: '1px solid #E5E7EB',
                    borderRadius: '8px',
                    padding: '20px'
                }}>
                    <h4 style={{ fontSize: '16px', fontWeight: '600', color: '#1F2937', marginBottom: '16px' }}>
                        Personal Information
                    </h4>
                    <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px', fontSize: '14px' }}>
                        <div><strong>Name:</strong> {formData.name}</div>
                        <div><strong>Email:</strong> {formData.email}</div>
                        <div><strong>Personal Number:</strong> {formData.personal_number}</div>
                        <div><strong>Phone:</strong> {formData.phone}</div>
                        <div><strong>Job Group:</strong> {formData.job_group}</div>
                        <div><strong>Position:</strong> {formData.position}</div>
                        <div style={{ gridColumn: '1 / -1' }}><strong>Department:</strong> {formData.department}</div>
                    </div>
                </div>

                {/* Access Details Section */}
                <div style={{
                    backgroundColor: '#F9FAFB',
                    border: '1px solid #E5E7EB',
                    borderRadius: '8px',
                    padding: '20px'
                }}>
                    <h4 style={{ fontSize: '16px', fontWeight: '600', color: '#1F2937', marginBottom: '16px' }}>
                        Access Requirements
                    </h4>
                    <div style={{ display: 'grid', gap: '12px', fontSize: '14px' }}>
                        <div><strong>Request Type:</strong> {requestTypes[formData.request_type] || formData.request_type}</div>
                        <div><strong>Priority:</strong> {priorities[formData.priority] || formData.priority}</div>
                        <div><strong>Requested Role:</strong> {formData.requested_role}</div>
                        <div><strong>Business Justification:</strong> {formData.business_justification}</div>
                        {formData.technical_requirements && (
                            <div><strong>Technical Requirements:</strong> {formData.technical_requirements}</div>
                        )}
                    </div>
                </div>

                {/* Timeline Section */}
                <div style={{
                    backgroundColor: '#F9FAFB',
                    border: '1px solid #E5E7EB',
                    borderRadius: '8px',
                    padding: '20px'
                }}>
                    <h4 style={{ fontSize: '16px', fontWeight: '600', color: '#1F2937', marginBottom: '16px' }}>
                        Timeline
                    </h4>
                    <div style={{ display: 'grid', gap: '12px', fontSize: '14px' }}>
                        <div><strong>Start Date:</strong> {formData.requested_start_date}</div>
                        {formData.requested_end_date && (
                            <div><strong>End Date:</strong> {formData.requested_end_date}</div>
                        )}
                        <div><strong>Temporary Access:</strong> {formData.is_temporary ? 'Yes' : 'No'}</div>
                    </div>
                </div>
            </div>

            <div style={{
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                border: '1px solid rgba(16, 185, 129, 0.2)',
                borderRadius: '8px',
                padding: '16px',
                display: 'flex',
                gap: '12px'
            }}>
                <CheckCircle style={{ width: '20px', height: '20px', color: '#10B981', flexShrink: 0, marginTop: '2px' }} />
                <div>
                    <h4 style={{ fontSize: '14px', fontWeight: '600', color: '#047857', marginBottom: '4px' }}>
                        Ready to Submit
                    </h4>
                    <p style={{ fontSize: '13px', color: '#047857', lineHeight: '1.4' }}>
                        By submitting this request, you confirm that all information provided is accurate and complete.
                        You will receive an email confirmation once your request has been submitted.
                    </p>
                </div>
            </div>
        </div>
    );

    return (
        <>
            <Head title="System Access Request - SDATIMS" />

            <div style={{
                minHeight: '100vh',
                backgroundColor: '#F3F4F6',
                fontFamily: 'Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif'
            }}>
                {/* Header */}
                <div style={{
                    backgroundColor: '#FFFFFF',
                    borderBottom: '2px solid #0B5D4C',
                    padding: '16px 24px',
                    boxShadow: '0 2px 4px rgba(0, 0, 0, 0.1)'
                }}>
                    <div style={{
                        maxWidth: '1200px',
                        margin: '0 auto',
                        display: 'flex',
                        justifyContent: 'space-between',
                        alignItems: 'center',
                        gap: '32px'
                    }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '16px' }}>
                            <img
                                src="/storage/logo-sdatims.png"
                                alt="SDATIMS Logo"
                                style={{ width: '48px', height: 'auto' }}
                            />
                            <div>
                                <h1 style={{
                                    fontSize: '24px',
                                    fontWeight: '700',
                                    color: '#0B5D4C',
                                    margin: '0',
                                    lineHeight: '1.2'
                                }}>
                                    System Access Request
                                </h1>
                                <p style={{
                                    fontSize: '14px',
                                    color: '#6B7280',
                                    margin: '0',
                                    lineHeight: '1.4'
                                }}>
                                    {systemInfo.name} - {systemInfo.organization}
                                </p>
                            </div>
                        </div>

                        {/* Progress Indicator */}
                        <div style={{ flex: '1', maxWidth: '600px' }}>
                            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
                                {STEPS.map((step, index) => {
                                    const isActive = currentStep === step.id;
                                    const isCompleted = currentStep > step.id;
                                    const IconComponent = step.icon;

                                    return (
                                        <div key={step.id} style={{ display: 'flex', alignItems: 'center', flex: '1' }}>
                                            <div style={{
                                                display: 'flex',
                                                flexDirection: 'column',
                                                alignItems: 'center',
                                                gap: '8px'
                                            }}>
                                                <div style={{
                                                    width: '40px',
                                                    height: '40px',
                                                    borderRadius: '50%',
                                                    display: 'flex',
                                                    alignItems: 'center',
                                                    justifyContent: 'center',
                                                    backgroundColor: isCompleted ? '#10B981' : isActive ? '#0B5D4C' : '#E5E7EB',
                                                    color: isCompleted || isActive ? '#FFFFFF' : '#9CA3AF',
                                                    transition: 'all 0.2s ease'
                                                }}>
                                                    {isCompleted ? (
                                                        <CheckCircle style={{ width: '20px', height: '20px' }} />
                                                    ) : (
                                                        <IconComponent style={{ width: '20px', height: '20px' }} />
                                                    )}
                                                </div>
                                                <div style={{ textAlign: 'center', minWidth: '120px' }}>
                                                    <div style={{
                                                        fontSize: '12px',
                                                        fontWeight: '600',
                                                        color: isCompleted || isActive ? '#0B5D4C' : '#9CA3AF'
                                                    }}>
                                                        {step.title}
                                                    </div>
                                                    <div style={{
                                                        fontSize: '10px',
                                                        color: '#6B7280',
                                                        marginTop: '2px'
                                                    }}>
                                                        {step.description}
                                                    </div>
                                                </div>
                                            </div>
                                            {index < STEPS.length - 1 && (
                                                <div style={{
                                                    flex: '1',
                                                    height: '2px',
                                                    backgroundColor: isCompleted ? '#10B981' : '#E5E7EB',
                                                    margin: '0 16px',
                                                    marginTop: '-20px',
                                                    transition: 'all 0.2s ease'
                                                }} />
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        </div>
                    </div>
                </div>

                {/* Flash Messages */}
                {((flash && flash.length > 0) || errors.general) && (
                    <div style={{
                        backgroundColor: '#FFFFFF',
                        borderBottom: '1px solid #E5E7EB',
                        padding: '16px 24px'
                    }}>
                        <div style={{ maxWidth: '1200px', margin: '0 auto' }}>
                            {flash && flash.map((message, index) => {
                                if (message.type === 'success') {
                                    return (
                                        <div key={index} style={{
                                            display: 'flex',
                                            alignItems: 'flex-start',
                                            gap: '12px',
                                            padding: '16px',
                                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                            border: '1px solid rgba(16, 185, 129, 0.2)',
                                            borderRadius: '8px',
                                            marginBottom: '12px'
                                        }}>
                                            <CheckCircle style={{ width: '20px', height: '20px', color: '#10B981', flexShrink: 0, marginTop: '2px' }} />
                                            <div>
                                                <h4 style={{ fontSize: '14px', fontWeight: '600', color: '#047857', marginBottom: '4px' }}>
                                                    Success!
                                                </h4>
                                                <p style={{ color: '#047857', fontSize: '14px', margin: '0', lineHeight: '1.4' }}>
                                                    {message.message}
                                                </p>
                                            </div>
                                        </div>
                                    );
                                } else if (message.type === 'error') {
                                    return (
                                        <div key={index} style={{
                                            display: 'flex',
                                            alignItems: 'flex-start',
                                            gap: '12px',
                                            padding: '16px',
                                            backgroundColor: 'rgba(239, 68, 68, 0.1)',
                                            border: '1px solid rgba(239, 68, 68, 0.2)',
                                            borderRadius: '8px',
                                            marginBottom: '12px'
                                        }}>
                                            <AlertCircle style={{ width: '20px', height: '20px', color: '#EF4444', flexShrink: 0, marginTop: '2px' }} />
                                            <div>
                                                <h4 style={{ fontSize: '14px', fontWeight: '600', color: '#DC2626', marginBottom: '4px' }}>
                                                    Error
                                                </h4>
                                                <p style={{ color: '#DC2626', fontSize: '14px', margin: '0', lineHeight: '1.4' }}>
                                                    {message.message}
                                                </p>
                                            </div>
                                        </div>
                                    );
                                }
                                return null;
                            })}

                            {errors.general && (
                                <div style={{
                                    display: 'flex',
                                    alignItems: 'flex-start',
                                    gap: '12px',
                                    padding: '16px',
                                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                                    border: '1px solid rgba(239, 68, 68, 0.2)',
                                    borderRadius: '8px',
                                    marginBottom: '12px'
                                }}>
                                    <AlertCircle style={{ width: '20px', height: '20px', color: '#EF4444', flexShrink: 0, marginTop: '2px' }} />
                                    <div>
                                        <h4 style={{ fontSize: '14px', fontWeight: '600', color: '#DC2626', marginBottom: '4px' }}>
                                            Validation Error
                                        </h4>
                                        <p style={{ color: '#DC2626', fontSize: '14px', margin: '0', lineHeight: '1.4' }}>
                                            {errors.general}
                                        </p>
                                    </div>
                                </div>
                            )}

                            {/* Display all validation errors */}
                            {Object.keys(errors).filter(key => key !== 'general').length > 0 && (
                                <div style={{
                                    display: 'flex',
                                    alignItems: 'flex-start',
                                    gap: '12px',
                                    padding: '16px',
                                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                                    border: '1px solid rgba(239, 68, 68, 0.2)',
                                    borderRadius: '8px',
                                    marginBottom: '12px'
                                }}>
                                    <AlertCircle style={{ width: '20px', height: '20px', color: '#EF4444', flexShrink: 0, marginTop: '2px' }} />
                                    <div style={{ width: '100%' }}>
                                        <h4 style={{ fontSize: '14px', fontWeight: '600', color: '#DC2626', marginBottom: '8px' }}>
                                            Please fix the following errors in Step {currentStep}:
                                        </h4>
                                        <ul style={{ color: '#DC2626', fontSize: '14px', margin: '0', paddingLeft: '16px', lineHeight: '1.6' }}>
                                            {Object.entries(errors).filter(([key]) => key !== 'general').map(([field, message]) => (
                                                <li key={field} style={{ marginBottom: '4px' }}>
                                                    <strong>{field.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}:</strong> {message}
                                                </li>
                                            ))}
                                        </ul>
                                        <p style={{ color: '#DC2626', fontSize: '12px', margin: '8px 0 0 0', fontStyle: 'italic' }}>
                                            Please correct these errors before proceeding to the next step.
                                        </p>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                )}

                {/* Main Content */}
                <div style={{
                    padding: '24px',
                    display: 'flex',
                    justifyContent: 'center',
                    alignItems: 'flex-start',
                    minHeight: 'calc(100vh - 200px)'
                }}>
                    <div style={{
                        backgroundColor: '#FFFFFF',
                        borderRadius: '12px',
                        boxShadow: '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)',
                        border: '1px solid rgba(11, 93, 76, 0.15)',
                        width: '100%',
                        maxWidth: '800px',
                        overflow: 'hidden'
                    }}>
                        {/* Form Header */}
                        <div style={{
                            backgroundColor: 'rgba(11, 93, 76, 0.03)',
                            borderBottom: '1px solid rgba(11, 93, 76, 0.1)',
                            padding: '24px 32px'
                        }}>
                            <h2 style={{
                                fontSize: '20px',
                                fontWeight: '700',
                                color: '#1F2937',
                                margin: '0 0 4px 0'
                            }}>
                                {STEPS[currentStep - 1].title}
                            </h2>
                            <p style={{
                                fontSize: '14px',
                                color: '#6B7280',
                                margin: '0'
                            }}>
                                {STEPS[currentStep - 1].description}
                            </p>
                        </div>

                        {/* Form Content */}
                        <div style={{ padding: '32px' }}>
                            {renderStepContent()}
                        </div>
                    </div>
                </div>

                {/* Footer */}
                <div style={{
                    backgroundColor: '#FFFFFF',
                    borderTop: '1px solid #E5E7EB',
                    padding: '16px 24px',
                    boxShadow: '0 -2px 4px rgba(0, 0, 0, 0.1)'
                }}>
                    <div style={{
                        maxWidth: '1200px',
                        margin: '0 auto',
                        display: 'flex',
                        justifyContent: 'space-between',
                        alignItems: 'center',
                        gap: '24px'
                    }}>
                        <Link
                            href="/login"
                            style={{
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '8px',
                                padding: '10px 16px',
                                backgroundColor: '#FFFFFF',
                                color: '#0B5D4C',
                                border: '1px solid #0B5D4C',
                                borderRadius: '6px',
                                fontSize: '14px',
                                fontWeight: '500',
                                textDecoration: 'none',
                                transition: 'all 0.2s ease'
                            }}
                            onMouseEnter={(e) => {
                                e.currentTarget.style.backgroundColor = 'rgba(11, 93, 76, 0.05)';
                            }}
                            onMouseLeave={(e) => {
                                e.currentTarget.style.backgroundColor = '#FFFFFF';
                            }}
                        >
                            <ArrowLeft style={{ width: '16px', height: '16px' }} />
                            Back to Login
                        </Link>

                        <div style={{ display: 'flex', gap: '12px' }}>
                            <button
                                type="button"
                                onClick={handleBack}
                                disabled={currentStep === 1 || isLoading}
                                style={{
                                    display: 'inline-flex',
                                    alignItems: 'center',
                                    gap: '8px',
                                    padding: '10px 16px',
                                    backgroundColor: '#FFFFFF',
                                    color: currentStep === 1 || isLoading ? '#9CA3AF' : '#0B5D4C',
                                    border: `1px solid ${currentStep === 1 || isLoading ? '#D1D5DB' : '#0B5D4C'}`,
                                    borderRadius: '6px',
                                    fontSize: '14px',
                                    fontWeight: '500',
                                    cursor: currentStep === 1 || isLoading ? 'not-allowed' : 'pointer',
                                    transition: 'all 0.2s ease'
                                }}
                                onMouseEnter={(e) => {
                                    if (!(currentStep === 1 || isLoading)) {
                                        e.currentTarget.style.backgroundColor = 'rgba(11, 93, 76, 0.05)';
                                    }
                                }}
                                onMouseLeave={(e) => {
                                    if (!(currentStep === 1 || isLoading)) {
                                        e.currentTarget.style.backgroundColor = '#FFFFFF';
                                    }
                                }}
                            >
                                <ArrowLeft style={{ width: '16px', height: '16px' }} />
                                Back
                            </button>

                            {currentStep === STEPS.length ? (
                                <button
                                    type="button"
                                    onClick={handleSubmit}
                                    disabled={isLoading}
                                    style={{
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        gap: '8px',
                                        padding: '10px 20px',
                                        backgroundColor: isLoading ? '#9CA3AF' : '#0B5D4C',
                                        color: '#FFFFFF',
                                        border: 'none',
                                        borderRadius: '6px',
                                        fontSize: '14px',
                                        fontWeight: '600',
                                        cursor: isLoading ? 'not-allowed' : 'pointer',
                                        transition: 'all 0.2s ease'
                                    }}
                                    onMouseEnter={(e) => {
                                        if (!isLoading) {
                                            e.currentTarget.style.backgroundColor = '#064E3B';
                                            e.currentTarget.style.transform = 'translateY(-1px)';
                                        }
                                    }}
                                    onMouseLeave={(e) => {
                                        if (!isLoading) {
                                            e.currentTarget.style.backgroundColor = '#0B5D4C';
                                            e.currentTarget.style.transform = 'translateY(0)';
                                        }
                                    }}
                                >
                                    {isLoading ? (
                                        <>
                                            <div style={{
                                                width: '16px',
                                                height: '16px',
                                                border: '2px solid rgba(255, 255, 255, 0.3)',
                                                borderTop: '2px solid white',
                                                borderRadius: '50%',
                                                animation: 'spin 1s linear infinite'
                                            }} />
                                            Submitting...
                                        </>
                                    ) : (
                                        'Submit Request'
                                    )}
                                </button>
                            ) : (
                                <button
                                    type="button"
                                    onClick={handleNext}
                                    disabled={isLoading}
                                    style={{
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        gap: '8px',
                                        padding: '10px 20px',
                                        backgroundColor: isLoading ? '#9CA3AF' : '#0B5D4C',
                                        color: '#FFFFFF',
                                        border: 'none',
                                        borderRadius: '6px',
                                        fontSize: '14px',
                                        fontWeight: '600',
                                        cursor: isLoading ? 'not-allowed' : 'pointer',
                                        transition: 'all 0.2s ease'
                                    }}
                                    onMouseEnter={(e) => {
                                        if (!isLoading) {
                                            e.currentTarget.style.backgroundColor = '#064E3B';
                                            e.currentTarget.style.transform = 'translateY(-1px)';
                                        }
                                    }}
                                    onMouseLeave={(e) => {
                                        if (!isLoading) {
                                            e.currentTarget.style.backgroundColor = '#0B5D4C';
                                            e.currentTarget.style.transform = 'translateY(0)';
                                        }
                                    }}
                                >
                                    {isLoading ? (
                                        <>
                                            <div style={{
                                                width: '16px',
                                                height: '16px',
                                                border: '2px solid rgba(255, 255, 255, 0.3)',
                                                borderTop: '2px solid white',
                                                borderRadius: '50%',
                                                animation: 'spin 1s linear infinite'
                                            }} />
                                            {currentStep === 1 ? 'Validating...' : 'Processing...'}
                                        </>
                                    ) : (
                                        <>
                                            Next
                                            <ArrowRight style={{ width: '16px', height: '16px' }} />
                                        </>
                                    )}
                                </button>
                            )}
                        </div>
                    </div>
                </div>

                {/* Add spinner animation */}
                <style>{`
                    @keyframes spin {
                        to { transform: rotate(360deg); }
                    }
                `}</style>
            </div>
        </>
    );
}