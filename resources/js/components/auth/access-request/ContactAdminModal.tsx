import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Label } from '@/components/ui/label';
import { X, Mail, Phone, MessageCircle, Send, CheckCircle } from 'lucide-react';

interface ContactAdminModalProps {
    isOpen: boolean;
    onClose: () => void;
    contactInfo: {
        email: string;
    };
    systemInfo: {
        name: string;
        organization: string;
        department: string;
    };
}

export const ContactAdminModal: React.FC<ContactAdminModalProps> = ({
    isOpen,
    onClose,
    contactInfo,
    systemInfo,
}) => {
    const [formData, setFormData] = useState({
        name: '',
        email: '',
        subject: '',
        message: '',
    });
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [isSubmitted, setIsSubmitted] = useState(false);

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setIsSubmitting(true);

        try {
            // Simulate API call - replace with actual implementation
            await new Promise(resolve => setTimeout(resolve, 1500));
            setIsSubmitted(true);
            
            // Reset form after 3 seconds and close modal
            setTimeout(() => {
                setIsSubmitted(false);
                setFormData({ name: '', email: '', subject: '', message: '' });
                onClose();
            }, 3000);
        } catch (error) {
            console.error('Failed to send message:', error);
        } finally {
            setIsSubmitting(false);
        }
    };

    const handleClose = () => {
        if (!isSubmitting) {
            setIsSubmitted(false);
            onClose();
        }
    };

    if (!isOpen) return null;

    return (
        <div className="contact-modal-overlay" onClick={handleClose}>
            <div className="contact-modal" onClick={(e) => e.stopPropagation()}>
                {/* Modal Header */}
                <div className="contact-modal-header">
                    <div className="contact-modal-header-content">
                        <div className="contact-modal-icon">
                            <MessageCircle className="w-6 h-6" />
                        </div>
                        <div>
                            <h3 className="contact-modal-title">Contact Administrator</h3>
                            <p className="contact-modal-subtitle">
                                Get help with your access request
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={handleClose}
                        disabled={isSubmitting}
                        className="contact-modal-close"
                    >
                        <X className="w-5 h-5" />
                    </button>
                </div>

                {/* Modal Body */}
                <div className="contact-modal-body">
                    {!isSubmitted ? (
                        <>
                            {/* Contact Information */}
                            <div className="contact-info-section">
                                <h4 className="contact-info-title">Direct Contact</h4>
                                <div className="contact-info-items">
                                    <div className="contact-info-item">
                                        <Mail className="w-4 h-4" />
                                        <span>{contactInfo.email}</span>
                                    </div>
                                    <div className="contact-info-item">
                                        <Phone className="w-4 h-4" />
                                        <span>+254-XXX-XXXX (IT Support)</span>
                                    </div>
                                </div>
                            </div>

                            {/* Contact Form */}
                            <div className="contact-form-section">
                                <h4 className="contact-form-title">Send a Message</h4>
                                <form onSubmit={handleSubmit} className="contact-form">
                                    <div className="contact-form-row">
                                        <div className="contact-form-field">
                                            <Label htmlFor="contact-name">Your Name *</Label>
                                            <Input
                                                id="contact-name"
                                                type="text"
                                                value={formData.name}
                                                onChange={(e) => setFormData(prev => ({ ...prev, name: e.target.value }))}
                                                required
                                                placeholder="Enter your full name"
                                                disabled={isSubmitting}
                                            />
                                        </div>
                                        <div className="contact-form-field">
                                            <Label htmlFor="contact-email">Your Email *</Label>
                                            <Input
                                                id="contact-email"
                                                type="email"
                                                value={formData.email}
                                                onChange={(e) => setFormData(prev => ({ ...prev, email: e.target.value }))}
                                                required
                                                placeholder="your.email@transportation.gov"
                                                disabled={isSubmitting}
                                            />
                                        </div>
                                    </div>

                                    <div className="contact-form-field">
                                        <Label htmlFor="contact-subject">Subject *</Label>
                                        <Input
                                            id="contact-subject"
                                            type="text"
                                            value={formData.subject}
                                            onChange={(e) => setFormData(prev => ({ ...prev, subject: e.target.value }))}
                                            required
                                            placeholder="Brief description of your issue"
                                            disabled={isSubmitting}
                                        />
                                    </div>

                                    <div className="contact-form-field">
                                        <Label htmlFor="contact-message">Message *</Label>
                                        <Textarea
                                            id="contact-message"
                                            value={formData.message}
                                            onChange={(e) => setFormData(prev => ({ ...prev, message: e.target.value }))}
                                            required
                                            placeholder="Describe your issue or question in detail..."
                                            rows={4}
                                            disabled={isSubmitting}
                                        />
                                    </div>

                                    <div className="contact-form-actions">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={handleClose}
                                            disabled={isSubmitting}
                                            className="contact-form-btn contact-form-btn--secondary"
                                        >
                                            Cancel
                                        </Button>
                                        <Button
                                            type="submit"
                                            disabled={isSubmitting}
                                            className="contact-form-btn contact-form-btn--primary"
                                        >
                                            {isSubmitting ? (
                                                <>
                                                    <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-white mr-2"></div>
                                                    Sending...
                                                </>
                                            ) : (
                                                <>
                                                    <Send className="w-4 h-4 mr-2" />
                                                    Send Message
                                                </>
                                            )}
                                        </Button>
                                    </div>
                                </form>
                            </div>
                        </>
                    ) : (
                        /* Success State */
                        <div className="contact-success">
                            <div className="contact-success-icon">
                                <CheckCircle className="w-12 h-12" />
                            </div>
                            <h4 className="contact-success-title">Message Sent Successfully!</h4>
                            <p className="contact-success-message">
                                Your message has been sent to the system administrators. 
                                You should receive a response within 24 hours.
                            </p>
                            <div className="contact-success-info">
                                <p><strong>Reference:</strong> MSG-{Date.now().toString().slice(-6)}</p>
                                <p><strong>Sent to:</strong> {contactInfo.email}</p>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
};