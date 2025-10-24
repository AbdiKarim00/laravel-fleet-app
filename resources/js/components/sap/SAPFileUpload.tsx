import React, { useState, useRef, useCallback, DragEvent, ChangeEvent } from 'react';
import { Upload, X, FileText, Image, AlertCircle, CheckCircle } from 'lucide-react';
import SAPButton from './SAPButton';

interface FileUploadItem {
  file: File;
  id: string;
  progress: number;
  status: 'pending' | 'uploading' | 'success' | 'error';
  error?: string;
  preview?: string;
}

interface SAPFileUploadProps {
  onUpload: (files: File[]) => Promise<void>;
  acceptedTypes?: string[];
  maxSize?: number; // in MB
  multiple?: boolean;
  dragAndDrop?: boolean;
  showProgress?: boolean;
  disabled?: boolean;
  className?: string;
  label?: string;
  helperText?: string;
  error?: string;
}

const DEFAULT_ACCEPTED_TYPES = [
  'application/pdf',
  'application/msword',
  'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
  'image/jpeg',
  'image/png',
  'image/jpg',
  'application/vnd.ms-excel',
  'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
];

const FILE_TYPE_EXTENSIONS: Record<string, string[]> = {
  'application/pdf': ['.pdf'],
  'application/msword': ['.doc'],
  'application/vnd.openxmlformats-officedocument.wordprocessingml.document': ['.docx'],
  'image/jpeg': ['.jpg', '.jpeg'],
  'image/png': ['.png'],
  'application/vnd.ms-excel': ['.xls'],
  'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': ['.xlsx']
};

export default function SAPFileUpload({
  onUpload,
  acceptedTypes = DEFAULT_ACCEPTED_TYPES,
  maxSize = 10, // 10MB default
  multiple = true,
  dragAndDrop = true,
  showProgress = true,
  disabled = false,
  className = '',
  label,
  helperText,
  error
}: SAPFileUploadProps) {
  const [files, setFiles] = useState<FileUploadItem[]>([]);
  const [isDragOver, setIsDragOver] = useState(false);
  const [isUploading, setIsUploading] = useState(false);
  const fileInputRef = useRef<HTMLInputElement>(null);

  const generateFileId = () => Math.random().toString(36).substr(2, 9);

  const validateFile = (file: File): string | null => {
    // Check file type
    if (!acceptedTypes.includes(file.type)) {
      const allowedExtensions = acceptedTypes.flatMap(type => FILE_TYPE_EXTENSIONS[type] || []);
      return `File type not supported. Allowed types: ${allowedExtensions.join(', ')}`;
    }

    // Check file size
    const fileSizeMB = file.size / (1024 * 1024);
    if (fileSizeMB > maxSize) {
      return `File size exceeds ${maxSize}MB limit`;
    }

    return null;
  };

  const createFilePreview = (file: File): Promise<string | undefined> => {
    return new Promise((resolve) => {
      if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => resolve(e.target?.result as string);
        reader.onerror = () => resolve(undefined);
        reader.readAsDataURL(file);
      } else {
        resolve(undefined);
      }
    });
  };

  const processFiles = async (fileList: FileList) => {
    const newFiles: FileUploadItem[] = [];

    for (let i = 0; i < fileList.length; i++) {
      const file = fileList[i];
      const validationError = validateFile(file);
      const preview = await createFilePreview(file);

      newFiles.push({
        file,
        id: generateFileId(),
        progress: 0,
        status: validationError ? 'error' : 'pending',
        error: validationError || undefined,
        preview
      });
    }

    if (multiple) {
      setFiles(prev => [...prev, ...newFiles]);
    } else {
      setFiles(newFiles.slice(0, 1));
    }
  };

  const handleFileSelect = (e: ChangeEvent<HTMLInputElement>) => {
    const fileList = e.target.files;
    if (fileList && fileList.length > 0) {
      processFiles(fileList);
    }
    // Reset input value to allow selecting the same file again
    if (fileInputRef.current) {
      fileInputRef.current.value = '';
    }
  };

  const handleDragOver = useCallback((e: DragEvent) => {
    e.preventDefault();
    if (!disabled && dragAndDrop) {
      setIsDragOver(true);
    }
  }, [disabled, dragAndDrop]);

  const handleDragLeave = useCallback((e: DragEvent) => {
    e.preventDefault();
    setIsDragOver(false);
  }, []);

  const handleDrop = useCallback((e: DragEvent) => {
    e.preventDefault();
    setIsDragOver(false);

    if (disabled || !dragAndDrop) return;

    const fileList = e.dataTransfer.files;
    if (fileList && fileList.length > 0) {
      processFiles(fileList);
    }
  }, [disabled, dragAndDrop]);

  const removeFile = (fileId: string) => {
    setFiles(prev => prev.filter(f => f.id !== fileId));
  };

  const uploadFiles = async () => {
    const validFiles = files.filter(f => f.status === 'pending');
    if (validFiles.length === 0) return;

    setIsUploading(true);

    try {
      // Update status to uploading
      setFiles(prev => prev.map(f => 
        f.status === 'pending' ? { ...f, status: 'uploading' as const, progress: 0 } : f
      ));

      // Simulate chunked upload progress
      const progressInterval = setInterval(() => {
        setFiles(prev => prev.map(f => 
          f.status === 'uploading' ? { ...f, progress: Math.min(f.progress + 10, 90) } : f
        ));
      }, 200);

      // Call the upload handler
      await onUpload(validFiles.map(f => f.file));

      clearInterval(progressInterval);

      // Mark as successful
      setFiles(prev => prev.map(f => 
        f.status === 'uploading' ? { ...f, status: 'success' as const, progress: 100 } : f
      ));

    } catch (uploadError) {
      // Mark as failed
      setFiles(prev => prev.map(f => 
        f.status === 'uploading' ? { 
          ...f, 
          status: 'error' as const, 
          error: uploadError instanceof Error ? uploadError.message : 'Upload failed'
        } : f
      ));
    } finally {
      setIsUploading(false);
    }
  };

  const clearAllFiles = () => {
    setFiles([]);
  };

  const getFileIcon = (file: File) => {
    if (file.type.startsWith('image/')) {
      return <Image size={20} />;
    }
    return <FileText size={20} />;
  };

  const getStatusIcon = (status: FileUploadItem['status']) => {
    switch (status) {
      case 'success':
        return <CheckCircle size={16} className="text-green-600" />;
      case 'error':
        return <AlertCircle size={16} className="text-red-600" />;
      default:
        return null;
    }
  };

  const formatFileSize = (bytes: number) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  };

  const acceptAttribute = acceptedTypes.flatMap(type => FILE_TYPE_EXTENSIONS[type] || []).join(',');
  const hasValidFiles = files.some(f => f.status === 'pending');
  const hasUploadingFiles = files.some(f => f.status === 'uploading');

  return (
    <div className={`sap-file-upload ${className}`}>
      {label && (
        <label className="sap-form-label" style={{ marginBottom: 'var(--sap-space-sm)' }}>
          {label}
        </label>
      )}

      {/* Upload Area */}
      <div
        className={`sap-file-upload-area ${isDragOver ? 'drag-over' : ''} ${disabled ? 'disabled' : ''}`}
        onDragOver={handleDragOver}
        onDragLeave={handleDragLeave}
        onDrop={handleDrop}
        style={{
          border: `2px dashed ${isDragOver ? 'var(--brand-primary)' : 'var(--sap-border-color)'}`,
          borderRadius: 'var(--sap-border-radius)',
          padding: 'var(--sap-space-lg)',
          textAlign: 'center',
          backgroundColor: isDragOver ? 'rgba(11, 93, 76, 0.05)' : 'var(--sap-background-color)',
          transition: 'all 0.2s ease',
          cursor: disabled ? 'not-allowed' : 'pointer'
        }}
        onClick={() => !disabled && fileInputRef.current?.click()}
      >
        <input
          ref={fileInputRef}
          type="file"
          multiple={multiple}
          accept={acceptAttribute}
          onChange={handleFileSelect}
          disabled={disabled}
          style={{ display: 'none' }}
        />

        <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
          <Upload 
            size={32} 
            style={{ 
              color: isDragOver ? 'var(--brand-primary)' : 'var(--auth-gray-400)',
              transition: 'color 0.2s ease'
            }} 
          />
          <div>
            <div style={{ fontSize: 'var(--sap-font-body)', fontWeight: '600', color: 'var(--auth-gray-700)' }}>
              {dragAndDrop ? 'Drop files here or click to browse' : 'Click to select files'}
            </div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-500)', marginTop: 'var(--sap-space-xs)' }}>
              Max size: {maxSize}MB • Supported: PDF, DOC, DOCX, JPG, PNG, XLS, XLSX
            </div>
          </div>
        </div>
      </div>

      {helperText && !error && (
        <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)', marginTop: 'var(--sap-space-xs)' }}>
          {helperText}
        </div>
      )}

      {error && (
        <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-error)', marginTop: 'var(--sap-space-xs)' }}>
          {error}
        </div>
      )}

      {/* File List */}
      {files.length > 0 && (
        <div style={{ marginTop: 'var(--sap-space-md)' }}>
          <div style={{ 
            display: 'flex', 
            justifyContent: 'space-between', 
            alignItems: 'center',
            marginBottom: 'var(--sap-space-sm)'
          }}>
            <span style={{ fontSize: 'var(--sap-font-body)', fontWeight: '600', color: 'var(--auth-gray-700)' }}>
              Selected Files ({files.length})
            </span>
            <SAPButton
              variant="ghost"
              size="sm"
              onClick={clearAllFiles}
              disabled={isUploading}
            >
              Clear All
            </SAPButton>
          </div>

          <div style={{ 
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            backgroundColor: 'var(--sap-background-color)'
          }}>
            {files.map((fileItem) => (
              <div
                key={fileItem.id}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  padding: 'var(--sap-space-md)',
                  borderBottom: '1px solid var(--sap-border-color)',
                  gap: 'var(--sap-space-sm)'
                }}
              >
                {/* File Preview/Icon */}
                <div style={{ flexShrink: 0 }}>
                  {fileItem.preview ? (
                    <img
                      src={fileItem.preview}
                      alt="Preview"
                      style={{
                        width: '40px',
                        height: '40px',
                        objectFit: 'cover',
                        borderRadius: 'var(--sap-border-radius-small)',
                        border: '1px solid var(--sap-border-color)'
                      }}
                    />
                  ) : (
                    <div style={{
                      width: '40px',
                      height: '40px',
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'center',
                      backgroundColor: 'var(--auth-gray-100)',
                      borderRadius: 'var(--sap-border-radius-small)',
                      color: 'var(--auth-gray-600)'
                    }}>
                      {getFileIcon(fileItem.file)}
                    </div>
                  )}
                </div>

                {/* File Info */}
                <div style={{ flex: 1, minWidth: 0 }}>
                  <div style={{
                    fontSize: 'var(--sap-font-body)',
                    fontWeight: '500',
                    color: 'var(--auth-gray-900)',
                    overflow: 'hidden',
                    textOverflow: 'ellipsis',
                    whiteSpace: 'nowrap'
                  }}>
                    {fileItem.file.name}
                  </div>
                  <div style={{
                    fontSize: 'var(--sap-font-caption)',
                    color: 'var(--auth-gray-500)',
                    marginTop: '2px'
                  }}>
                    {formatFileSize(fileItem.file.size)}
                  </div>
                  {fileItem.error && (
                    <div style={{
                      fontSize: 'var(--sap-font-caption)',
                      color: 'var(--auth-error)',
                      marginTop: '2px'
                    }}>
                      {fileItem.error}
                    </div>
                  )}
                </div>

                {/* Progress Bar */}
                {showProgress && fileItem.status === 'uploading' && (
                  <div style={{ width: '100px', marginRight: 'var(--sap-space-sm)' }}>
                    <div style={{
                      width: '100%',
                      height: '4px',
                      backgroundColor: 'var(--auth-gray-200)',
                      borderRadius: '2px',
                      overflow: 'hidden'
                    }}>
                      <div
                        style={{
                          width: `${fileItem.progress}%`,
                          height: '100%',
                          backgroundColor: 'var(--brand-primary)',
                          transition: 'width 0.3s ease'
                        }}
                      />
                    </div>
                    <div style={{
                      fontSize: 'var(--sap-font-caption)',
                      color: 'var(--auth-gray-600)',
                      textAlign: 'center',
                      marginTop: '2px'
                    }}>
                      {fileItem.progress}%
                    </div>
                  </div>
                )}

                {/* Status Icon */}
                <div style={{ flexShrink: 0 }}>
                  {getStatusIcon(fileItem.status)}
                </div>

                {/* Remove Button */}
                <SAPButton
                  variant="ghost"
                  size="sm"
                  onClick={() => removeFile(fileItem.id)}
                  disabled={fileItem.status === 'uploading'}
                  style={{ padding: 'var(--sap-space-xs)' }}
                >
                  <X size={16} />
                </SAPButton>
              </div>
            ))}
          </div>

          {/* Upload Button */}
          {hasValidFiles && (
            <div style={{ marginTop: 'var(--sap-space-md)', textAlign: 'right' }}>
              <SAPButton
                variant="primary"
                onClick={uploadFiles}
                loading={isUploading}
                disabled={hasUploadingFiles}
              >
                Upload {files.filter(f => f.status === 'pending').length} File{files.filter(f => f.status === 'pending').length !== 1 ? 's' : ''}
              </SAPButton>
            </div>
          )}
        </div>
      )}
    </div>
  );
}