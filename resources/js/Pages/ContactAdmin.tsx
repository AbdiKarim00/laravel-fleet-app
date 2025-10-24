import React, { useState, useEffect } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { FlashMessages } from '@/components/FlashMessages';
import { 
  Mail, 
  Phone, 
  Clock, 
  Building, 
  Shield, 
  ArrowLeft,
  Send,
  AlertCircle,
  HelpCircle,
  User,
  MessageSquare
} from 'lucide-react';

interface ContactInfo {
  email: string;
  phone: string;
  office_hours: string;
}

interface SystemInfo {
  name: string;
  organization: string;
  department: string;
}

interface ContactAdminProps {
  contactInfo: ContactInfo;
  systemInfo: SystemInfo;
  errors?: Record<string, string>;
}

export default function ContactAdmin({ contactInfo, systemInfo }: ContactAdminProps) {
  const { errors, flash } = usePage().props as any;
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [formData, setFormData] = useState({
    name: '',
    email: '',
    personal_number: '',
    subject: '',
    message: '',
    urgency: 'medium',
    category: 'general_inquiry',
  });

  // Reset form on successful submission
  useEffect(() => {
    if (flash?.success) {
      setFormData({
        name: '',
        email: '',
        personal_number: '',
        subject: '',
        message: '',
        urgency: 'medium',
        category: 'general_inquiry',
      });
    }
  }, [flash?.success]);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);

    router.post('/contact-admin', formData, {
      onFinish: () => setIsSubmitting(false),
      onSuccess: () => {
        // Form will be reset by useEffect when flash.success changes
      },
      onError: () => {
        // Errors will be displayed automatically via the errors prop
      },
      preserveScroll: true,
    });
  };

  const handleInputChange = (field: string, value: string) => {
    setFormData(prev => ({ ...prev, [field]: value }));
  };

  const urgencyOptions = [
    { value: 'low', label: 'Low - General inquiry', color: 'text-green-600' },
    { value: 'medium', label: 'Medium - Standard support', color: 'text-yellow-600' },
    { value: 'high', label: 'High - Urgent assistance needed', color: 'text-orange-600' },
    { value: 'critical', label: 'Critical - System access blocked', color: 'text-red-600' },
  ];

  const categoryOptions = [
    { value: 'account_access', label: 'Account Access Issues', icon: User },
    { value: 'password_reset', label: 'Password Reset Request', icon: Shield },
    { value: 'technical_support', label: 'Technical Support', icon: HelpCircle },
    { value: 'general_inquiry', label: 'General Inquiry', icon: MessageSquare },
  ];

  return (
    <>
      <Head title="Contact Administrator - Fleet Management System" />
      
      {/* Load the corporate CSS */}
      <link rel="stylesheet" href="/css/contact-admin.css" />
      
      {/* Additional inline styles to ensure no transparency */}
      <style>{`
        .contact-admin-container [data-radix-select-content] {
          background-color: #ffffff !important;
          border: 2px solid #e5e7eb !important;
          opacity: 1 !important;
          box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1) !important;
          backdrop-filter: none !important;
          -webkit-backdrop-filter: none !important;
        }
        .contact-admin-container [data-radix-select-item] {
          background-color: #ffffff !important;
          opacity: 1 !important;
          color: #1f2937 !important;
        }
        .contact-admin-container [data-radix-select-item]:hover {
          background-color: #f8f9fa !important;
          opacity: 1 !important;
        }
        .contact-admin-container [data-radix-select-item][data-highlighted] {
          background-color: #0b5d4c !important;
          color: #ffffff !important;
          opacity: 1 !important;
        }
        .contact-admin-container [data-radix-select-trigger] {
          background-color: #ffffff !important;
          border: 2px solid #e5e7eb !important;
          opacity: 1 !important;
          color: #1f2937 !important;
        }
        .contact-admin-container [data-radix-select-trigger]:focus {
          border-color: #0b5d4c !important;
          box-shadow: 0 0 0 3px rgba(11, 93, 76, 0.1) !important;
        }
      `}</style>
      
      {/* Corporate solid background design */}
      <div className="contact-admin-container">
        
        {/* Corporate Header */}
        <div className="contact-admin-header">
          <div className="contact-admin-header-content">
            <div style={{ marginBottom: '1rem' }}>
              <img 
                src="/storage/logo-sdatims.png" 
                alt="SDATIMS Logo" 
                style={{ height: '60px', width: 'auto' }}
              />
            </div>
            <h1 className="contact-admin-title">
              Contact System Administrator
            </h1>
            <p className="contact-admin-subtitle">
              {systemInfo.name} - {systemInfo.organization}
            </p>
            <p className="contact-admin-department">
              {systemInfo.department}
            </p>
          </div>
        </div>

        {/* Main Content */}
        <div className="contact-admin-content">
          <div className="contact-admin-wrapper">
            <FlashMessages />
            
            {/* Back to Login Link */}
            <div className="back-to-login">
              <a href="/login">
                <ArrowLeft className="h-4 w-4" />
                <span>Back to Login</span>
              </a>
            </div>

            <div style={{ display: 'grid', gridTemplateColumns: '1fr', gap: '2rem' }}>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(500px, 1fr))', gap: '2rem' }}>
                
                {/* Contact Information */}
                <div className="contact-admin-card">
                  <div className="contact-admin-card-header">
                    <h2 className="contact-admin-card-title">
                      <Building className="h-5 w-5" />
                      <span>Contact Information</span>
                    </h2>
                    <p className="contact-admin-card-description">
                      Get in touch with our system administrators for assistance
                    </p>
                  </div>
                  <div className="contact-admin-card-content">
                    
                    {/* Email Contact */}
                    <div className="contact-info-item">
                      <Mail className="h-5 w-5 contact-info-icon" />
                      <div className="contact-info-content">
                        <h4>Email Support</h4>
                        <p>
                          Send us a detailed message and we'll respond within 24-48 hours
                        </p>
                        <a 
                          href={`mailto:${contactInfo.email}`}
                          className="contact-info-link"
                        >
                          {contactInfo.email}
                        </a>
                      </div>
                    </div>

                    {/* Phone Contact */}
                    <div className="contact-info-item">
                      <Phone className="h-5 w-5 contact-info-icon" />
                      <div className="contact-info-content">
                        <h4>Phone Support</h4>
                        <p>
                          Call for urgent technical assistance
                        </p>
                        <a 
                          href={`tel:${contactInfo.phone}`}
                          className="contact-info-link"
                        >
                          {contactInfo.phone}
                        </a>
                      </div>
                    </div>

                    {/* Office Hours */}
                    <div className="contact-info-item">
                      <Clock className="h-5 w-5 contact-info-icon" />
                      <div className="contact-info-content">
                        <h4>Office Hours</h4>
                        <p>
                          Our support team is available during these hours
                        </p>
                        <strong style={{ fontSize: '0.875rem', color: '#1F2937' }}>
                          {contactInfo.office_hours}
                        </strong>
                      </div>
                    </div>

                    {/* Emergency Notice */}
                    <div className="emergency-notice">
                      <div className="emergency-notice-content">
                        <AlertCircle className="h-5 w-5 emergency-notice-icon" />
                        <div>
                          <h4>Emergency Access</h4>
                          <p>
                            For critical system outages or security incidents outside office hours, 
                            contact your IT department directly or use the emergency contact procedures 
                            provided by your organization.
                          </p>
                        </div>
                      </div>
                    </div>

                  </div>
                </div>

                {/* Contact Form */}
                <div className="contact-admin-card">
                  <div className="contact-admin-card-header">
                    <h2 className="contact-admin-card-title">
                      <Send className="h-5 w-5" />
                      <span>Send Message</span>
                    </h2>
                    <p className="contact-admin-card-description">
                      Fill out the form below and we'll get back to you as soon as possible
                    </p>
                  </div>
                  <div className="contact-admin-card-content">
                    <form onSubmit={handleSubmit} className="contact-form">
                      
                      {/* Name and Email */}
                      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: '1rem', marginBottom: '1rem' }}>
                        <div className="form-group">
                          <label className="form-label">
                            Full Name *
                          </label>
                          <input
                            type="text"
                            className={`form-input ${errors?.name ? 'border-red-500 focus:border-red-500' : ''}`}
                            value={formData.name}
                            onChange={(e) => handleInputChange('name', e.target.value)}
                            placeholder="Enter your full name"
                            required
                          />
                          {errors?.name && (
                            <p className="text-red-600 text-sm mt-1 flex items-center gap-1">
                              <AlertCircle className="h-4 w-4" />
                              {errors.name}
                            </p>
                          )}
                        </div>
                        <div className="form-group">
                          <label className="form-label">
                            Email Address *
                          </label>
                          <input
                            type="email"
                            className={`form-input ${errors?.email ? 'border-red-500 focus:border-red-500' : ''}`}
                            value={formData.email}
                            onChange={(e) => handleInputChange('email', e.target.value)}
                            placeholder="your.email@example.com"
                            required
                          />
                          {errors?.email && (
                            <p className="text-red-600 text-sm mt-1 flex items-center gap-1">
                              <AlertCircle className="h-4 w-4" />
                              {errors.email}
                            </p>
                          )}
                        </div>
                      </div>

                      {/* Personal Number */}
                      <div className="form-group">
                        <label className="form-label">
                          Personal Number (Optional)
                        </label>
                        <input
                          type="text"
                          className="form-input"
                          value={formData.personal_number}
                          onChange={(e) => handleInputChange('personal_number', e.target.value)}
                          placeholder="Your employee/personal number"
                        />
                      </div>

                      {/* Category and Urgency */}
                      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: '1rem', marginBottom: '1rem' }}>
                        <div className="form-group">
                          <label className="form-label">
                            Category *
                          </label>
                          <Select value={formData.category} onValueChange={(value) => handleInputChange('category', value)}>
                            <SelectTrigger 
                              className={`form-select ${errors?.category ? 'border-red-500' : ''}`}
                              style={{ 
                                backgroundColor: '#ffffff', 
                                border: errors?.category ? '2px solid #ef4444' : '2px solid #e5e7eb', 
                                opacity: 1,
                                color: '#1f2937'
                              }}
                            >
                              <SelectValue />
                            </SelectTrigger>
                            <SelectContent 
                              style={{ 
                                backgroundColor: '#ffffff', 
                                border: '2px solid #e5e7eb', 
                                opacity: 1,
                                boxShadow: '0 4px 6px rgba(0, 0, 0, 0.1)',
                                backdropFilter: 'none'
                              }}
                            >
                              {categoryOptions.map((option) => {
                                const Icon = option.icon;
                                return (
                                  <SelectItem 
                                    key={option.value} 
                                    value={option.value}
                                    style={{ 
                                      backgroundColor: '#ffffff', 
                                      opacity: 1,
                                      color: '#1f2937'
                                    }}
                                  >
                                    <div className="flex items-center space-x-2">
                                      <Icon className="h-4 w-4" />
                                      <span>{option.label}</span>
                                    </div>
                                  </SelectItem>
                                );
                              })}
                            </SelectContent>
                          </Select>
                          {errors?.category && (
                            <p className="text-red-600 text-sm mt-1 flex items-center gap-1">
                              <AlertCircle className="h-4 w-4" />
                              {errors.category}
                            </p>
                          )}
                        </div>
                        <div className="form-group">
                          <label className="form-label">
                            Urgency *
                          </label>
                          <Select value={formData.urgency} onValueChange={(value) => handleInputChange('urgency', value)}>
                            <SelectTrigger 
                              className={`form-select ${errors?.urgency ? 'border-red-500' : ''}`}
                              style={{ 
                                backgroundColor: '#ffffff', 
                                border: errors?.urgency ? '2px solid #ef4444' : '2px solid #e5e7eb', 
                                opacity: 1,
                                color: '#1f2937'
                              }}
                            >
                              <SelectValue />
                            </SelectTrigger>
                            <SelectContent 
                              style={{ 
                                backgroundColor: '#ffffff', 
                                border: '2px solid #e5e7eb', 
                                opacity: 1,
                                boxShadow: '0 4px 6px rgba(0, 0, 0, 0.1)',
                                backdropFilter: 'none'
                              }}
                            >
                              {urgencyOptions.map((option) => (
                                <SelectItem 
                                  key={option.value} 
                                  value={option.value}
                                  style={{ 
                                    backgroundColor: '#ffffff', 
                                    opacity: 1,
                                    color: '#1f2937'
                                  }}
                                >
                                  <span className={option.color}>{option.label}</span>
                                </SelectItem>
                              ))}
                            </SelectContent>
                          </Select>
                          {errors?.urgency && (
                            <p className="text-red-600 text-sm mt-1 flex items-center gap-1">
                              <AlertCircle className="h-4 w-4" />
                              {errors.urgency}
                            </p>
                          )}
                        </div>
                      </div>

                      {/* Subject */}
                      <div className="form-group">
                        <label className="form-label">
                          Subject *
                        </label>
                        <input
                          type="text"
                          className={`form-input ${errors?.subject ? 'border-red-500 focus:border-red-500' : ''}`}
                          value={formData.subject}
                          onChange={(e) => handleInputChange('subject', e.target.value)}
                          placeholder="Brief description of your issue or request"
                          required
                        />
                        {errors?.subject && (
                          <p className="text-red-600 text-sm mt-1 flex items-center gap-1">
                            <AlertCircle className="h-4 w-4" />
                            {errors.subject}
                          </p>
                        )}
                      </div>

                      {/* Message */}
                      <div className="form-group">
                        <label className="form-label">
                          Message *
                        </label>
                        <textarea
                          className={`form-textarea ${errors?.message ? 'border-red-500 focus:border-red-500' : ''}`}
                          value={formData.message}
                          onChange={(e) => handleInputChange('message', e.target.value)}
                          placeholder="Please provide detailed information about your issue, including any error messages, steps you've tried, and when the problem started..."
                          rows={6}
                          required
                        />
                        <div className="flex justify-between items-center mt-1">
                          <div>
                            {errors?.message && (
                              <p className="text-red-600 text-sm flex items-center gap-1">
                                <AlertCircle className="h-4 w-4" />
                                {errors.message}
                              </p>
                            )}
                          </div>
                          <div className={`character-counter ${formData.message.length > 1900 ? 'text-orange-600' : formData.message.length > 2000 ? 'text-red-600' : ''}`}>
                            {formData.message.length}/2000 characters
                          </div>
                        </div>
                      </div>

                      {/* Submit Button */}
                      <button 
                        type="submit" 
                        disabled={isSubmitting}
                        className="submit-button"
                      >
                        {isSubmitting ? (
                          <>
                            <div className="loading-spinner"></div>
                            Sending Message...
                          </>
                        ) : (
                          <>
                            <Send className="h-4 w-4" />
                            Send Message
                          </>
                        )}
                      </button>

                    </form>
                  </div>
                </div>

              </div>
            </div>

          </div>
        </div>

        {/* Footer */}
        <div className="contact-admin-footer">
          <p>
            This contact form is monitored during business hours. 
            For immediate assistance, please call the support number above.
          </p>
        </div>

      </div>
    </>
  );
}