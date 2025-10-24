import React, { useState, useEffect } from 'react';
import { router } from '@inertiajs/react';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPAlert,
  SAPInput,
  SAPTextarea,
  SAPSelect,
  SAPModal
} from '@/components/sap';
import {
  Mail,
  Edit,
  Eye,
  Plus,
  Trash2,
  Save,
  X,
  AlertTriangle,
  CheckCircle,
  Code,
  FileText
} from 'lucide-react';

interface MailTemplate {
  id: number;
  name: string;
  display_name: string;
  subject: string;
  content: string;
  variables: Array<{
    name: string;
    description: string;
    required: boolean;
  }>;
  description: string;
  category: string;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

interface MailTemplatesTabProps {
  templates?: Record<string, MailTemplate[]>;
}

export default function MailTemplatesTab({ templates: initialTemplates }: MailTemplatesTabProps) {
  const [templates, setTemplates] = useState<Record<string, MailTemplate[]>>(initialTemplates || {});
  const [selectedTemplate, setSelectedTemplate] = useState<MailTemplate | null>(null);
  const [isEditing, setIsEditing] = useState(false);
  const [isCreating, setIsCreating] = useState(false);
  const [isPreviewOpen, setIsPreviewOpen] = useState(false);
  const [previewData, setPreviewData] = useState<{ subject: string; content: string } | null>(null);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  // Load templates if not provided as props
  useEffect(() => {
    if (!initialTemplates) {
      loadTemplates();
    }
  }, []);

  const loadTemplates = async () => {
    try {
      setIsLoading(true);
      const response = await fetch('/admin/mail-templates');
      if (response.ok) {
        const data = await response.json();
        setTemplates(data.templates || {});
      }
    } catch (err) {
      setError('Failed to load mail templates');
    } finally {
      setIsLoading(false);
    }
  };

  const handleEdit = (template: MailTemplate) => {
    setSelectedTemplate(template);
    setIsEditing(true);
  };

  const handlePreview = async (template: MailTemplate) => {
    try {
      setIsLoading(true);
      const response = await fetch(`/admin/mail-templates/${template.id}/preview`);
      if (response.ok) {
        const data = await response.json();
        setPreviewData(data);
        setIsPreviewOpen(true);
      }
    } catch (err) {
      setError('Failed to generate preview');
    } finally {
      setIsLoading(false);
    }
  };

  const handleDelete = (template: MailTemplate) => {
    if (confirm(`Are you sure you want to delete the template "${template.display_name}"?`)) {
      router.delete(`/admin/mail-templates/${template.id}`, {
        onSuccess: () => {
          loadTemplates();
        },
        onError: () => {
          setError('Failed to delete template');
        }
      });
    }
  };

  const getCategoryBadgeVariant = (category: string) => {
    switch (category) {
      case 'access_request': return 'primary';
      case 'user_management': return 'secondary';
      case 'system': return 'warning';
      case 'vehicle': return 'success';
      default: return 'neutral';
    }
  };

  const formatCategoryName = (category: string) => {
    return category.split('_').map(word => 
      word.charAt(0).toUpperCase() + word.slice(1)
    ).join(' ');
  };

  if (isLoading && Object.keys(templates).length === 0) {
    return (
      <SAPCard title="Loading Templates..." icon={<Mail size={20} />}>
        <div style={{ padding: 'var(--sap-space-lg)', textAlign: 'center' }}>
          Loading mail templates...
        </div>
      </SAPCard>
    );
  }

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
      {error && (
        <SAPAlert
          variant="error"
          title="Error"
          onDismiss={() => setError(null)}
          onClose={() => setError(null)}
        >
          {error}
        </SAPAlert>
      )}

      <SAPCard
        title="Mail Templates"
        subtitle="Manage email templates for system notifications"
        icon={<Mail size={20} />}
        actions={
          <SAPButton
            variant="primary"
            icon={<Plus size={16} />}
            onClick={() => router.get('/admin/mail-templates/create')}
          >
            Create Template
          </SAPButton>
        }
      >
        {Object.keys(templates).length === 0 ? (
          <div style={{ 
            padding: 'var(--sap-space-xl)', 
            textAlign: 'center',
            color: 'var(--auth-gray-600)'
          }}>
            <Mail size={48} style={{ margin: '0 auto var(--sap-space-md)', opacity: 0.5 }} />
            <p>No mail templates found. Create your first template to get started.</p>
          </div>
        ) : (
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {Object.entries(templates).map(([category, categoryTemplates]) => (
              <div key={category}>
                <h3 style={{
                  fontSize: 'var(--sap-font-body-lg)',
                  fontWeight: '600',
                  color: 'var(--auth-gray-900)',
                  margin: '0 0 var(--sap-space-md) 0',
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-sm)'
                }}>
                  {formatCategoryName(category)}
                  <SAPBadge variant={getCategoryBadgeVariant(category)}>
                    {categoryTemplates.length}
                  </SAPBadge>
                </h3>
                
                <div style={{ 
                  display: 'grid', 
                  gridTemplateColumns: 'repeat(auto-fill, minmax(400px, 1fr))',
                  gap: 'var(--sap-space-md)'
                }}>
                  {categoryTemplates.map((template) => (
                    <div
                      key={template.id}
                      style={{
                        border: '1px solid var(--auth-gray-200)',
                        borderRadius: 'var(--sap-border-radius)',
                        padding: 'var(--sap-space-md)',
                        backgroundColor: 'white'
                      }}
                    >
                      <div style={{ 
                        display: 'flex', 
                        justifyContent: 'space-between', 
                        alignItems: 'flex-start',
                        marginBottom: 'var(--sap-space-sm)'
                      }}>
                        <div style={{ flex: 1 }}>
                          <h4 style={{
                            fontSize: 'var(--sap-font-body)',
                            fontWeight: '600',
                            color: 'var(--auth-gray-900)',
                            margin: '0 0 var(--sap-space-xs) 0'
                          }}>
                            {template.display_name}
                          </h4>
                          <p style={{
                            fontSize: 'var(--sap-font-caption)',
                            color: 'var(--auth-gray-600)',
                            margin: '0 0 var(--sap-space-xs) 0'
                          }}>
                            {template.description || 'No description provided'}
                          </p>
                          <p style={{
                            fontSize: 'var(--sap-font-caption)',
                            color: 'var(--auth-gray-500)',
                            margin: 0,
                            fontFamily: 'monospace'
                          }}>
                            {template.name}
                          </p>
                        </div>
                        <SAPBadge variant={template.is_active ? 'success' : 'neutral'}>
                          {template.is_active ? 'Active' : 'Inactive'}
                        </SAPBadge>
                      </div>
                      
                      <div style={{
                        fontSize: 'var(--sap-font-caption)',
                        color: 'var(--auth-gray-600)',
                        marginBottom: 'var(--sap-space-md)',
                        padding: 'var(--sap-space-sm)',
                        backgroundColor: 'var(--auth-gray-50)',
                        borderRadius: 'var(--sap-border-radius-sm)',
                        fontFamily: 'monospace'
                      }}>
                        <strong>Subject:</strong> {template.subject}
                      </div>

                      <div style={{ 
                        display: 'flex', 
                        gap: 'var(--sap-space-sm)',
                        justifyContent: 'flex-end'
                      }}>
                        <SAPButton
                          variant="ghost"
                          size="sm"
                          icon={<Eye size={14} />}
                          onClick={() => handlePreview(template)}
                        >
                          Preview
                        </SAPButton>
                        <SAPButton
                          variant="ghost"
                          size="sm"
                          icon={<Edit size={14} />}
                          onClick={() => router.get(`/admin/mail-templates/${template.id}/edit`)}
                        >
                          Edit
                        </SAPButton>
                        <SAPButton
                          variant="ghost"
                          size="sm"
                          icon={<Trash2 size={14} />}
                          onClick={() => handleDelete(template)}
                          style={{ color: 'var(--sap-color-danger)' }}
                        >
                          Delete
                        </SAPButton>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            ))}
          </div>
        )}
      </SAPCard>

      {/* Preview Modal */}
      <SAPModal
        isOpen={isPreviewOpen}
        onClose={() => setIsPreviewOpen(false)}
        title="Template Preview"
        size="lg"
        actions={
          <SAPButton variant="secondary" onClick={() => setIsPreviewOpen(false)}>
            Close
          </SAPButton>
        }
      >
        {previewData && (
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
            <div>
              <label style={{
                fontSize: 'var(--sap-font-caption)',
                fontWeight: '600',
                color: 'var(--auth-gray-700)',
                display: 'block',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                Subject:
              </label>
              <div style={{
                padding: 'var(--sap-space-sm)',
                backgroundColor: 'var(--auth-gray-50)',
                borderRadius: 'var(--sap-border-radius-sm)',
                fontFamily: 'monospace',
                fontSize: 'var(--sap-font-caption)'
              }}>
                {previewData.subject}
              </div>
            </div>
            
            <div>
              <label style={{
                fontSize: 'var(--sap-font-caption)',
                fontWeight: '600',
                color: 'var(--auth-gray-700)',
                display: 'block',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                Content:
              </label>
              <div 
                style={{
                  border: '1px solid var(--auth-gray-200)',
                  borderRadius: 'var(--sap-border-radius-sm)',
                  maxHeight: '400px',
                  overflow: 'auto'
                }}
                dangerouslySetInnerHTML={{ __html: previewData.content }}
              />
            </div>
          </div>
        )}
      </SAPModal>
    </div>
  );
}