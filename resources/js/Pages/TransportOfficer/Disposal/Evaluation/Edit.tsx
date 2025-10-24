import React, { useState } from 'react';
import { Head, useForm, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPTextarea } from '@/components/sap';
import { PageProps } from '@/types';
import { ArrowLeft, Save, Upload, X, AlertTriangle } from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  year: number;
  current_mileage: number;
  asset_condition: string;
  purchase_date: string;
  book_value: number;
}

interface DisposalEvaluation {
  id: number;
  vehicle: Vehicle;
  evaluator: {
    id: number;
    name: string;
    email: string;
  };
  evaluation_date: string;
  evaluation_type: string;
  recommendation: string;
  condition_score: number;
  estimated_repair_cost?: number;
  notes?: string;
  status: string;
  inspection_photos: Array<{
    id: number;
    file_path: string;
    file_name: string;
    file_size: number;
  }>;
}

interface EditEvaluationProps extends PageProps {
  evaluation: DisposalEvaluation;
  evaluationTypes: Record<string, string>;
  recommendations: Record<string, string>;
  canEdit: boolean;
}

export default function EditEvaluation({
  auth,
  evaluation,
  evaluationTypes,
  recommendations,
  canEdit,
}: EditEvaluationProps) {
  const [selectedFiles, setSelectedFiles] = useState<File[]>([]);
  const [photosToDelete, setPhotosToDelete] = useState<number[]>([]);
  
  const { data, setData, put, processing, errors } = useForm({
    evaluation_type: evaluation.evaluation_type,
    evaluation_date: evaluation.evaluation_date,
    recommendation: evaluation.recommendation,
    condition_score: evaluation.condition_score.toString(),
    estimated_repair_cost: evaluation.estimated_repair_cost?.toString() || '',
    notes: evaluation.notes || '',
    new_photos: [] as File[],
    delete_photos: [] as number[],
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    if (!canEdit) {
      alert('You do not have permission to edit this evaluation.');
      return;
    }

    const formData = new FormData();
    
    // Add form fields
    Object.entries(data).forEach(([key, value]) => {
      if (key === 'new_photos') {
        selectedFiles.forEach((file, index) => {
          formData.append(`new_photos[${index}]`, file);
        });
      } else if (key === 'delete_photos') {
        photosToDelete.forEach((photoId, index) => {
          formData.append(`delete_photos[${index}]`, photoId.toString());
        });
      } else {
        formData.append(key, value as string);
      }
    });

    // Add method spoofing for PUT request
    formData.append('_method', 'PUT');

    router.post(route('transport.disposal.evaluation.update', evaluation.id), formData, {
      forceFormData: true,
    });
  };

  const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = Array.from(e.target.files || []);
    setSelectedFiles(prev => [...prev, ...files]);
    setData('new_photos', [...selectedFiles, ...files]);
  };

  const removeNewFile = (index: number) => {
    const newFiles = selectedFiles.filter((_, i) => i !== index);
    setSelectedFiles(newFiles);
    setData('new_photos', newFiles);
  };

  const markPhotoForDeletion = (photoId: number) => {
    const newPhotosToDelete = [...photosToDelete, photoId];
    setPhotosToDelete(newPhotosToDelete);
    setData('delete_photos', newPhotosToDelete);
  };

  const unmarkPhotoForDeletion = (photoId: number) => {
    const newPhotosToDelete = photosToDelete.filter(id => id !== photoId);
    setPhotosToDelete(newPhotosToDelete);
    setData('delete_photos', newPhotosToDelete);
  };

  if (!canEdit) {
    return (
      <DashboardLayout
        title="Edit Disposal Evaluation"
        subtitle="Modify evaluation details and assessment"
        navigationConfig={transportNavigationConfig}
        dashboardType="transport"
        basePath="/transport"
      >
        <Head title="Edit Disposal Evaluation" />
        
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
          <SAPCard>
            <div style={{ 
              display: 'flex', 
              alignItems: 'center', 
              gap: 'var(--sap-space-md)',
              padding: 'var(--sap-space-lg)',
              textAlign: 'center'
            }}>
              <AlertTriangle size={48} color="#ef4444" />
              <div>
                <h2 style={{ fontSize: '1.5rem', fontWeight: '700', color: '#111827', margin: 0 }}>
                  Access Denied
                </h2>
                <p style={{ color: '#6b7280', margin: '8px 0 0 0' }}>
                  You do not have permission to edit this evaluation.
                </p>
                <div style={{ marginTop: 'var(--sap-space-md)' }}>
                  <SAPButton
                    variant="secondary"
                    onClick={() => router.get(route('transport.disposal.evaluation.show', evaluation.id))}
                  >
                    View Evaluation
                  </SAPButton>
                </div>
              </div>
            </div>
          </SAPCard>
        </div>
      </DashboardLayout>
    );
  }

  return (
    <DashboardLayout
      title="Edit Disposal Evaluation"
      subtitle="Modify evaluation details and assessment"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="Edit Disposal Evaluation" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Header */}
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="ghost"
            size="sm"
            icon={<ArrowLeft size={16} />}
            onClick={() => router.get(route('transport.disposal.evaluation.show', evaluation.id))}
          >
            Back to Evaluation
          </SAPButton>
          
          <div>
            <h1 style={{ fontSize: '1.5rem', fontWeight: '700', margin: 0 }}>
              Edit Evaluation #{evaluation.id}
            </h1>
            <div style={{ fontSize: '0.875rem', color: '#6b7280', marginTop: '4px' }}>
              {evaluation.vehicle.registration_number} - {evaluation.vehicle.make_model}
            </div>
          </div>
        </div>

        <form onSubmit={handleSubmit}>
          <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
            {/* Main Form */}
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* Basic Information */}
              <SAPCard title="Basic Information">
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPSelect
                    label="Evaluation Type"
                    value={data.evaluation_type}
                    onChange={(e) => setData('evaluation_type', e.target.value)}
                    error={errors.evaluation_type}
                    required
                    options={[
                      { value: '', label: 'Select Type' },
                      ...Object.entries(evaluationTypes).map(([key, label]) => ({ value: key, label }))
                    ]}
                  />

                  <SAPInput
                    type="date"
                    label="Evaluation Date"
                    value={data.evaluation_date}
                    onChange={(e) => setData('evaluation_date', e.target.value)}
                    error={errors.evaluation_date}
                    required
                  />

                  <SAPSelect
                    label="Recommendation"
                    value={data.recommendation}
                    onChange={(e) => setData('recommendation', e.target.value)}
                    error={errors.recommendation}
                    required
                    options={[
                      { value: '', label: 'Select Recommendation' },
                      ...Object.entries(recommendations).map(([key, label]) => ({ value: key, label }))
                    ]}
                  />
                </div>
              </SAPCard>

              {/* Assessment Details */}
              <SAPCard title="Assessment Details">
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPInput
                    type="number"
                    label="Condition Score (1-10)"
                    value={data.condition_score}
                    onChange={(e) => setData('condition_score', e.target.value)}
                    error={errors.condition_score}
                    min="1"
                    max="10"
                    required
                    placeholder="Rate vehicle condition"
                  />

                  <SAPInput
                    type="number"
                    label="Estimated Repair Cost"
                    value={data.estimated_repair_cost}
                    onChange={(e) => setData('estimated_repair_cost', e.target.value)}
                    error={errors.estimated_repair_cost}
                    placeholder="0.00"
                    step="0.01"
                  />
                </div>

                <SAPTextarea
                  label="Inspection Notes"
                  value={data.notes}
                  onChange={(e) => setData('notes', e.target.value)}
                  error={errors.notes}
                  placeholder="Detailed inspection findings, defects, and recommendations..."
                  rows={4}
                />
              </SAPCard>

              {/* Photo Management */}
              <SAPCard title="Inspection Photos">
                {/* Existing Photos */}
                {evaluation.inspection_photos.length > 0 && (
                  <div style={{ marginBottom: 'var(--sap-space-lg)' }}>
                    <div style={{ fontSize: '0.875rem', fontWeight: '600', marginBottom: 'var(--sap-space-md)' }}>
                      Current Photos
                    </div>
                    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(120px, 1fr))', gap: 'var(--sap-space-md)' }}>
                      {evaluation.inspection_photos.map((photo) => (
                        <div key={photo.id} style={{ position: 'relative' }}>
                          <img
                            src={`/storage/${photo.file_path}`}
                            alt={photo.file_name}
                            style={{
                              width: '100%',
                              height: '80px',
                              objectFit: 'cover',
                              borderRadius: 'var(--sap-border-radius)',
                              border: '1px solid #e5e7eb',
                              opacity: photosToDelete.includes(photo.id) ? 0.5 : 1,
                              filter: photosToDelete.includes(photo.id) ? 'grayscale(100%)' : 'none'
                            }}
                          />
                          {photosToDelete.includes(photo.id) ? (
                            <button
                              type="button"
                              onClick={() => unmarkPhotoForDeletion(photo.id)}
                              style={{
                                position: 'absolute',
                                top: '-8px',
                                right: '-8px',
                                background: '#10b981',
                                color: 'white',
                                border: 'none',
                                borderRadius: '50%',
                                width: '20px',
                                height: '20px',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                cursor: 'pointer',
                                fontSize: '12px'
                              }}
                              title="Restore photo"
                            >
                              ↶
                            </button>
                          ) : (
                            <button
                              type="button"
                              onClick={() => markPhotoForDeletion(photo.id)}
                              style={{
                                position: 'absolute',
                                top: '-8px',
                                right: '-8px',
                                background: '#ef4444',
                                color: 'white',
                                border: 'none',
                                borderRadius: '50%',
                                width: '20px',
                                height: '20px',
                                display: 'flex',
                                alignItems: 'center',
                                justifyContent: 'center',
                                cursor: 'pointer'
                              }}
                              title="Mark for deletion"
                            >
                              <X size={12} />
                            </button>
                          )}
                        </div>
                      ))}
                    </div>
                  </div>
                )}

                {/* New Photo Upload */}
                <div>
                  <div style={{ fontSize: '0.875rem', fontWeight: '600', marginBottom: 'var(--sap-space-md)' }}>
                    Add New Photos
                  </div>
                  <div style={{ marginBottom: 'var(--sap-space-md)' }}>
                    <input
                      type="file"
                      id="photo-upload"
                      multiple
                      accept="image/*"
                      onChange={handleFileSelect}
                      style={{ display: 'none' }}
                    />
                    <label htmlFor="photo-upload">
                      <SAPButton
                        type="button"
                        variant="secondary"
                        icon={<Upload size={16} />}
                        onClick={() => document.getElementById('photo-upload')?.click()}
                      >
                        Upload New Photos
                      </SAPButton>
                    </label>
                  </div>

                  {selectedFiles.length > 0 && (
                    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(120px, 1fr))', gap: 'var(--sap-space-md)' }}>
                      {selectedFiles.map((file, index) => (
                        <div key={index} style={{ position: 'relative' }}>
                          <img
                            src={URL.createObjectURL(file)}
                            alt={`New photo ${index + 1}`}
                            style={{
                              width: '100%',
                              height: '80px',
                              objectFit: 'cover',
                              borderRadius: 'var(--sap-border-radius)',
                              border: '1px solid #e5e7eb'
                            }}
                          />
                          <button
                            type="button"
                            onClick={() => removeNewFile(index)}
                            style={{
                              position: 'absolute',
                              top: '-8px',
                              right: '-8px',
                              background: '#ef4444',
                              color: 'white',
                              border: 'none',
                              borderRadius: '50%',
                              width: '20px',
                              height: '20px',
                              display: 'flex',
                              alignItems: 'center',
                              justifyContent: 'center',
                              cursor: 'pointer'
                            }}
                          >
                            <X size={12} />
                          </button>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              </SAPCard>
            </div>

            {/* Sidebar */}
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* Vehicle Details */}
              <SAPCard title="Vehicle Details">
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Registration</div>
                    <div style={{ fontWeight: '600' }}>{evaluation.vehicle.registration_number}</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Make & Model</div>
                    <div>{evaluation.vehicle.make_model}</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Year</div>
                    <div>{evaluation.vehicle.year}</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Current Mileage</div>
                    <div>{evaluation.vehicle.current_mileage?.toLocaleString()} km</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Current Condition</div>
                    <div>{evaluation.vehicle.asset_condition}</div>
                  </div>
                  <div>
                    <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Book Value</div>
                    <div style={{ fontWeight: '600', color: '#059669' }}>
                      ${evaluation.vehicle.book_value?.toLocaleString()}
                    </div>
                  </div>
                </div>
              </SAPCard>

              {/* Actions */}
              <SAPCard title="Actions">
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                  <SAPButton
                    type="submit"
                    loading={processing}
                    icon={<Save size={16} />}
                  >
                    Update Evaluation
                  </SAPButton>
                  
                  <SAPButton
                    type="button"
                    variant="secondary"
                    onClick={() => router.get(route('transport.disposal.evaluation.show', evaluation.id))}
                  >
                    Cancel Changes
                  </SAPButton>
                </div>
              </SAPCard>

              {/* Guidelines */}
              <SAPCard title="Evaluation Guidelines">
                <div style={{ fontSize: '0.875rem', color: '#6b7280', lineHeight: '1.5' }}>
                  <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                    <strong>Condition Score:</strong>
                  </div>
                  <ul style={{ paddingLeft: 'var(--sap-space-md)', margin: 0 }}>
                    <li>8-10: Excellent condition</li>
                    <li>6-7: Good condition</li>
                    <li>4-5: Fair condition</li>
                    <li>1-3: Poor condition</li>
                  </ul>
                  
                  <div style={{ marginTop: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-sm)' }}>
                    <strong>Recommendations:</strong>
                  </div>
                  <ul style={{ paddingLeft: 'var(--sap-space-md)', margin: 0 }}>
                    <li><strong>Continue:</strong> Vehicle serviceable</li>
                    <li><strong>Repair:</strong> Needs maintenance</li>
                    <li><strong>Dispose:</strong> End of useful life</li>
                  </ul>
                </div>
              </SAPCard>

              {/* Changes Summary */}
              {(photosToDelete.length > 0 || selectedFiles.length > 0) && (
                <SAPCard title="Pending Changes">
                  <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>
                    {photosToDelete.length > 0 && (
                      <div style={{ marginBottom: 'var(--sap-space-sm)' }}>
                        <strong style={{ color: '#ef4444' }}>Photos to delete:</strong> {photosToDelete.length}
                      </div>
                    )}
                    {selectedFiles.length > 0 && (
                      <div>
                        <strong style={{ color: '#10b981' }}>New photos to add:</strong> {selectedFiles.length}
                      </div>
                    )}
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