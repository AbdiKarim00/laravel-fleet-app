import React, { useState } from 'react';
import { Head, useForm, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { SAPCard, SAPButton, SAPInput, SAPSelect, SAPTextarea } from '@/components/sap';
import { PageProps } from '@/types';
import { ArrowLeft, Save, Upload, X } from 'lucide-react';

interface Vehicle {
  id: number;
  registration_number: string;
  make_model: string;
  year: number;
  current_mileage: number;
  asset_condition: string;
}

interface CreateEvaluationProps extends PageProps {
  vehicles: Vehicle[];
  evaluationTypes: Record<string, string>;
  recommendations: Record<string, string>;
}

export default function CreateEvaluation({
  auth,
  vehicles,
  evaluationTypes,
  recommendations,
}: CreateEvaluationProps) {
  const [selectedFiles, setSelectedFiles] = useState<File[]>([]);
  
  const { data, setData, post, processing, errors } = useForm({
    vehicle_id: '',
    evaluation_type: '',
    evaluation_date: new Date().toISOString().split('T')[0],
    recommendation: '',
    condition_score: '',
    estimated_repair_cost: '',
    notes: '',
    inspection_photos: [] as File[],
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    
    const formData = new FormData();
    Object.entries(data).forEach(([key, value]) => {
      if (key === 'inspection_photos') {
        selectedFiles.forEach((file, index) => {
          formData.append(`inspection_photos[${index}]`, file);
        });
      } else {
        formData.append(key, value as string);
      }
    });

    post(route('transport.disposal.evaluation.store'), {
      data: formData,
      forceFormData: true,
    });
  };

  const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = Array.from(e.target.files || []);
    setSelectedFiles(prev => [...prev, ...files]);
    setData('inspection_photos', [...selectedFiles, ...files]);
  };

  const removeFile = (index: number) => {
    const newFiles = selectedFiles.filter((_, i) => i !== index);
    setSelectedFiles(newFiles);
    setData('inspection_photos', newFiles);
  };

  const selectedVehicle = vehicles.find(v => v.id === parseInt(data.vehicle_id));

  return (
    <DashboardLayout
      title="New Disposal Evaluation"
      subtitle="Create vehicle disposal evaluation and recommendation"
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
    >
      <Head title="New Disposal Evaluation" />

      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        {/* Header */}
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-md)' }}>
          <SAPButton
            variant="ghost"
            size="sm"
            icon={<ArrowLeft size={16} />}
            onClick={() => router.get(route('transport.disposal.evaluation.index'))}
          >
            Back to Evaluations
          </SAPButton>
        </div>

        <form onSubmit={handleSubmit}>
          <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-lg)' }}>
            {/* Main Form */}
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* Basic Information */}
              <SAPCard title="Basic Information">
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                  <SAPSelect
                    label="Vehicle"
                    value={data.vehicle_id}
                    onChange={(e) => setData('vehicle_id', e.target.value)}
                    error={errors.vehicle_id}
                    required
                    options={[
                      { value: '', label: 'Select Vehicle' },
                      ...vehicles.map(vehicle => ({
                        value: vehicle.id.toString(),
                        label: `${vehicle.registration_number} - ${vehicle.make_model} (${vehicle.year})`
                      }))
                    ]}
                  />
                  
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

              {/* Photo Upload */}
              <SAPCard title="Inspection Photos">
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
                      Upload Photos
                    </SAPButton>
                  </label>
                </div>

                {selectedFiles.length > 0 && (
                  <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(120px, 1fr))', gap: 'var(--sap-space-md)' }}>
                    {selectedFiles.map((file, index) => (
                      <div key={index} style={{ position: 'relative' }}>
                        <img
                          src={URL.createObjectURL(file)}
                          alt={`Inspection ${index + 1}`}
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
                          onClick={() => removeFile(index)}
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
              </SAPCard>
            </div>

            {/* Sidebar */}
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
              {/* Vehicle Details */}
              {selectedVehicle && (
                <SAPCard title="Vehicle Details">
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Registration</div>
                      <div style={{ fontWeight: '600' }}>{selectedVehicle.registration_number}</div>
                    </div>
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Make & Model</div>
                      <div>{selectedVehicle.make_model}</div>
                    </div>
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Year</div>
                      <div>{selectedVehicle.year}</div>
                    </div>
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Current Mileage</div>
                      <div>{selectedVehicle.current_mileage?.toLocaleString()} km</div>
                    </div>
                    <div>
                      <div style={{ fontSize: '0.875rem', color: '#6b7280' }}>Current Condition</div>
                      <div>{selectedVehicle.asset_condition}</div>
                    </div>
                  </div>
                </SAPCard>
              )}

              {/* Actions */}
              <SAPCard title="Actions">
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                  <SAPButton
                    type="submit"
                    loading={processing}
                    icon={<Save size={16} />}
                  >
                    Save Evaluation
                  </SAPButton>
                  
                  <SAPButton
                    type="button"
                    variant="secondary"
                    onClick={() => router.get(route('transport.disposal.evaluation.index'))}
                  >
                    Cancel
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
            </div>
          </div>
        </form>
      </div>
    </DashboardLayout>
  );
}