import React, { useState } from 'react';
import { useForm } from '@inertiajs/react';
import { 
  X, 
  HelpCircle, 
  Send,
  Book,
  MessageCircle,
  Phone,
  Mail,
  ExternalLink,
  Search,
  FileText,
  Video,
  Download,
  ChevronDown,
  ChevronUp
} from 'lucide-react';
import { SAPInputField, SAPTextareaField, SAPSelectField } from '@/components/sap/SAPFormField';
import { SAPButton } from '@/components/sap/SAPButton';

interface HelpSupportModalProps {
  isOpen: boolean;
  onClose: () => void;
  faqs?: FAQItem[];
  resources?: Resource[];
}

interface FAQItem {
  id: number;
  question: string;
  answer: string;
  category: string;
}

interface Resource {
  id: number;
  title: string;
  type: 'guide' | 'video' | 'download';
  url: string;
  description: string;
}

export default function HelpSupportModal({ isOpen, onClose, faqs = [], resources = [] }: HelpSupportModalProps) {
  const [activeTab, setActiveTab] = useState<'faq' | 'contact' | 'resources'>('faq');
  const [searchTerm, setSearchTerm] = useState('');
  const [expandedFAQ, setExpandedFAQ] = useState<number | null>(null);
  const [showSuccess, setShowSuccess] = useState(false);

  const { data, setData, post, processing, errors, reset } = useForm({
    subject: '',
    message: '',
    priority: 'normal' as 'low' | 'normal' | 'high' | 'urgent'
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/support/ticket', {
      onSuccess: () => {
        setShowSuccess(true);
        reset();
        setTimeout(() => {
          setShowSuccess(false);
          setActiveTab('faq');
        }, 3000);
      }
    });
  };

  const filteredFAQs = faqs.filter(faq =>
    faq.question.toLowerCase().includes(searchTerm.toLowerCase()) ||
    faq.answer.toLowerCase().includes(searchTerm.toLowerCase()) ||
    faq.category.toLowerCase().includes(searchTerm.toLowerCase())
  );

  const getResourceIcon = (type: string) => {
    switch (type) {
      case 'video':
        return <Video size={16} />;
      case 'download':
        return <Download size={16} />;
      default:
        return <FileText size={16} />;
    }
  };

  if (!isOpen) return null;

  return (
    <div className="modal-overlay">
      <div className="modal-container help-support-modal">
        <div className="sap-form-container">
          <div className="sap-form-header">
            <h2 className="sap-form-title">
              <HelpCircle size={20} />
              Help & Support
            </h2>
            <button onClick={onClose} className="modal-close-btn">
              <X size={20} />
            </button>
          </div>

          <div className="sap-form-content" style={{ maxHeight: '60vh', overflowY: 'auto' }}>
            {/* Success Message */}
            {showSuccess && (
              <div className="sap-alert sap-alert-success">
                <div className="sap-alert-content">
                  <div className="sap-alert-icon">✓</div>
                  <div className="sap-alert-message">
                    Support ticket submitted successfully! We'll get back to you soon.
                  </div>
                </div>
              </div>
            )}

            {/* Tabs */}
            <div className="help-tabs">
              <button
                onClick={() => setActiveTab('faq')}
                className={`help-tab ${activeTab === 'faq' ? 'active' : ''}`}
              >
                <Book size={16} />
                FAQ
              </button>
              <button
                onClick={() => setActiveTab('resources')}
                className={`help-tab ${activeTab === 'resources' ? 'active' : ''}`}
              >
                <FileText size={16} />
                Resources
              </button>
              <button
                onClick={() => setActiveTab('contact')}
                className={`help-tab ${activeTab === 'contact' ? 'active' : ''}`}
              >
                <MessageCircle size={16} />
                Contact Support
              </button>
            </div>

            <div className="help-content">
              {/* FAQ Tab */}
              {activeTab === 'faq' && (
                <div className="faq-section">
                  {/* Search */}
                  <div className="faq-search-container">
                    <SAPInputField
                      label=""
                      name="search"
                      type="text"
                      value={searchTerm}
                      onChange={(e) => setSearchTerm(e.target.value)}
                      icon={<Search size={16} />}
                      placeholder="Search frequently asked questions..."
                    />
                  </div>

                  {/* FAQ List */}
                  <div className="faq-list">
                    {filteredFAQs.map((faq) => (
                      <div key={faq.id} className="faq-item">
                        <button
                          onClick={() => setExpandedFAQ(expandedFAQ === faq.id ? null : faq.id)}
                          className="faq-question"
                        >
                          <span className="faq-category">{faq.category}</span>
                          <span className="faq-question-text">{faq.question}</span>
                          {expandedFAQ === faq.id ? (
                            <ChevronUp size={16} className="faq-chevron" />
                          ) : (
                            <ChevronDown size={16} className="faq-chevron" />
                          )}
                        </button>
                        {expandedFAQ === faq.id && (
                          <div className="faq-answer">
                            {faq.answer}
                          </div>
                        )}
                      </div>
                    ))}
                  </div>

                  {filteredFAQs.length === 0 && (
                    <div className="no-results">
                      <HelpCircle size={48} />
                      <h3>No results found</h3>
                      <p>Try different keywords or contact support for help.</p>
                    </div>
                  )}
                </div>
              )}

              {/* Resources Tab */}
              {activeTab === 'resources' && (
                <div className="resources-section">
                  <h3 className="sap-section-title">Helpful Resources</h3>
                  {resources.length === 0 ? (
                    <div className="no-results">
                      <Book size={48} />
                      <h3>No resources available</h3>
                      <p>Help resources will be available here when added by administrators.</p>
                    </div>
                  ) : (
                    <div className="resources-list">
                      {resources.map((resource) => (
                      <a
                        key={resource.id}
                        href={resource.url}
                        className="resource-item"
                        target="_blank"
                        rel="noopener noreferrer"
                      >
                        <div className="resource-icon">
                          {getResourceIcon(resource.type)}
                        </div>
                        <div className="resource-content">
                          <h4 className="resource-title">{resource.title}</h4>
                          <p className="resource-description">{resource.description}</p>
                        </div>
                        <ExternalLink size={16} className="resource-link-icon" />
                      </a>
                      ))}
                    </div>
                  )}
                </div>
              )}

              {/* Contact Support Tab */}
              {activeTab === 'contact' && (
                <div className="contact-section">
                  {/* Contact Methods */}
                  <div className="contact-methods">
                    <h3 className="sap-section-title">Contact Information</h3>
                    <div className="contact-methods-grid">
                      <div className="contact-method">
                        <div className="contact-method-icon">
                          <Phone size={20} />
                        </div>
                        <div className="contact-method-content">
                          <h4>Phone Support</h4>
                          <p>1-800-SUPPORT (1-800-787-7678)</p>
                          <span>Monday - Friday, 9 AM - 6 PM EST</span>
                        </div>
                      </div>
                      <div className="contact-method">
                        <div className="contact-method-icon">
                          <Mail size={20} />
                        </div>
                        <div className="contact-method-content">
                          <h4>Email Support</h4>
                          <p>support@company.com</p>
                          <span>Response within 24 hours</span>
                        </div>
                      </div>
                    </div>
                  </div>

                  {/* Support Ticket Form */}
                  <div className="support-form-container">
                    <h3 className="sap-section-title">Submit a Support Ticket</h3>
                    <form onSubmit={handleSubmit} className="support-form">
                      <SAPSelectField
                        label="Priority Level"
                        name="priority"
                        value={data.priority}
                        onChange={(e) => setData('priority', e.target.value as any)}
                        options={[
                          { value: 'low', label: 'Low - General question' },
                          { value: 'normal', label: 'Normal - Standard issue' },
                          { value: 'high', label: 'High - Important issue' },
                          { value: 'urgent', label: 'Urgent - System down' }
                        ]}
                        required
                      />

                      <SAPInputField
                        label="Subject"
                        name="subject"
                        type="text"
                        value={data.subject}
                        onChange={(e) => setData('subject', e.target.value)}
                        error={errors.subject}
                        placeholder="Brief description of your issue"
                        required
                      />

                      <SAPTextareaField
                        label="Message"
                        name="message"
                        value={data.message}
                        onChange={(e) => setData('message', e.target.value)}
                        error={errors.message}
                        rows={6}
                        placeholder="Please provide detailed information about your issue..."
                        required
                      />
                    </form>
                  </div>
                </div>
              )}
            </div>
          </div>

          <div className="sap-form-actions">
            {activeTab === 'contact' && (
              <SAPButton
                type="submit"
                variant="primary"
                onClick={handleSubmit}
                disabled={processing}
                loading={processing}
                icon={<Send size={16} />}
              >
                Submit Ticket
              </SAPButton>
            )}
            <SAPButton
              variant="secondary"
              onClick={onClose}
              disabled={processing}
            >
              Close
            </SAPButton>
          </div>
        </div>
      </div>
    </div>
  );
}