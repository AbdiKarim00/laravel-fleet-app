import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import {
  SAPCard,
  SAPButton,
  SAPInput,
  SAPTextarea,
  SAPSelect,
  SAPAlert,
  SAPToggle,
  SAPBadge
} from '@/components/sap';
import {
  Mail,
  Save,
  ArrowLeft,
  Plus,
  Trash2,
  AlertTriangle,
  Eye,
  Code,
  FileText
} from 'lucide-react';

interface MailTemplate {
  id?: number;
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
}

interface MailTemplateFormProps {
  template?: MailTemplate;
  categories: Record<string, string>;
  errors?: Record<string, string>;
}

export default function MailTemplateForm({ template, categories, errors }: MailTemplateFormProps) {
  const [formData, setFormData] = useState<MailTemplate>({
    name: template?.name || '',
    display_name: template?.display_name || '',
    subject: template?.subject || '',
    content: template?.content || '',
    variables: template?.variables || [],
    description: template?.description || '',
    category: template?.category || 'access_request',
    is_active: template?.is_active ?? true,
  });

  const [isLoading, setIsLoading] = useState(false);
  const [previewMode, setPreviewMode] = useState(false);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    setIsLoading(true);

    const url = template 
      ? `/admin/mail-templates/${template.id}`
      : '/admin/mail-templates';
    
    const method = template ? 'put' : 'post';

    router[method](url, formData, {
      onFinish: () => setIsLoading(false),
      onSuccess: () => {
        router.get('/admin/config/email');
      }
    });
  };

  const handleInputChange = (field: keyof MailTemplate, value: any) => {
    setFormData(prev => ({
      ...prev,
      [field]: value
    }));
  };

  const addVariable = () => {
    setFormData(prev => ({
      ...prev,
      variables: [
        ...prev.variables,
        { name: '', description: '', required: false }
      ]
    }));
  };

  const updateVariable = (index: number, field: string, value: any) => {
    setFormData(prev => ({
      ...prev,
      variables: prev.variables.map((variable, i) => 
        i === index ? { ...variable, [field]: value } : variable
      )
    }));
  };

  const removeVariable = (index: number) => {
    setFormData(prev => ({
      ...prev,
      variables: prev.variables.filter((_, i) => i !== index)
    }));
  };

  const getVariablePlaceholders = () => {
    return formData.variables.map(v => `{{${v.name}}}`).join(', ');
  };

  return (
    <DashboardLayout
      title={template ? 'Edit Mail Template' : 'Create Mail Template'}
      subtitle={template ? `Editing ${template.display_name}` : 'Create a new email template'}
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Configuration', href: '/admin/config' },
        { label: 'Email Configuration', href: '/admin/config/email' },
        { label: template ? 'Edit Template' : 'Create Template' }
      ]}
      actions={
        <SAPButton
          variant="secondary"
          icon={<ArrowLeft size={16} />}
          onClick={() => router.get('/admin/config/email')}
        >
          Back to Email Config
        </SAPButton>
      }
    >
      <Head title={template ? 'Edit Mail Template' : 'Create Mail Template'} />

      <form onSubmit={handleSubmit}>
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
          {errors && Object.keys(errors).length > 0 && (
            <SAPAlert
              variant="error"
              title="Validation Errors"
              icon={<AlertTriangle size={16} />}
            >
              <ul style={{ margin: 0, paddingLeft: 'var(--sap-space-md)' }}>
                {Object.entries(errors).map(([field, message]) => (
                  <li key={field}>{message}</li>
                ))}
              </ul>
            </SAPAlert>
          )}

          <SAPCard
            title="Template Information"
            subtitle="Basic template details and configuration"
            icon={<FileText size={20} />}
          >
            <div style={{ 
              display: 'grid', 
              gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))',
              gap: 'var(--sap-space-md)'
            }}>
              <SAPInput
                label="Template Name"
                placeholder="e.g., access_request_confirmation"
                value={formData.name}
                onChange={(e) => handleInputChange('name', e.target.value)}
                required
                helperText="Unique identifier for the template (lowercase, underscores only)"
              />
              
              <SAPInput
                label="Display Name"
                placeholder="e.g., Access Request Confirmation"
                value={formData.display_name}
                onChange={(e) => handleInputChange('display_name', e.target.value)}
                required
                helperText="Human-readable name for the template"
              />
              
              <SAPSelect
                label="Category"
                value={formData.category}
                onChange={(value) => handleInputChange('category', value)}
                required
              >
                {Object.entries(categories).map(([value, label]) => (
                  <option key={value} value={value}>{label}</option>
                ))}
              </SAPSelect>

              <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                <SAPToggle
                  checked={formData.is_active}
                  onChange={(checked) => handleInputChange('is_active', checked)}
                />
                <label style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)' }}>
                  Template Active
                </label>
              </div>
            </div>

            <SAPTextarea
              label="Description"
              placeholder="Brief description of when this template is used"
              value={formData.description}
              onChange={(e) => handleInputChange('description', e.target.value)}
              rows={2}
            />
          </SAPCard>

          <SAPCard
            title="Email Content"
            subtitle="Subject line and email body content"
            icon={<Mail size={20} />}
            actions={
              <SAPButton
                variant="ghost"
                icon={previewMode ? <Code size={16} /> : <Eye size={16} />}
                onClick={() => setPreviewMode(!previewMode)}
              >
                {previewMode ? 'Edit Mode' : 'Preview Mode'}
              </SAPButton>
            }
          >
            <SAPInput
              label="Subject Line"
              placeholder="Email subject with template variables"
              value={formData.subject}
              onChange={(e) => handleInputChange('subject', e.target.value)}
              required
              helperText={`Available variables: ${getVariablePlaceholders() || 'None defined'}`}
            />

            {previewMode ? (
              <div>
                <label style={{
                  fontSize: 'var(--sap-font-caption)',
                  fontWeight: '600',
                  color: 'var(--auth-gray-700)',
                  display: 'block',
                  marginBottom: 'var(--sap-space-xs)'
                }}>
                  Content Preview:
                </label>
                <div 
                  style={{
                    border: '1px solid var(--auth-gray-200)',
                    borderRadius: 'var(--sap-border-radius)',
                    padding: 'var(--sap-space-md)',
                    backgroundColor: 'white',
                    minHeight: '300px',
                    maxHeight: '500px',
                    overflow: 'auto'
                  }}
                  dangerouslySetInnerHTML={{ __html: formData.content }}
                />
              </div>
            ) : (
              <SAPTextarea
                label="Email Content (HTML)"
                placeholder="HTML email template content with variables"
                value={formData.content}
                onChange={(e) => handleInputChange('content', e.target.value)}
                required
                rows={15}
                helperText="Use {{variable_name}} syntax for template variables"
                style={{ fontFamily: 'monospace', fontSize: '14px' }}
              />
            )}
          </SAPCard>

          <SAPCard
            title="Template Variables"
            subtitle="Define variables that can be used in the template"
            icon={<Code size={20} />}
            actions={
              <SAPButton
                variant="secondary"
                icon={<Plus size={16} />}
                onClick={addVariable}
              >
                Add Variable
              </SAPButton>
            }
          >
            {formData.variables.length === 0 ? (
              <div style={{ 
                padding: 'var(--sap-space-lg)', 
                textAlign: 'center',
                color: 'var(--auth-gray-600)'
              }}>
                <Code size={32} style={{ margin: '0 auto var(--sap-space-sm)', opacity: 0.5 }} />
                <p>No variables defined. Add variables to make your template dynamic.</p>
              </div>
            ) : (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                {formData.variables.map((variable, index) => (
                  <div
                    key={index}
                    style={{
                      border: '1px solid var(--auth-gray-200)',
                      borderRadius: 'var(--sap-border-radius)',
                      padding: 'var(--sap-space-md)',
                      backgroundColor: 'var(--auth-gray-50)'
                    }}
                  >
                    <div style={{ 
                      display: 'grid', 
                      gridTemplateColumns: '1fr 2fr auto auto',
                      gap: 'var(--sap-space-sm)',
                      alignItems: 'end'
                    }}>
                      <SAPInput
                        label="Variable Name"
                        placeholder="variable_name"
                        value={variable.name}
                        onChange={(e) => updateVariable(index, 'name', e.target.value)}
                        required
                      />
                      
                      <SAPInput
                        label="Description"
                        placeholder="What this variable represents"
                        value={variable.description}
                        onChange={(e) => updateVariable(index, 'description', e.target.value)}
                      />

                      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                        <SAPToggle
                          checked={variable.required}
                          onChange={(checked) => updateVariable(index, 'required', checked)}
                        />
                        <label style={{ fontSize: 'var(--sap-font-caption)', whiteSpace: 'nowrap' }}>
                          Required
                        </label>
                      </div>

                      <SAPButton
                        variant="ghost"
                        size="sm"
                        icon={<Trash2 size={14} />}
                        onClick={() => removeVariable(index)}
                        style={{ color: 'var(--sap-color-danger)' }}
                      />
                    </div>
                    
                    {variable.name && (
                      <div style={{ 
                        marginTop: 'var(--sap-space-sm)',
                        fontSize: 'var(--sap-font-caption)',
                        color: 'var(--auth-gray-600)'
                      }}>
                        <strong>Usage:</strong> <code>{`{{${variable.name}}}`}</code>
                        {variable.required && (
                          <SAPBadge variant="warning" style={{ marginLeft: 'var(--sap-space-xs)' }}>
                            Required
                          </SAPBadge>
                        )}
                      </div>
                    )}
                  </div>
                ))}
              </div>
            )}
          </SAPCard>

          <div style={{ 
            display: 'flex', 
            justifyContent: 'flex-end', 
            gap: 'var(--sap-space-sm)',
            padding: 'var(--sap-space-lg) 0'
          }}>
            <SAPButton
              variant="secondary"
              onClick={() => router.get('/admin/config/email')}
              disabled={isLoading}
            >
              Cancel
            </SAPButton>
            <SAPButton
              type="submit"
              variant="primary"
              icon={<Save size={16} />}
              loading={isLoading}
            >
              {template ? 'Update Template' : 'Create Template'}
            </SAPButton>
          </div>
        </div>
      </form>
    </DashboardLayout>
  );
}