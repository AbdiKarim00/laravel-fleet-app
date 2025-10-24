import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { PageProps } from '@/types';
import { SAPCard, SAPButton, SAPAlert, SAPModal } from '@/components/sap';
import {
  Palette,
  Upload,
  Save,
  Eye,
  Image as ImageIcon,
  Trash2,
  CheckCircle,
  AlertTriangle,
  ChevronLeft,
  ChevronRight,
  X,
  LogOut,
  RotateCcw,
} from 'lucide-react';

interface TenantBranding {
  id: number;
  primary_logo?: string;
  secondary_logo?: string;
  favicon?: string;
  login_background?: string;
  primary_color: string;
  secondary_color: string;
  accent_color: string;
  success_color: string;
  warning_color: string;
  error_color: string;
  neutral_color: string;
  primary_font: string;
  heading_font: string;
  font_scale: number;
  default_theme: string;
  allow_theme_switching: boolean;
  custom_css?: string;
}

interface BrandingIndexProps extends PageProps {
  branding: TenantBranding;
  colorPalettes: Record<string, unknown>;
  tenant: {
    id: number;
    name: string;
    domain: string;
  };
}

export default function BrandingIndex({
  branding,

  tenant,
  flash,
}: BrandingIndexProps) {
  const [showGuidedSetup, setShowGuidedSetup] = useState(false);
  const [currentStep, setCurrentStep] = useState(0);
  const [tempColors, setTempColors] = useState({
    primary_color: branding.primary_color,
    secondary_color: branding.secondary_color,
    accent_color: branding.accent_color,
    success_color: branding.success_color,
    warning_color: branding.warning_color,
    error_color: branding.error_color,
    neutral_color: branding.neutral_color,
  });
  const [assetPreviews, setAssetPreviews] = useState<Record<string, string>>({});
  const [showAssetModal, setShowAssetModal] = useState(false);

  const { data, setData, post, processing } = useForm({
    primary_color: branding.primary_color,
    secondary_color: branding.secondary_color,
    accent_color: branding.accent_color,
    success_color: branding.success_color,
    warning_color: branding.warning_color,
    error_color: branding.error_color,
    neutral_color: branding.neutral_color,
    primary_font: branding.primary_font,
    heading_font: branding.heading_font,
    font_scale: branding.font_scale,
    default_theme: branding.default_theme,
    allow_theme_switching: branding.allow_theme_switching,
    custom_css: branding.custom_css || '',
    primary_logo: null,
    secondary_logo: null,
    favicon: null,
    login_background: null,
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    post('/admin/config/branding', {
      forceFormData: true,
    });
  };

  // Guided Setup Configuration
  const brandingSteps = [
    {
      id: 'primary',
      title: 'Primary Brand Color',
      description:
        'Choose your main brand color. This will be used for headers, primary buttons, and key interface elements.',
      colorKey: 'primary_color',
      examples: ['Navigation bars', 'Primary buttons', 'Active states', 'Brand elements'],
      suggestedColors: ['#0066cc', '#2563eb', '#7c3aed', '#059669', '#dc2626', '#ea580c'],
      tips: "Choose a color that represents your organization's identity and is easily recognizable.",
    },
    {
      id: 'secondary',
      title: 'Secondary Brand Color',
      description:
        'Select a supporting color that complements your primary color. Used for secondary actions and subtle highlights.',
      colorKey: 'secondary_color',
      examples: ['Secondary buttons', 'Hover states', 'Supporting elements', 'Subtle backgrounds'],
      suggestedColors: ['#004499', '#1d4ed8', '#6d28d9', '#047857', '#b91c1c', '#c2410c'],
      tips: 'This should harmonize with your primary color while providing good contrast for readability.',
    },
    {
      id: 'accent',
      title: 'Accent Color',
      description:
        'Pick an accent color for call-to-action elements and important highlights that need to stand out.',
      colorKey: 'accent_color',
      examples: ['Call-to-action buttons', 'Important notifications', 'Links', 'Highlights'],
      suggestedColors: ['#ff6600', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6', '#ef4444'],
      tips: 'This color should grab attention and encourage user interaction.',
    },
    {
      id: 'status',
      title: 'Status Colors',
      description: 'Configure colors for different status messages and system feedback.',
      colorKey: 'status_colors',
      examples: [
        'Success messages',
        'Warning alerts',
        'Error notifications',
        'Neutral information',
      ],
      isMultiColor: true,
      tips: 'Use universally recognized colors: green for success, yellow for warnings, red for errors.',
    },
  ];

  // Guided Setup Helper Functions
  const handleStepNext = () => {
    if (currentStep < brandingSteps.length - 1) {
      setCurrentStep(currentStep + 1);
    }
  };

  const handleStepPrev = () => {
    if (currentStep > 0) {
      setCurrentStep(currentStep - 1);
    }
  };

  const handleColorChange = (colorKey: string, value: string) => {
    setTempColors(prev => ({
      ...prev,
      [colorKey]: value,
    }));
  };

  const applyGuidedColors = () => {
    // Apply temporary colors to main form data
    Object.keys(tempColors).forEach(key => {
      setData(key as keyof typeof data, tempColors[key as keyof typeof tempColors]);
    });

    // Submit the form with new colors
    post('/admin/config/branding', {
      ...data,
      ...tempColors,
      forceFormData: true,
      onSuccess: () => {
        setShowGuidedSetup(false);
        // Show logout confirmation
        if (
          confirm(
            'Branding applied successfully! The system will now log you out to apply the new theme. Click OK to continue.'
          )
        ) {
          router.post('/logout');
        }
      },
    });
  };

  const cancelGuidedSetup = () => {
    setTempColors({
      primary_color: branding.primary_color,
      secondary_color: branding.secondary_color,
      accent_color: branding.accent_color,
      success_color: branding.success_color,
      warning_color: branding.warning_color,
      error_color: branding.error_color,
      neutral_color: branding.neutral_color,
    });
    setCurrentStep(0);
    setShowGuidedSetup(false);
  };

  const generatePreviewStyle = (colors = tempColors) => {
    return {
      '--brand-primary': colors.primary_color,
      '--brand-secondary': colors.secondary_color,
      '--brand-accent': colors.accent_color,
      '--brand-success': colors.success_color,
      '--brand-warning': colors.warning_color,
      '--brand-error': colors.error_color,
      '--brand-neutral': colors.neutral_color,
    } as React.CSSProperties;
  };

  // Asset Management Functions
  const handleFileUpload = (field: string, file: File) => {
    // Validate file
    const validation = validateAssetFile(file, field);
    if (!validation.valid) {
      alert(validation.error);
      return;
    }

    // Create preview URL
    const previewUrl = URL.createObjectURL(file);
    setAssetPreviews(prev => ({
      ...prev,
      [field]: previewUrl,
    }));

    // Set file data
    setData(field as keyof typeof data, file);
  };

  const validateAssetFile = (file: File, assetType: string) => {
    const validations = {
      primary_logo: {
        maxSize: 5 * 1024 * 1024, // 5MB
        allowedTypes: ['image/png', 'image/svg+xml', 'image/jpeg'],
        name: 'Primary Logo',
      },
      secondary_logo: {
        maxSize: 5 * 1024 * 1024,
        allowedTypes: ['image/png', 'image/svg+xml', 'image/jpeg'],
        name: 'Secondary Logo',
      },
      favicon: {
        maxSize: 1 * 1024 * 1024, // 1MB
        allowedTypes: ['image/x-icon', 'image/png'],
        name: 'Favicon',
      },
      login_background: {
        maxSize: 10 * 1024 * 1024, // 10MB
        allowedTypes: ['image/jpeg', 'image/png'],
        name: 'Login Background',
      },
    };

    const config = validations[assetType as keyof typeof validations];
    if (!config) {
      return { valid: false, error: 'Unknown asset type' };
    }

    // Check file size
    if (file.size > config.maxSize) {
      const maxSizeMB = Math.round(config.maxSize / (1024 * 1024));
      return {
        valid: false,
        error: `${config.name} file size must be less than ${maxSizeMB}MB`,
      };
    }

    // Check file type
    if (!config.allowedTypes.includes(file.type)) {
      const allowedExtensions = config.allowedTypes
        .map(type => type.split('/')[1].toUpperCase())
        .join(', ');
      return {
        valid: false,
        error: `${config.name} must be one of: ${allowedExtensions}`,
      };
    }

    return { valid: true };
  };

  const removeAsset = (field: string) => {
    setData(field as keyof typeof data, null);
    setAssetPreviews(prev => {
      const newPreviews = { ...prev };
      if (newPreviews[field]) {
        URL.revokeObjectURL(newPreviews[field]);
        delete newPreviews[field];
      }
      return newPreviews;
    });
  };

  const formatFileSize = (bytes: number) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  };

  // Asset Upload Zone Component
  const AssetUploadZone = ({
    label,
    description,
    acceptedTypes,
    maxSize,
    currentAsset,
    onUpload,
    onRemove,
  }: {
    label: string;
    description: string;
    acceptedTypes: string;
    maxSize: number;
    currentAsset?: string;
    onUpload: (file: File) => void;
    onRemove: () => void;
  }) => {
    const [isDragOver, setIsDragOver] = useState(false);
    const fileInputRef = React.useRef<HTMLInputElement>(null);

    const handleDragOver = (e: React.DragEvent) => {
      e.preventDefault();
      setIsDragOver(true);
    };

    const handleDragLeave = (e: React.DragEvent) => {
      e.preventDefault();
      setIsDragOver(false);
    };

    const handleDrop = (e: React.DragEvent) => {
      e.preventDefault();
      setIsDragOver(false);

      const files = Array.from(e.dataTransfer.files);
      if (files.length > 0) {
        onUpload(files[0]);
      }
    };

    const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
      const files = e.target.files;
      if (files && files.length > 0) {
        onUpload(files[0]);
      }
    };

    return (
      <div
        style={{
          border: `2px dashed ${isDragOver ? '#c5a830' : '#e5e7eb'}`,
          borderRadius: 'var(--sap-border-radius)',
          padding: 'var(--sap-space-md)',
          backgroundColor: isDragOver ? 'rgba(197, 168, 48, 0.05)' : 'var(--sap-background-color)',
          transition: 'all 0.2s ease',
          cursor: 'pointer',
        }}
        onDragOver={handleDragOver}
        onDragLeave={handleDragLeave}
        onDrop={handleDrop}
        onClick={() => fileInputRef.current?.click()}
      >
        <input
          ref={fileInputRef}
          type='file'
          accept={acceptedTypes}
          onChange={handleFileSelect}
          style={{ display: 'none' }}
        />

        <div style={{ textAlign: 'center' }}>
          <Upload
            size={32}
            style={{
              color: isDragOver ? '#c5a830' : '#6b7280',
              marginBottom: 'var(--sap-space-sm)',
            }}
          />

          <h5
            style={{
              fontSize: 'var(--sap-font-body)',
              fontWeight: '600',
              margin: '0 0 var(--sap-space-xs) 0',
              color: 'var(--auth-gray-900)',
            }}
          >
            {label}
          </h5>

          <p
            style={{
              fontSize: 'var(--sap-font-caption)',
              color: 'var(--auth-gray-600)',
              margin: '0 0 var(--sap-space-sm) 0',
              lineHeight: '1.4',
            }}
          >
            {description}
          </p>

          <div
            style={{
              fontSize: 'var(--sap-font-caption)',
              color: 'var(--auth-gray-500)',
            }}
          >
            Max size: {formatFileSize(maxSize)}
          </div>

          {currentAsset && (
            <div
              style={{
                marginTop: 'var(--sap-space-sm)',
                padding: 'var(--sap-space-xs)',
                backgroundColor: 'rgba(34, 197, 94, 0.1)',
                borderRadius: 'var(--sap-border-radius)',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
              }}
            >
              <span
                style={{
                  fontSize: 'var(--sap-font-caption)',
                  color: '#059669',
                  fontWeight: '500',
                }}
              >
                ✓ Asset uploaded
              </span>
              <button
                onClick={e => {
                  e.stopPropagation();
                  onRemove();
                }}
                style={{
                  background: 'none',
                  border: 'none',
                  color: '#dc2626',
                  cursor: 'pointer',
                  padding: '2px',
                  borderRadius: '2px',
                }}
              >
                <Trash2 size={14} />
              </button>
            </div>
          )}
        </div>
      </div>
    );
  };

  // Asset Preview Component
  const AssetPreview = ({
    primaryLogo,
    secondaryLogo,
    favicon,
    loginBackground,
    brandColors,
    tenantName,
  }: {
    primaryLogo?: string;
    secondaryLogo?: string;
    favicon?: string;
    loginBackground?: string;
    brandColors: typeof tempColors;
    tenantName: string;
  }) => {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
        {/* Header Preview */}
        <div
          style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: brandColors.primary_color,
            color: 'white',
            borderRadius: 'var(--sap-border-radius)',
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)',
          }}
        >
          {primaryLogo && (
            <img
              src={primaryLogo}
              alt='Primary Logo'
              style={{
                height: '32px',
                maxWidth: '120px',
                objectFit: 'contain',
              }}
            />
          )}
          <div>
            <h3
              style={{
                margin: 0,
                fontSize: 'var(--sap-font-header-4)',
                fontWeight: '600',
              }}
            >
              {tenantName}
            </h3>
            <p
              style={{
                margin: '2px 0 0 0',
                fontSize: 'var(--sap-font-caption)',
                opacity: 0.9,
              }}
            >
              Fleet Management System
            </p>
          </div>
        </div>

        {/* Logo Showcase */}
        <div
          style={{
            padding: 'var(--sap-space-md)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            backgroundColor: '#f9fafb',
          }}
        >
          <h5
            style={{
              fontSize: 'var(--sap-font-body)',
              fontWeight: '500',
              margin: '0 0 var(--sap-space-sm) 0',
              color: 'var(--auth-gray-800)',
            }}
          >
            Logo Variations
          </h5>

          <div style={{ display: 'flex', gap: 'var(--sap-space-md)', alignItems: 'center' }}>
            {primaryLogo && (
              <div style={{ textAlign: 'center' }}>
                <img
                  src={primaryLogo}
                  alt='Primary Logo'
                  style={{
                    height: '48px',
                    maxWidth: '150px',
                    objectFit: 'contain',
                    marginBottom: 'var(--sap-space-xs)',
                  }}
                />
                <div
                  style={{
                    fontSize: 'var(--sap-font-caption)',
                    color: 'var(--auth-gray-600)',
                  }}
                >
                  Primary
                </div>
              </div>
            )}

            {secondaryLogo && (
              <div style={{ textAlign: 'center' }}>
                <img
                  src={secondaryLogo}
                  alt='Secondary Logo'
                  style={{
                    height: '48px',
                    maxWidth: '150px',
                    objectFit: 'contain',
                    marginBottom: 'var(--sap-space-xs)',
                  }}
                />
                <div
                  style={{
                    fontSize: 'var(--sap-font-caption)',
                    color: 'var(--auth-gray-600)',
                  }}
                >
                  Secondary
                </div>
              </div>
            )}

            {favicon && (
              <div style={{ textAlign: 'center' }}>
                <img
                  src={favicon}
                  alt='Favicon'
                  style={{
                    height: '32px',
                    width: '32px',
                    objectFit: 'contain',
                    marginBottom: 'var(--sap-space-xs)',
                  }}
                />
                <div
                  style={{
                    fontSize: 'var(--sap-font-caption)',
                    color: 'var(--auth-gray-600)',
                  }}
                >
                  Favicon
                </div>
              </div>
            )}
          </div>
        </div>

        {/* Login Background Preview */}
        {loginBackground && (
          <div
            style={{
              height: '120px',
              backgroundImage: `url(${loginBackground})`,
              backgroundSize: 'cover',
              backgroundPosition: 'center',
              borderRadius: 'var(--sap-border-radius)',
              border: '1px solid var(--sap-border-color)',
              position: 'relative',
              overflow: 'hidden',
            }}
          >
            <div
              style={{
                position: 'absolute',
                bottom: 'var(--sap-space-xs)',
                left: 'var(--sap-space-xs)',
                backgroundColor: 'rgba(0,0,0,0.7)',
                color: 'white',
                padding: '4px 8px',
                borderRadius: '4px',
                fontSize: 'var(--sap-font-caption)',
              }}
            >
              Login Background Preview
            </div>
          </div>
        )}

        {/* Empty State */}
        {!primaryLogo && !secondaryLogo && !favicon && !loginBackground && (
          <div
            style={{
              textAlign: 'center',
              padding: 'var(--sap-space-xl)',
              color: 'var(--auth-gray-500)',
            }}
          >
            <ImageIcon size={48} style={{ marginBottom: 'var(--sap-space-sm)' }} />
            <p style={{ margin: 0, fontSize: 'var(--sap-font-body)' }}>
              Upload assets to see preview
            </p>
          </div>
        )}
      </div>
    );
  };

  // Asset Preview Card Component (Compact version for main page)
  const AssetPreviewCard = ({
    primaryLogo,
    secondaryLogo,
    favicon,
    loginBackground,
    brandColors,
    tenantName,
    onManageAssets,
  }: {
    primaryLogo?: string;
    secondaryLogo?: string;
    favicon?: string;
    loginBackground?: string;
    brandColors: typeof tempColors;
    tenantName: string;
    onManageAssets: () => void;
  }) => {
    const hasAssets = primaryLogo || secondaryLogo || favicon || loginBackground;
    const assetCount = [primaryLogo, secondaryLogo, favicon, loginBackground].filter(
      Boolean
    ).length;

    if (!hasAssets) {
      // Empty state for new tenants
      return (
        <div
          style={{
            textAlign: 'center',
            padding: 'var(--sap-space-xl)',
            backgroundColor: 'rgba(11, 93, 76, 0.03)',
            border: '2px dashed rgba(11, 93, 76, 0.2)',
            borderRadius: 'var(--sap-border-radius)',
          }}
        >
          <ImageIcon
            size={48}
            style={{
              color: '#6b7280',
              marginBottom: 'var(--sap-space-md)',
            }}
          />
          <h4
            style={{
              fontSize: 'var(--sap-font-header-4)',
              fontWeight: '600',
              margin: '0 0 var(--sap-space-sm) 0',
              color: 'var(--auth-gray-900)',
            }}
          >
            No Brand Assets Yet
          </h4>
          <p
            style={{
              fontSize: 'var(--sap-font-body)',
              color: 'var(--auth-gray-600)',
              margin: '0 0 var(--sap-space-lg) 0',
              lineHeight: '1.5',
            }}
          >
            Upload your logos, favicon, and background images to complete your brand identity.
          </p>
          <SAPButton variant='primary' onClick={onManageAssets} icon={<Upload size={16} />}>
            Upload Your First Asset
          </SAPButton>
        </div>
      );
    }

    return (
      <div>
        {/* Asset Summary */}
        <div
          style={{
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            marginBottom: 'var(--sap-space-lg)',
            padding: 'var(--sap-space-md)',
            backgroundColor: 'rgba(34, 197, 94, 0.05)',
            border: '1px solid rgba(34, 197, 94, 0.2)',
            borderRadius: 'var(--sap-border-radius)',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            <CheckCircle size={20} style={{ color: '#059669' }} />
            <span
              style={{
                fontSize: 'var(--sap-font-body)',
                fontWeight: '500',
                color: '#059669',
              }}
            >
              {assetCount} Brand Asset{assetCount !== 1 ? 's' : ''} Configured
            </span>
          </div>
          <SAPButton
            variant='secondary'
            onClick={onManageAssets}
            icon={<Eye size={16} />}
            size='sm'
          >
            View All
          </SAPButton>
        </div>

        {/* Compact Asset Grid */}
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(120px, 1fr))',
            gap: 'var(--sap-space-md)',
          }}
        >
          {primaryLogo && (
            <div
              style={{
                textAlign: 'center',
                padding: 'var(--sap-space-md)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                backgroundColor: 'var(--sap-background-color)',
              }}
            >
              <img
                src={primaryLogo}
                alt='Primary Logo'
                style={{
                  height: '40px',
                  maxWidth: '100px',
                  objectFit: 'contain',
                  marginBottom: 'var(--sap-space-xs)',
                }}
              />
              <div
                style={{
                  fontSize: 'var(--sap-font-caption)',
                  color: 'var(--auth-gray-600)',
                  fontWeight: '500',
                }}
              >
                Primary Logo
              </div>
            </div>
          )}

          {secondaryLogo && (
            <div
              style={{
                textAlign: 'center',
                padding: 'var(--sap-space-md)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                backgroundColor: 'var(--sap-background-color)',
              }}
            >
              <img
                src={secondaryLogo}
                alt='Secondary Logo'
                style={{
                  height: '40px',
                  maxWidth: '100px',
                  objectFit: 'contain',
                  marginBottom: 'var(--sap-space-xs)',
                }}
              />
              <div
                style={{
                  fontSize: 'var(--sap-font-caption)',
                  color: 'var(--auth-gray-600)',
                  fontWeight: '500',
                }}
              >
                Secondary Logo
              </div>
            </div>
          )}

          {favicon && (
            <div
              style={{
                textAlign: 'center',
                padding: 'var(--sap-space-md)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                backgroundColor: 'var(--sap-background-color)',
              }}
            >
              <img
                src={favicon}
                alt='Favicon'
                style={{
                  height: '32px',
                  width: '32px',
                  objectFit: 'contain',
                  marginBottom: 'var(--sap-space-xs)',
                }}
              />
              <div
                style={{
                  fontSize: 'var(--sap-font-caption)',
                  color: 'var(--auth-gray-600)',
                  fontWeight: '500',
                }}
              >
                Favicon
              </div>
            </div>
          )}

          {loginBackground && (
            <div
              style={{
                textAlign: 'center',
                padding: 'var(--sap-space-md)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                backgroundColor: 'var(--sap-background-color)',
              }}
            >
              <div
                style={{
                  height: '40px',
                  width: '60px',
                  margin: '0 auto var(--sap-space-xs)',
                  backgroundImage: `url(${loginBackground})`,
                  backgroundSize: 'cover',
                  backgroundPosition: 'center',
                  borderRadius: '4px',
                  border: '1px solid var(--sap-border-color)',
                }}
              />
              <div
                style={{
                  fontSize: 'var(--sap-font-caption)',
                  color: 'var(--auth-gray-600)',
                  fontWeight: '500',
                }}
              >
                Login Background
              </div>
            </div>
          )}
        </div>

        {/* Header Preview with Current Assets */}
        <div
          style={{
            marginTop: 'var(--sap-space-lg)',
            padding: 'var(--sap-space-md)',
            backgroundColor: brandColors.primary_color,
            color: 'white',
            borderRadius: 'var(--sap-border-radius)',
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-sm)',
          }}
        >
          {primaryLogo && (
            <img
              src={primaryLogo}
              alt='Primary Logo'
              style={{
                height: '28px',
                maxWidth: '100px',
                objectFit: 'contain',
              }}
            />
          )}
          <div>
            <h4
              style={{
                margin: 0,
                fontSize: 'var(--sap-font-header-4)',
                fontWeight: '600',
              }}
            >
              {tenantName}
            </h4>
            <p
              style={{
                margin: '2px 0 0 0',
                fontSize: 'var(--sap-font-caption)',
                opacity: 0.9,
              }}
            >
              Live Preview
            </p>
          </div>
        </div>
      </div>
    );
  };

  return (
    <DashboardLayout
      title='Branding Settings'
      subtitle={`Customize the look and feel for ${tenant.name}`}
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Configuration', href: '/admin/config' },
        { label: 'Branding' },
      ]}
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant='secondary'
            onClick={() => setShowGuidedSetup(true)}
            icon={<Palette size={16} />}
          >
            Guided Setup
          </SAPButton>
          <SAPButton
            variant='primary'
            onClick={handleSubmit}
            disabled={processing}
            icon={<Save size={16} />}
          >
            Save Changes
          </SAPButton>
        </div>
      }
    >
      <Head title='Branding Configuration - Admin' />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Success/Error Messages */}
        {(flash?.success || flash?.error) && (
          <SAPAlert
            variant={flash?.success ? 'success' : 'error'}
            title={flash?.success ? 'Success' : 'Error'}
            icon={flash?.success ? <CheckCircle size={16} /> : <AlertTriangle size={16} />}
          >
            {flash?.success || flash?.error}
          </SAPAlert>
        )}

        {/* Colors & Themes Card */}
        <SAPCard title='Colors & Themes' subtitle='Configure your brand colors and visual theme'>
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))',
              gap: 'var(--sap-space-md)',
            }}
          >
            {[
              { key: 'primary_color', label: 'Primary Color', description: 'Main brand color' },
              {
                key: 'secondary_color',
                label: 'Secondary Color',
                description: 'Supporting brand color',
              },
              {
                key: 'accent_color',
                label: 'Accent Color',
                description: 'Highlight and call-to-action color',
              },
            ].map(color => (
              <div
                key={color.key}
                style={{
                  padding: 'var(--sap-space-md)',
                  border: '1px solid var(--sap-border-color)',
                  borderRadius: 'var(--sap-border-radius)',
                  backgroundColor: 'var(--sap-background-color)',
                }}
              >
                <label
                  style={{
                    display: 'block',
                    marginBottom: 'var(--sap-space-xs)',
                    fontSize: 'var(--sap-font-caption)',
                    fontWeight: '500',
                    color: 'var(--auth-gray-800)',
                  }}
                >
                  {color.label}
                </label>
                <p
                  style={{
                    fontSize: 'var(--sap-font-caption)',
                    color: 'var(--auth-gray-600)',
                    marginBottom: 'var(--sap-space-sm)',
                  }}
                >
                  {color.description}
                </p>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
                  <input
                    type='color'
                    value={data[color.key as keyof typeof data] as string}
                    onChange={e => setData(color.key as keyof typeof data, e.target.value)}
                    style={{
                      width: '40px',
                      height: '40px',
                      border: 'none',
                      borderRadius: 'var(--sap-border-radius)',
                      cursor: 'pointer',
                    }}
                  />
                  <input
                    type='text'
                    value={data[color.key as keyof typeof data] as string}
                    onChange={e => setData(color.key as keyof typeof data, e.target.value)}
                    style={{
                      flex: 1,
                      padding: 'var(--sap-space-sm)',
                      border: '1px solid var(--sap-border-color)',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-body)',
                      backgroundColor: 'var(--sap-background-color)',
                      color: 'var(--auth-gray-900)',
                    }}
                  />
                </div>
              </div>
            ))}
          </div>
        </SAPCard>

        {/* Logos & Assets Preview Card */}
        <SAPCard
          title='Logos & Assets'
          subtitle='Current brand assets and visual identity'
          actions={
            <SAPButton
              variant='primary'
              onClick={() => setShowAssetModal(true)}
              icon={<Upload size={16} />}
            >
              Manage Assets
            </SAPButton>
          }
        >
          <AssetPreviewCard
            primaryLogo={branding.primary_logo}
            secondaryLogo={branding.secondary_logo}
            favicon={branding.favicon}
            loginBackground={branding.login_background}
            brandColors={tempColors}
            tenantName={tenant.name}
            onManageAssets={() => setShowAssetModal(true)}
          />
        </SAPCard>

        {/* Guided Setup Modal */}
        <SAPModal
          isOpen={showGuidedSetup}
          onClose={cancelGuidedSetup}
          title='Guided Brand Setup'
          subtitle={`Step ${currentStep + 1} of ${brandingSteps.length}: ${brandingSteps[currentStep]?.title}`}
          size='xl'
          variant='default'
          icon={<Palette size={20} />}
          loading={processing}
          closeOnOverlayClick={!processing}
          closeOnEscape={!processing}
          actions={
            <div
              style={{
                display: 'flex',
                gap: 'var(--sap-space-sm)',
                width: '100%',
                justifyContent: 'space-between',
              }}
            >
              <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
                <SAPButton
                  variant='secondary'
                  onClick={cancelGuidedSetup}
                  disabled={processing}
                  icon={<X size={16} />}
                >
                  Cancel
                </SAPButton>
                <SAPButton
                  variant='secondary'
                  onClick={() => {
                    setTempColors({
                      primary_color: branding.primary_color,
                      secondary_color: branding.secondary_color,
                      accent_color: branding.accent_color,
                      success_color: branding.success_color,
                      warning_color: branding.warning_color,
                      error_color: branding.error_color,
                      neutral_color: branding.neutral_color,
                    });
                  }}
                  disabled={processing}
                  icon={<RotateCcw size={16} />}
                >
                  Reset
                </SAPButton>
              </div>

              <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
                {currentStep > 0 && (
                  <SAPButton
                    variant='secondary'
                    onClick={handleStepPrev}
                    disabled={processing}
                    icon={<ChevronLeft size={16} />}
                  >
                    Previous
                  </SAPButton>
                )}

                {currentStep < brandingSteps.length - 1 ? (
                  <SAPButton
                    variant='primary'
                    onClick={handleStepNext}
                    disabled={processing}
                    icon={<ChevronRight size={16} />}
                  >
                    Next Step
                  </SAPButton>
                ) : (
                  <SAPButton
                    variant='primary'
                    onClick={applyGuidedColors}
                    disabled={processing}
                    icon={<LogOut size={16} />}
                  >
                    Apply & Logout
                  </SAPButton>
                )}
              </div>
            </div>
          }
        >
          <div>
            {/* Progress Bar */}
            <div
              style={{
                display: 'flex',
                alignItems: 'center',
                marginBottom: 'var(--sap-space-xl)',
                padding: '0 var(--sap-space-md)',
              }}
            >
              {brandingSteps.map((step, index) => (
                <React.Fragment key={step.id}>
                  <div
                    style={{
                      display: 'flex',
                      flexDirection: 'column',
                      alignItems: 'center',
                      flex: 1,
                    }}
                  >
                    <div
                      style={{
                        width: '40px',
                        height: '40px',
                        borderRadius: '50%',
                        backgroundColor:
                          index < currentStep
                            ? '#c5a830' // Gold for completed steps
                            : index === currentStep
                              ? '#f5d547' // Light gold for current step
                              : '#e5e7eb', // Gray for future steps
                        color:
                          index < currentStep
                            ? 'white' // White text on dark gold
                            : index === currentStep
                              ? '#1f2937' // Dark text on light gold for contrast
                              : '#6b7280', // Gray text on gray background
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        fontSize: 'var(--sap-font-body)',
                        fontWeight: '600',
                        marginBottom: 'var(--sap-space-xs)',
                        transition: 'all 0.3s ease',
                        border: index === currentStep ? '2px solid #c5a830' : 'none',
                      }}
                    >
                      {index < currentStep ? <CheckCircle size={20} /> : index + 1}
                    </div>
                    <span
                      style={{
                        fontSize: 'var(--sap-font-caption)',
                        color:
                          index < currentStep
                            ? '#c5a830' // Gold for completed
                            : index === currentStep
                              ? '#1f2937' // Dark for current (better contrast)
                              : '#6b7280', // Gray for future
                        fontWeight: index === currentStep ? '600' : '400',
                        textAlign: 'center',
                      }}
                    >
                      {step.title}
                    </span>
                  </div>
                  {index < brandingSteps.length - 1 && (
                    <div
                      style={{
                        flex: 1,
                        height: '3px',
                        backgroundColor: index < currentStep ? '#c5a830' : '#e5e7eb', // Gold line for completed, gray for future
                        margin: '0 var(--sap-space-sm)',
                        alignSelf: 'flex-start',
                        marginTop: '20px',
                        transition: 'all 0.3s ease',
                        borderRadius: '2px',
                      }}
                    />
                  )}
                </React.Fragment>
              ))}
            </div>

            {/* Step Content */}
            {brandingSteps[currentStep] && (
              <div style={{ padding: '0 var(--sap-space-md)' }}>
                <div
                  style={{
                    backgroundColor: 'rgba(11, 93, 76, 0.03)',
                    border: '1px solid rgba(11, 93, 76, 0.1)',
                    borderRadius: 'var(--sap-border-radius)',
                    padding: 'var(--sap-space-lg)',
                    marginBottom: 'var(--sap-space-lg)',
                  }}
                >
                  <h3
                    style={{
                      fontSize: 'var(--sap-font-header-3)',
                      fontWeight: '600',
                      margin: '0 0 var(--sap-space-sm) 0',
                      color: 'var(--auth-gray-900)',
                    }}
                  >
                    {brandingSteps[currentStep].title}
                  </h3>
                  <p
                    style={{
                      fontSize: 'var(--sap-font-body)',
                      color: 'var(--auth-gray-600)',
                      margin: '0 0 var(--sap-space-md) 0',
                      lineHeight: '1.6',
                    }}
                  >
                    {brandingSteps[currentStep].description}
                  </p>
                  <div
                    style={{
                      backgroundColor: 'rgba(245, 158, 11, 0.1)',
                      border: '1px solid rgba(245, 158, 11, 0.2)',
                      borderRadius: 'var(--sap-border-radius)',
                      padding: 'var(--sap-space-md)',
                      display: 'flex',
                      alignItems: 'flex-start',
                      gap: 'var(--sap-space-sm)',
                    }}
                  >
                    <AlertTriangle
                      size={16}
                      style={{ color: '#f59e0b', marginTop: '2px', flexShrink: 0 }}
                    />
                    <span
                      style={{
                        fontSize: 'var(--sap-font-caption)',
                        color: '#92400e',
                        fontStyle: 'italic',
                      }}
                    >
                      {brandingSteps[currentStep].tips}
                    </span>
                  </div>
                </div>

                <div
                  style={{
                    display: 'grid',
                    gridTemplateColumns: '1fr 1fr',
                    gap: 'var(--sap-space-lg)',
                  }}
                >
                  {/* Color Selection Panel */}
                  <div>
                    {!brandingSteps[currentStep].isMultiColor ? (
                      /* Single Color Step */
                      <div>
                        <h4
                          style={{
                            fontSize: 'var(--sap-font-header-4)',
                            fontWeight: '600',
                            margin: '0 0 var(--sap-space-md) 0',
                            color: 'var(--auth-gray-900)',
                          }}
                        >
                          Choose Your Color
                        </h4>

                        {/* Current Color Display */}
                        <div
                          style={{
                            padding: 'var(--sap-space-lg)',
                            border: '1px solid var(--sap-border-color)',
                            borderRadius: 'var(--sap-border-radius)',
                            backgroundColor: 'var(--sap-background-color)',
                            marginBottom: 'var(--sap-space-md)',
                          }}
                        >
                          <div
                            style={{
                              display: 'flex',
                              alignItems: 'center',
                              gap: 'var(--sap-space-md)',
                            }}
                          >
                            <input
                              type='color'
                              value={
                                tempColors[
                                  brandingSteps[currentStep].colorKey as keyof typeof tempColors
                                ]
                              }
                              onChange={e =>
                                handleColorChange(
                                  brandingSteps[currentStep].colorKey,
                                  e.target.value
                                )
                              }
                              style={{
                                width: '80px',
                                height: '80px',
                                border: 'none',
                                borderRadius: 'var(--sap-border-radius)',
                                cursor: 'pointer',
                              }}
                            />
                            <div style={{ flex: 1 }}>
                              <label
                                style={{
                                  display: 'block',
                                  fontSize: 'var(--sap-font-caption)',
                                  fontWeight: '500',
                                  color: 'var(--auth-gray-800)',
                                  marginBottom: 'var(--sap-space-xs)',
                                }}
                              >
                                Hex Color Code
                              </label>
                              <input
                                type='text'
                                value={
                                  tempColors[
                                    brandingSteps[currentStep].colorKey as keyof typeof tempColors
                                  ]
                                }
                                onChange={e =>
                                  handleColorChange(
                                    brandingSteps[currentStep].colorKey,
                                    e.target.value
                                  )
                                }
                                style={{
                                  width: '100%',
                                  padding: 'var(--sap-space-sm)',
                                  border: '2px solid #c5a830',
                                  borderRadius: 'var(--sap-border-radius)',
                                  fontSize: 'var(--sap-font-body)',
                                  backgroundColor: 'var(--sap-background-color)',
                                  color: 'var(--auth-gray-900)',
                                  fontFamily: 'monospace',
                                  outline: 'none',
                                  transition: 'border-color 0.2s ease',
                                }}
                                onFocus={e => {
                                  e.target.style.borderColor = '#f5d547';
                                  e.target.style.boxShadow = '0 0 0 3px rgba(245, 213, 71, 0.2)';
                                }}
                                onBlur={e => {
                                  e.target.style.borderColor = '#c5a830';
                                  e.target.style.boxShadow = 'none';
                                }}
                              />
                            </div>
                          </div>
                        </div>

                        {/* Suggested Colors */}
                        <div>
                          <h5
                            style={{
                              fontSize: 'var(--sap-font-body)',
                              fontWeight: '500',
                              margin: '0 0 var(--sap-space-sm) 0',
                              color: 'var(--auth-gray-800)',
                            }}
                          >
                            Suggested Colors
                          </h5>
                          <div
                            style={{
                              display: 'grid',
                              gridTemplateColumns: 'repeat(3, 1fr)',
                              gap: 'var(--sap-space-sm)',
                            }}
                          >
                            {brandingSteps[currentStep].suggestedColors?.map(color => (
                              <button
                                key={color}
                                onClick={() =>
                                  handleColorChange(brandingSteps[currentStep].colorKey, color)
                                }
                                style={{
                                  width: '100%',
                                  height: '60px',
                                  backgroundColor: color,
                                  border:
                                    tempColors[
                                      brandingSteps[currentStep].colorKey as keyof typeof tempColors
                                    ] === color
                                      ? '3px solid var(--auth-gray-900)'
                                      : '1px solid var(--sap-border-color)',
                                  borderRadius: 'var(--sap-border-radius)',
                                  cursor: 'pointer',
                                  transition: 'all 0.2s ease',
                                  position: 'relative',
                                  overflow: 'hidden',
                                }}
                                title={color}
                                onMouseEnter={e => {
                                  if (
                                    tempColors[
                                      brandingSteps[currentStep].colorKey as keyof typeof tempColors
                                    ] !== color
                                  ) {
                                    e.currentTarget.style.transform = 'scale(1.05)';
                                  }
                                }}
                                onMouseLeave={e => {
                                  e.currentTarget.style.transform = 'scale(1)';
                                }}
                              >
                                <span
                                  style={{
                                    position: 'absolute',
                                    bottom: '4px',
                                    left: '50%',
                                    transform: 'translateX(-50%)',
                                    fontSize: '10px',
                                    color: 'white',
                                    backgroundColor: 'rgba(0,0,0,0.7)',
                                    padding: '2px 6px',
                                    borderRadius: '3px',
                                    fontFamily: 'monospace',
                                  }}
                                >
                                  {color}
                                </span>
                              </button>
                            ))}
                          </div>
                        </div>
                      </div>
                    ) : (
                      /* Multi-Color Status Step */
                      <div>
                        <h4
                          style={{
                            fontSize: 'var(--sap-font-header-4)',
                            fontWeight: '600',
                            margin: '0 0 var(--sap-space-md) 0',
                            color: 'var(--auth-gray-900)',
                          }}
                        >
                          Configure Status Colors
                        </h4>

                        <div
                          style={{
                            display: 'flex',
                            flexDirection: 'column',
                            gap: 'var(--sap-space-md)',
                          }}
                        >
                          {[
                            {
                              key: 'success_color',
                              label: 'Success Color',
                              description: 'Used for success messages and confirmations',
                              defaultColor: '#28a745',
                            },
                            {
                              key: 'warning_color',
                              label: 'Warning Color',
                              description: 'Used for warning alerts and cautions',
                              defaultColor: '#ffc107',
                            },
                            {
                              key: 'error_color',
                              label: 'Error Color',
                              description: 'Used for error messages and validation',
                              defaultColor: '#dc3545',
                            },
                            {
                              key: 'neutral_color',
                              label: 'Neutral Color',
                              description: 'Used for neutral information and text',
                              defaultColor: '#6c757d',
                            },
                          ].map(statusColor => (
                            <div
                              key={statusColor.key}
                              style={{
                                padding: 'var(--sap-space-md)',
                                border: '1px solid var(--sap-border-color)',
                                borderRadius: 'var(--sap-border-radius)',
                                backgroundColor: 'var(--sap-background-color)',
                              }}
                            >
                              <div
                                style={{
                                  display: 'flex',
                                  alignItems: 'center',
                                  gap: 'var(--sap-space-sm)',
                                  marginBottom: 'var(--sap-space-xs)',
                                }}
                              >
                                <input
                                  type='color'
                                  value={tempColors[statusColor.key as keyof typeof tempColors]}
                                  onChange={e => handleColorChange(statusColor.key, e.target.value)}
                                  style={{
                                    width: '40px',
                                    height: '40px',
                                    border: 'none',
                                    borderRadius: 'var(--sap-border-radius)',
                                    cursor: 'pointer',
                                  }}
                                />
                                <div style={{ flex: 1 }}>
                                  <label
                                    style={{
                                      display: 'block',
                                      fontSize: 'var(--sap-font-body)',
                                      fontWeight: '500',
                                      color: 'var(--auth-gray-800)',
                                    }}
                                  >
                                    {statusColor.label}
                                  </label>
                                  <p
                                    style={{
                                      fontSize: 'var(--sap-font-caption)',
                                      color: 'var(--auth-gray-600)',
                                      margin: 0,
                                    }}
                                  >
                                    {statusColor.description}
                                  </p>
                                </div>
                                <button
                                  onClick={() =>
                                    handleColorChange(statusColor.key, statusColor.defaultColor)
                                  }
                                  style={{
                                    padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                                    border: '2px solid #c5a830',
                                    borderRadius: 'var(--sap-border-radius)',
                                    backgroundColor: 'var(--sap-background-color)',
                                    color: '#c5a830',
                                    cursor: 'pointer',
                                    fontSize: 'var(--sap-font-caption)',
                                    fontWeight: '500',
                                    transition: 'all 0.2s ease',
                                    minWidth: '60px',
                                  }}
                                  onMouseEnter={e => {
                                    e.currentTarget.style.backgroundColor = '#c5a830';
                                    e.currentTarget.style.color = 'white';
                                  }}
                                  onMouseLeave={e => {
                                    e.currentTarget.style.backgroundColor =
                                      'var(--sap-background-color)';
                                    e.currentTarget.style.color = '#c5a830';
                                  }}
                                >
                                  Default
                                </button>
                              </div>
                              <input
                                type='text'
                                value={tempColors[statusColor.key as keyof typeof tempColors]}
                                onChange={e => handleColorChange(statusColor.key, e.target.value)}
                                style={{
                                  width: '100%',
                                  padding: 'var(--sap-space-xs)',
                                  border: '2px solid #c5a830',
                                  borderRadius: 'var(--sap-border-radius)',
                                  fontSize: 'var(--sap-font-caption)',
                                  backgroundColor: 'var(--sap-background-color)',
                                  color: 'var(--auth-gray-900)',
                                  fontFamily: 'monospace',
                                  outline: 'none',
                                  transition: 'border-color 0.2s ease',
                                }}
                                onFocus={e => {
                                  e.target.style.borderColor = '#f5d547';
                                  e.target.style.boxShadow = '0 0 0 3px rgba(245, 213, 71, 0.2)';
                                }}
                                onBlur={e => {
                                  e.target.style.borderColor = '#c5a830';
                                  e.target.style.boxShadow = 'none';
                                }}
                              />
                            </div>
                          ))}
                        </div>
                      </div>
                    )}

                    {/* Usage Examples */}
                    <div style={{ marginTop: 'var(--sap-space-lg)' }}>
                      <h5
                        style={{
                          fontSize: 'var(--sap-font-body)',
                          fontWeight: '500',
                          margin: '0 0 var(--sap-space-sm) 0',
                          color: 'var(--auth-gray-800)',
                        }}
                      >
                        This color will be used for:
                      </h5>
                      <ul
                        style={{
                          margin: 0,
                          paddingLeft: 'var(--sap-space-lg)',
                          color: 'var(--auth-gray-600)',
                          fontSize: 'var(--sap-font-body)',
                        }}
                      >
                        {brandingSteps[currentStep].examples.map((example, index) => (
                          <li key={index} style={{ marginBottom: 'var(--sap-space-xs)' }}>
                            {example}
                          </li>
                        ))}
                      </ul>
                    </div>
                  </div>

                  {/* Live Preview Panel */}
                  <div>
                    <h4
                      style={{
                        fontSize: 'var(--sap-font-header-4)',
                        fontWeight: '600',
                        margin: '0 0 var(--sap-space-md) 0',
                        color: 'var(--auth-gray-900)',
                      }}
                    >
                      Live Preview
                    </h4>

                    <div
                      style={{
                        ...generatePreviewStyle(),
                        padding: 'var(--sap-space-lg)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        backgroundColor: 'var(--sap-background-color)',
                      }}
                    >
                      {/* Header Preview */}
                      <div
                        style={{
                          padding: 'var(--sap-space-md)',
                          backgroundColor: 'var(--brand-primary)',
                          color: 'white',
                          borderRadius: 'var(--sap-border-radius)',
                          marginBottom: 'var(--sap-space-md)',
                        }}
                      >
                        <h3
                          style={{
                            margin: 0,
                            fontSize: 'var(--sap-font-header-4)',
                            fontWeight: '600',
                          }}
                        >
                          {tenant.name}
                        </h3>
                        <p
                          style={{
                            margin: 'var(--sap-space-xs) 0 0 0',
                            fontSize: 'var(--sap-font-body)',
                            opacity: 0.9,
                          }}
                        >
                          Fleet Management System
                        </p>
                      </div>

                      {/* Button Examples */}
                      <div
                        style={{
                          display: 'flex',
                          gap: 'var(--sap-space-sm)',
                          flexWrap: 'wrap',
                          marginBottom: 'var(--sap-space-md)',
                        }}
                      >
                        <div
                          style={{
                            padding: 'var(--sap-space-sm) var(--sap-space-md)',
                            backgroundColor: 'var(--brand-primary)',
                            color: 'white',
                            borderRadius: 'var(--sap-border-radius)',
                            fontSize: 'var(--sap-font-body)',
                            fontWeight: '500',
                          }}
                        >
                          Primary Button
                        </div>
                        <div
                          style={{
                            padding: 'var(--sap-space-sm) var(--sap-space-md)',
                            backgroundColor: 'var(--brand-secondary)',
                            color: 'white',
                            borderRadius: 'var(--sap-border-radius)',
                            fontSize: 'var(--sap-font-body)',
                          }}
                        >
                          Secondary
                        </div>
                        <div
                          style={{
                            padding: 'var(--sap-space-sm) var(--sap-space-md)',
                            backgroundColor: 'var(--brand-accent)',
                            color: 'white',
                            borderRadius: 'var(--sap-border-radius)',
                            fontSize: 'var(--sap-font-body)',
                          }}
                        >
                          Accent
                        </div>
                      </div>

                      {/* Status Examples (only show on status step or final steps) */}
                      {(brandingSteps[currentStep].isMultiColor || currentStep >= 3) && (
                        <div
                          style={{
                            display: 'flex',
                            gap: 'var(--sap-space-sm)',
                            flexWrap: 'wrap',
                          }}
                        >
                          <div
                            style={{
                              padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                              backgroundColor: 'var(--brand-success)',
                              color: 'white',
                              borderRadius: 'var(--sap-border-radius)',
                              fontSize: 'var(--sap-font-caption)',
                            }}
                          >
                            Success
                          </div>
                          <div
                            style={{
                              padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                              backgroundColor: 'var(--brand-warning)',
                              color: 'white',
                              borderRadius: 'var(--sap-border-radius)',
                              fontSize: 'var(--sap-font-caption)',
                            }}
                          >
                            Warning
                          </div>
                          <div
                            style={{
                              padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                              backgroundColor: 'var(--brand-error)',
                              color: 'white',
                              borderRadius: 'var(--sap-border-radius)',
                              fontSize: 'var(--sap-font-caption)',
                            }}
                          >
                            Error
                          </div>
                          <div
                            style={{
                              padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                              backgroundColor: 'var(--brand-neutral)',
                              color: 'white',
                              borderRadius: 'var(--sap-border-radius)',
                              fontSize: 'var(--sap-font-caption)',
                            }}
                          >
                            Neutral
                          </div>
                        </div>
                      )}
                    </div>
                  </div>
                </div>
              </div>
            )}
          </div>
        </SAPModal>

        {/* Asset Management Modal */}
        <SAPModal
          isOpen={showAssetModal}
          onClose={() => setShowAssetModal(false)}
          title='Asset Management'
          subtitle='Upload and manage your brand assets'
          size='xl'
          variant='default'
          icon={<Upload size={20} />}
          actions={
            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
              <SAPButton
                variant='secondary'
                onClick={() => setShowAssetModal(false)}
                icon={<X size={16} />}
              >
                Close
              </SAPButton>
              <SAPButton
                variant='primary'
                onClick={handleSubmit}
                disabled={processing}
                icon={<Save size={16} />}
              >
                Save Assets
              </SAPButton>
            </div>
          }
        >
          <div
            style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-lg)' }}
          >
            {/* Asset Upload Section */}
            <div>
              <h4
                style={{
                  fontSize: 'var(--sap-font-header-4)',
                  fontWeight: '600',
                  margin: '0 0 var(--sap-space-md) 0',
                  color: 'var(--auth-gray-900)',
                }}
              >
                Upload Assets
              </h4>

              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                {/* Primary Logo Upload */}
                <AssetUploadZone
                  label='Primary Logo'
                  description='Main logo for headers and branding (PNG, SVG recommended)'
                  acceptedTypes='image/png,image/svg+xml,image/jpeg'
                  maxSize={5 * 1024 * 1024} // 5MB
                  currentAsset={branding.primary_logo}
                  onUpload={file => handleFileUpload('primary_logo', file)}
                  onRemove={() => removeAsset('primary_logo')}
                />

                {/* Secondary Logo Upload */}
                <AssetUploadZone
                  label='Secondary Logo'
                  description='Alternative logo for different contexts (optional)'
                  acceptedTypes='image/png,image/svg+xml,image/jpeg'
                  maxSize={5 * 1024 * 1024}
                  currentAsset={branding.secondary_logo}
                  onUpload={file => handleFileUpload('secondary_logo', file)}
                  onRemove={() => removeAsset('secondary_logo')}
                />

                {/* Favicon Upload */}
                <AssetUploadZone
                  label='Favicon'
                  description='Browser tab icon (16x16 or 32x32 pixels, ICO/PNG)'
                  acceptedTypes='image/x-icon,image/png'
                  maxSize={1 * 1024 * 1024} // 1MB
                  currentAsset={branding.favicon}
                  onUpload={file => handleFileUpload('favicon', file)}
                  onRemove={() => removeAsset('favicon')}
                />

                {/* Login Background Upload */}
                <AssetUploadZone
                  label='Login Background'
                  description='Background image for login screen (JPG, PNG)'
                  acceptedTypes='image/jpeg,image/png'
                  maxSize={10 * 1024 * 1024} // 10MB
                  currentAsset={branding.login_background}
                  onUpload={file => handleFileUpload('login_background', file)}
                  onRemove={() => removeAsset('login_background')}
                />
              </div>
            </div>

            {/* Asset Preview Section */}
            <div>
              <h4
                style={{
                  fontSize: 'var(--sap-font-header-4)',
                  fontWeight: '600',
                  margin: '0 0 var(--sap-space-md) 0',
                  color: 'var(--auth-gray-900)',
                }}
              >
                Asset Preview
              </h4>

              <div
                style={{
                  padding: 'var(--sap-space-lg)',
                  border: '1px solid var(--sap-border-color)',
                  borderRadius: 'var(--sap-border-radius)',
                  backgroundColor: 'var(--sap-background-color)',
                  minHeight: '400px',
                }}
              >
                <AssetPreview
                  primaryLogo={assetPreviews.primary_logo || branding.primary_logo}
                  secondaryLogo={assetPreviews.secondary_logo || branding.secondary_logo}
                  favicon={assetPreviews.favicon || branding.favicon}
                  loginBackground={assetPreviews.login_background || branding.login_background}
                  brandColors={tempColors}
                  tenantName={tenant.name}
                />
              </div>
            </div>
          </div>
        </SAPModal>
      </div>
    </DashboardLayout>
  );
}
