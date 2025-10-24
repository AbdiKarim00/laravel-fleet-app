import React, { useState } from 'react';
import { Head, useForm, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPTextarea } from '@/components/sap';
import { PageProps } from '@/types';
import { ArrowLeft, Upload, Save, X, FileText, AlertTriangle, Shield } from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  year: number;
}

interface DisposalRequest {
  id: number;
  vehicle: {
    registration_number: string;
    make_model: string;
  };
  disposal_method: string;
  status: string;
}

interface CreateDocumentProps extends PageProps {
  documentTypes: Record<string, string>;
  categories: Record<string, string>;
  vehicles: Vehicle[];
  disposalRequests: DisposalRequest[];
  maxFileSize: number;
  allowedFileTypes: string[];
}

export default function CreateDocument({
  auth,
  documentTypes,
  categories,
  vehicles,
  disposalRequests,
  maxFileSize,
  allowedFileTypes,
}: CreateDocumentProps) {
  const [selectedFiles, setSelectedFiles] = useState<File[]>([]);
  const [dragActive, setDragActive] = useState(false);
  const [uploadProgress, setUploadProgress] = useState<Record<string, number>>({});
  
  const { data, setData, post, processing, errors } = useForm({
    title: '',
    document_type: '',
    category: '',
    description: '',
    vehicle_id: '',
    disposal_request_id: '',
    expiry_date: '',
    is_confidential: false,
    tags: '',
    files: [] as File[],
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    if (selectedFiles.length === 0) {
      alert('Please select at least one file to upload.');
      return;
    }

    const formData = new FormData();
    
    // Add form fields
    Object.entries(data).forEach(([key, value]) => {
      if (key === 'files') {
        selectedFiles.forEach((file, index) => {
          formData.append(`files[${index}]`, file);
        });
      } else if (key === 'is_confidential') {
        formData.append(key, value ? '1' : '0');
      } else {
        formData.append(key, value as string);
      }
    });

    post(route('transport.disposal.documentation.store'), {
      data: formData,
      forceFormData: true,
      onProgress: (progress) => {
        // Handle upload progress if needed
        console.log('Upload progress:', progress);
      },
    });
  };

  const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = Array.from(e.target.files || []);
    addFiles(files);
  };

  const addFiles = (files: File[]) => {
    const validFiles = files.filter(file => {
      // Check file size
      if (file.size > maxFileSize) {
        alert(`File "${file.name}" is too large. Maximum size is ${formatFileSize(maxFileSize)}.`);
        return false;
      }
      
      // Check file type
      const fileExtension = file.name.split('.').pop()?.toLowerCase();
      if (fileExtension && !allowedFileTypes.includes(fileExtension)) {
        alert(`File type ".${fileExtension}" is not allowed.`);
        return false;
      }
      
      return true;
    });

    setSelectedFiles(prev => [...prev, ...validFiles]);
    setData('files', [...selectedFiles, ...validFiles]);
  };

  const removeFile = (index: number) => {
    const newFiles = selectedFiles.filter((_, i) => i !== index);
    setSelectedFiles(newFiles);
    setData('files', newFiles);
  };

  const handleDrag = (e: React.DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    if (e.type === 'dragenter' || e.type === 'dragover') {
      setDragActive(true);
    } else if (e.type === 'dragleave') {
      setDragActive(false);
    }
  };

  const handleDrop = (e: React.DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    setDragActive(false);
    
    if (e.dataTransfer.files && e.dataTransfer.files[0]) {
      const files = Array.from(e.dataTransfer.files);
      addFiles(files);
    }
  };

  const formatFileSize = (bytes: number) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  };

  const getFileIcon = (fileName: string) => {
    const extension = fileName.split('.').pop()?.toLowerCase();
    switch (extension) {
      case 'pdf': return '📄';
      case 'jpg':
      case 'jpeg':
      case 'png':
      case 'gif': return '🖼️';
      case 'doc':
      case 'docx': return '📝';
      case 'xls':
      case 'xlsx': return '📊';
      case 'ppt':
      case 'pptx': return '📋';
      default: return '📁';
    }
  };

  return (
    <DashboardLayout
      title="Upload Document"
      subtitle="Add new document to disposal management system"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Upload Document" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Header */}
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="ghost"
            size="sm"
            icon={<ArrowLeft size={16} />}
            onClick={() => router.get(route('transport.disposal.documentation.index'))}
          >
            Back to Documents
          </SAPButton>
        </div>

        <form onSubmit={handleSubmit}>
          <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
            {/* Main Form */}
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* File Upload */}
              <SAPCard title="File Upload">
                <div
                  style={{
                    border: `2px dashed ${dragActive ? '#0284c7' : '#d1d5db'}`,
                    borderRadius: 'var(--sap-border-radius)',
                    padding: 'var(--sap-space-xl)',
                    textAlign: 'center',
                    backgroundColor: dragActive ? '#f0f9ff' : '#f9fafb',
                    transition: 'all 0.2s ease',
                    cursor: 'pointer',
                    marginBottom: 'var(--sap-space-lg)'
                  }}
                  onDragEnter={handleDrag}
                  onDragLeave={handleDrag}
                  onDragOver={handleDrag}
                  onDrop={handleDrop}
                  onClick={() => document.getElementById('file-upload')?.click()}
                >
                  <Upload size={48} color={dragActive ? '#0284c7' : '#6b7280'} />
                  <div style={{ marginTop: 'var(--sap-space-md)' }}>
                    <div style={{ fontSize: '1.125rem', fontWeight: '600', color: '#111827' }}>
                      Drop files here or click to browse
                    </div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280', marginTop: '4px' }}>
                      Maximum file size: {formatFileSize(maxFileSize)}
                    </div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                      Allowed types: {allowedFileTypes.join(', ')}
                    </div>
                  </div>
                  <input
                    type="file"
                    id="file-upload"
                    multiple
                    accept={allowedFileTypes.map(type => `.${type}`).join(',')}
                    onChange={handleFileSelect}
                    style={{ display: 'none' }}
                  />
                </div>

                {/* Selected Files */}
                {selectedFiles.length > 0 && (
                  <div>
                    <div style={{ fontSize: '0.875rem', fontWeight: '600', marginBottom: 'var(--sap-space-md)' }}>
                      Selected Files ({selectedFiles.length})
                    </div>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                      {selectedFiles.map((file, index) => (
                        <div
                          key={index}
                          style={{
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'space-between',
                            padding: 'var(--sap-space-sm)',
                            backgroundColor: '#f9fafb',
                            borderRadius: 'var(--sap-border-radius)',
                            border: '1px solid #e5e7eb'
                          }}
                        >
                          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                            <span style={{ fontSize: '1.25rem' }}>{getFileIcon(file.name)}</span>
                            <div>
                              <div style={{ fontWeight: '600' }}>{file.name}</div>
                              <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                                {formatFileSize(file.size)}
                              </div>
                            </div>
                          </div>
                          <SAPButton
                            type="button"
                            variant="ghost"
                            size="sm"
                            icon={<X size={16} />}
                            onClick={() => removeFile(index)}
                          />
                        </div>
                      ))}
                    </div>
                  </div>
                )}
              </SAPCard>

              {/* Document Information */}
              <SAPCard title="Document Information">
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPInput
                    label="Document Title"
                    value={data.title}
                    onChange={(e) => setData('title', e.target.value)}
                    error={errors.title}
                    required
                    placeholder="Enter document title"
                  />

                  <SAPSelect
                    label="Document Type"
                    value={data.document_type}
                    onChange={(e) => setData('document_type', e.target.value)}
                    error={errors.document_type}
                    required
                    options={[
                      { value: '', label: 'Select Document Type' },
                      ...Object.entries(documentTypes).map(([key, label]) => ({ value: key, label }))
                    ]}
                  />

                  <SAPSelect
                    label="Category"
                    value={data.category}
                    onChange={(e) => setData('category', e.target.value)}
                    error={errors.category}
                    required
                    options={[
                      { value: '', label: 'Select Category' },
                      ...Object.entries(categories).map(([key, label]) => ({ value: key, label }))
                    ]}
                  />

                  <SAPInput
                    type="date"
                    label="Expiry Date (Optional)"
                    value={data.expiry_date}
                    onChange={(e) => setData('expiry_date', e.target.value)}
                    error={errors.expiry_date}
                  />
                </div>

                <SAPTextarea
                  label="Description"
                  value={data.description}
                  onChange={(e) => setData('description', e.target.value)}
                  error={errors.description}
                  placeholder="Describe the document content and purpose..."
                  rows={3}
                />

                <SAPInput
                  label="Tags (comma-separated)"
                  value={data.tags}
                  onChange={(e) => setData('tags', e.target.value)}
                  error={errors.tags}
                  placeholder="disposal, compliance, inspection, certificate"
                />
              </SAPCard>

              {/* Associations */}
              <SAPCard title="Document Associations">
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPSelect
                    label="Related Vehicle (Optional)"
                    value={data.vehicle_id}
                    onChange={(e) => setData('vehicle_id', e.target.value)}
                    error={errors.vehicle_id}
                    options={[
                      { value: '', label: 'No specific vehicle' },
                      ...vehicles.map(vehicle => ({
                        value: vehicle.id.toString(),
                        label: `${vehicle.registration_number} - ${vehicle.make_model} (${vehicle.year})`
                      }))
                    ]}
                  />

                  <SAPSelect
                    label="Related Disposal Request (Optional)"
                    value={data.disposal_request_id}
                    onChange={(e) => setData('disposal_request_id', e.target.value)}
                    error={errors.disposal_request_id}
                    options={[
                      { value: '', label: 'No specific disposal request' },
                      ...disposalRequests.map(request => ({
                        value: request.id.toString(),
                        label: `#${request.id} - ${request.vehicle.registration_number} (${request.disposal_method})`
                      }))
                    ]}
                  />
                </div>
              </SAPCard>

              {/* Security Settings */}
              <SAPCard title="Security & Access">
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)' }}>
                  <input
                    type="checkbox"
                    id="is_confidential"
                    checked={data.is_confidential}
                    onChange={(e) => setData('is_confidential', e.target.checked)}
                    style={{ width: '16px', height: '16px' }}
                  />
                  <label htmlFor="is_confidential" style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                    <Shield size={16} color="#ef4444" />
                    <div>
                      <div style={{ fontWeight: '600' }}>Mark as Confidential</div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                        Restrict access to authorized personnel only
                      </div>
                    </div>
                  </label>
                </div>
              </SAPCard>
            </div>

            {/* Sidebar */}
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* Actions */}
              <SAPCard title="Actions">
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                  <SAPButton
                    type="submit"
                    loading={processing}
                    icon={<Save size={16} />}
                    disabled={selectedFiles.length === 0}
                  >
                    Upload Document{selectedFiles.length > 1 ? 's' : ''}
                  </SAPButton>
                  
                  <SAPButton
                    type="button"
                    variant="secondary"
                    onClick={() => router.get(route('transport.disposal.documentation.index'))}
                  >
                    Cancel
                  </SAPButton>
                </div>
              </SAPCard>

              {/* Upload Guidelines */}
              <SAPCard title="Upload Guidelines">
                <div style={{ fontSize: '0.875rem', color: '#6b7280', lineHeight: '1.5' }}>
                  <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                    <strong>File Requirements:</strong>
                  </div>
                  <ul style={{ paddingLeft: 'var(--sap-space-md)', margin: 0, marginBottom: 'var(--sap-space-md)' }}>
                    <li>Maximum size: {formatFileSize(maxFileSize)}</li>
                    <li>Allowed formats: {allowedFileTypes.join(', ')}</li>
                    <li>Multiple files can be uploaded at once</li>
                  </ul>
                  
                  <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                    <strong>Document Types:</strong>
                  </div>
                  <ul style={{ paddingLeft: 'var(--sap-space-md)', margin: 0, marginBottom: 'var(--sap-space-md)' }}>
                    <li><strong>Certificates:</strong> Compliance and regulatory documents</li>
                    <li><strong>Reports:</strong> Inspection and evaluation reports</li>
                    <li><strong>Forms:</strong> Official disposal forms and applications</li>
                    <li><strong>Photos:</strong> Vehicle condition and disposal evidence</li>
                  </ul>
                  
                  <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                    <strong>Best Practices:</strong>
                  </div>
                  <ul style={{ paddingLeft: 'var(--sap-space-md)', margin: 0 }}>
                    <li>Use descriptive titles and tags</li>
                    <li>Associate documents with relevant vehicles</li>
                    <li>Set expiry dates for time-sensitive documents</li>
                    <li>Mark confidential documents appropriately</li>
                  </ul>
                </div>
              </SAPCard>

              {/* File Type Reference */}
              <SAPCard title="Common Document Types">
                <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-xs)' }}>
                    <div><strong>📄 PDF:</strong> Reports, certificates, forms</div>
                    <div><strong>🖼️ Images:</strong> Vehicle photos, damage evidence</div>
                    <div><strong>📝 Word:</strong> Letters, memos, documentation</div>
                    <div><strong>📊 Excel:</strong> Inventory lists, valuations</div>
                    <div><strong>📋 PowerPoint:</strong> Presentations, summaries</div>
                  </div>
                </div>
              </SAPCard>

              {/* Security Notice */}
              {data.is_confidential && (
                <SAPCard>
                  <div style={{ 
                    display: 'flex', 
                    alignItems: 'center', 
                    gap: 'var(--sap-space-sm)',
                    padding: 'var(--sap-space-md)',
                    backgroundColor: '#fef2f2',
                    borderRadius: 'var(--sap-border-radius)',
                    border: '1px solid #fecaca'
                  }}>
                    <AlertTriangle size={20} color="#ef4444" />
                    <div>
                      <div style={{ fontSize: '0.875rem', fontWeight: '600', color: '#dc2626' }}>
                        Confidential Document
                      </div>
                      <div style={{ fontSize: '0.75rem', color: '#7f1d1d' }}>
                        Access will be restricted to authorized personnel only
                      </div>
                    </div>
                  </div>
                </SAPCard>
              )}
            </div>
          </div>
        </form>
      </div>
    </DashboardLayout>
  );
}