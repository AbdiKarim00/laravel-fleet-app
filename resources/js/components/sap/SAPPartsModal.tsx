import React, { useState, useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import {
  SAPButton,
  SAPInput,
  SAPSelect,
  SAPCard
} from '@/components/sap';
import {
  X,
  Plus,
  Trash2,
  Package,
  Save,
  SkipForward
} from 'lucide-react';

interface Part {
  id?: number;
  part_name: string;
  part_number: string;
  quantity: number;
  unit_cost: number;
  total_cost: number;
  supplier: string;
  warranty_period: string;
}

interface SAPPartsModalProps {
  isOpen: boolean;
  onClose: () => void;
  maintenanceId: number;
  maintenanceType: string;
  onPartsAdded?: (parts: Part[]) => void;
}

// Smart suggestions based on maintenance type
const getPartsSuggestions = (maintenanceType: string): Partial<Part>[] => {
  const suggestions: Record<string, Partial<Part>[]> = {
    oil_change: [
      { part_name: 'Engine Oil Filter', part_number: '', quantity: 1, unit_cost: 800, supplier: '', warranty_period: '6 months' },
      { part_name: 'Engine Oil (5L)', part_number: '', quantity: 1, unit_cost: 3500, supplier: '', warranty_period: '3 months' },
      { part_name: 'Drain Plug Gasket', part_number: '', quantity: 1, unit_cost: 150, supplier: '', warranty_period: '1 month' }
    ],
    tire_replacement: [
      { part_name: 'Tire (Front)', part_number: '', quantity: 2, unit_cost: 8000, supplier: '', warranty_period: '12 months' },
      { part_name: 'Tire (Rear)', part_number: '', quantity: 2, unit_cost: 9000, supplier: '', warranty_period: '12 months' },
      { part_name: 'Valve Stem', part_number: '', quantity: 4, unit_cost: 200, supplier: '', warranty_period: '6 months' }
    ],
    brake_service: [
      { part_name: 'Brake Pads (Front)', part_number: '', quantity: 1, unit_cost: 4500, supplier: '', warranty_period: '12 months' },
      { part_name: 'Brake Pads (Rear)', part_number: '', quantity: 1, unit_cost: 4000, supplier: '', warranty_period: '12 months' },
      { part_name: 'Brake Fluid', part_number: '', quantity: 1, unit_cost: 800, supplier: '', warranty_period: '6 months' }
    ],
    engine_repair: [
      { part_name: 'Spark Plugs', part_number: '', quantity: 4, unit_cost: 600, supplier: '', warranty_period: '12 months' },
      { part_name: 'Air Filter', part_number: '', quantity: 1, unit_cost: 1200, supplier: '', warranty_period: '6 months' },
      { part_name: 'Fuel Filter', part_number: '', quantity: 1, unit_cost: 1500, supplier: '', warranty_period: '6 months' }
    ],
    transmission_service: [
      { part_name: 'Transmission Fluid', part_number: '', quantity: 1, unit_cost: 2500, supplier: '', warranty_period: '12 months' },
      { part_name: 'Transmission Filter', part_number: '', quantity: 1, unit_cost: 3000, supplier: '', warranty_period: '12 months' }
    ]
  };

  return suggestions[maintenanceType] || [];
};

// Check if maintenance type requires parts
export const requiresParts = (maintenanceType: string): boolean => {
  const partsRequiredTypes = [
    'oil_change',
    'tire_replacement', 
    'brake_service',
    'engine_repair',
    'transmission_service',
    'electrical_repair',
    'air_conditioning',
    'suspension_repair',
    'emergency_repair'
  ];
  
  return partsRequiredTypes.includes(maintenanceType);
};

export default function SAPPartsModal({
  isOpen,
  onClose,
  maintenanceId,
  maintenanceType,
  onPartsAdded
}: SAPPartsModalProps) {
  const [parts, setParts] = useState<Part[]>([]);
  const [showSuggestions, setShowSuggestions] = useState(true);

  const { post, processing } = useForm();

  // Initialize with suggestions when modal opens
  useEffect(() => {
    if (isOpen && parts.length === 0) {
      const suggestions = getPartsSuggestions(maintenanceType);
      if (suggestions.length > 0) {
        const initialParts = suggestions.map((suggestion, index) => ({
          id: undefined,
          part_name: suggestion.part_name || '',
          part_number: suggestion.part_number || '',
          quantity: suggestion.quantity || 1,
          unit_cost: suggestion.unit_cost || 0,
          total_cost: (suggestion.quantity || 1) * (suggestion.unit_cost || 0),
          supplier: suggestion.supplier || '',
          warranty_period: suggestion.warranty_period || '6 months'
        }));
        setParts(initialParts);
      }
    }
  }, [isOpen, maintenanceType]);

  const addNewPart = () => {
    const newPart: Part = {
      part_name: '',
      part_number: '',
      quantity: 1,
      unit_cost: 0,
      total_cost: 0,
      supplier: '',
      warranty_period: '6 months'
    };
    setParts([...parts, newPart]);
    setShowSuggestions(false);
  };

  const updatePart = (index: number, field: keyof Part, value: string | number) => {
    const updatedParts = [...parts];
    updatedParts[index] = { ...updatedParts[index], [field]: value };
    
    // Auto-calculate total cost when quantity or unit cost changes
    if (field === 'quantity' || field === 'unit_cost') {
      updatedParts[index].total_cost = updatedParts[index].quantity * updatedParts[index].unit_cost;
    }
    
    setParts(updatedParts);
  };

  const removePart = (index: number) => {
    setParts(parts.filter((_, i) => i !== index));
  };

  const handleSave = () => {
    const validParts = parts.filter(part => part.part_name.trim() !== '');
    
    if (validParts.length === 0) {
      handleSkip();
      return;
    }

    post(`/transport/maintenance/${maintenanceId}/parts`, {
      data: { parts: validParts },
      onSuccess: () => {
        onPartsAdded?.(validParts);
        onClose();
      }
    });
  };

  const handleSkip = () => {
    onClose();
  };

  const useSuggestions = () => {
    // Parts are already loaded from suggestions in useEffect
    setShowSuggestions(false);
  };

  const clearAll = () => {
    setParts([]);
    setShowSuggestions(true);
  };

  if (!isOpen) return null;

  return (
    <div style={{
      position: 'fixed',
      top: 0,
      left: 0,
      right: 0,
      bottom: 0,
      backgroundColor: 'rgba(0, 0, 0, 0.5)',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      zIndex: 1000,
      padding: 'var(--sap-space-md)'
    }}>
      <div style={{
        backgroundColor: 'white',
        borderRadius: 'var(--sap-border-radius-large)',
        width: '100%',
        maxWidth: '800px',
        maxHeight: '90vh',
        overflow: 'hidden',
        boxShadow: '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04)'
      }}>
        {/* Header */}
        <div style={{
          padding: 'var(--sap-space-lg)',
          borderBottom: '1px solid var(--sap-border-color)',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between'
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
            <Package size={24} style={{ color: 'var(--brand-primary)' }} />
            <div>
              <h2 style={{ 
                margin: 0, 
                fontSize: 'var(--sap-font-header-3)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-900)'
              }}>
                Parts Management
              </h2>
              <p style={{ 
                margin: 0, 
                fontSize: 'var(--sap-font-body)',
                color: 'var(--auth-gray-600)'
              }}>
                Add parts and materials for this maintenance
              </p>
            </div>
          </div>
          <SAPButton
            variant="ghost"
            onClick={onClose}
            icon={<X size={20} />}
          />
        </div>

        {/* Content */}
        <div style={{
          padding: 'var(--sap-space-lg)',
          maxHeight: 'calc(90vh - 200px)',
          overflowY: 'auto'
        }}>
          {/* Suggestions Banner */}
          {showSuggestions && getPartsSuggestions(maintenanceType).length > 0 && (
            <SAPCard
              title="Smart Suggestions"
              subtitle={`Common parts for ${maintenanceType.replace('_', ' ')} maintenance`}
            >
              <div style={{ display: 'flex', gap: 'var(--sap-space-md)' }}>
                <SAPButton
                  variant="primary"
                  onClick={useSuggestions}
                  icon={<Package size={16} />}
                >
                  Use Suggested Parts
                </SAPButton>
                <SAPButton
                  variant="secondary"
                  onClick={() => setShowSuggestions(false)}
                >
                  Start from Scratch
                </SAPButton>
              </div>
            </SAPCard>
          )}

          {/* Parts List */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
            {parts.map((part, index) => (
              <SAPCard key={index}>
                <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
                  {/* Part Name and Number */}
                  <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr auto', gap: 'var(--sap-space-md)', alignItems: 'end' }}>
                    <SAPInput
                      label="Part Name"
                      value={part.part_name}
                      onChange={(e) => updatePart(index, 'part_name', e.target.value)}
                      placeholder="Enter part name"
                      required
                    />
                    <SAPInput
                      label="Part Number"
                      value={part.part_number}
                      onChange={(e) => updatePart(index, 'part_number', e.target.value)}
                      placeholder="Optional"
                    />
                    <SAPButton
                      variant="ghost"
                      onClick={() => removePart(index)}
                      icon={<Trash2 size={16} />}
                      style={{ color: 'var(--sap-color-danger)' }}
                    />
                  </div>

                  {/* Quantity and Cost */}
                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: 'var(--sap-space-md)' }}>
                    <SAPInput
                      label="Quantity"
                      type="number"
                      min="1"
                      value={part.quantity}
                      onChange={(e) => updatePart(index, 'quantity', parseInt(e.target.value) || 1)}
                    />
                    <SAPInput
                      label="Unit Cost (KES)"
                      type="number"
                      min="0"
                      step="0.01"
                      value={part.unit_cost}
                      onChange={(e) => updatePart(index, 'unit_cost', parseFloat(e.target.value) || 0)}
                    />
                    <SAPInput
                      label="Total Cost (KES)"
                      type="number"
                      value={part.total_cost}
                      disabled
                      style={{ backgroundColor: 'var(--sap-background-1)' }}
                    />
                  </div>

                  {/* Supplier and Warranty */}
                  <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-md)' }}>
                    <SAPInput
                      label="Supplier"
                      value={part.supplier}
                      onChange={(e) => updatePart(index, 'supplier', e.target.value)}
                      placeholder="Supplier name"
                    />
                    <SAPSelect
                      label="Warranty Period"
                      value={part.warranty_period}
                      onChange={(value) => updatePart(index, 'warranty_period', value)}
                      options={[
                        { value: '1 month', label: '1 Month' },
                        { value: '3 months', label: '3 Months' },
                        { value: '6 months', label: '6 Months' },
                        { value: '12 months', label: '12 Months' },
                        { value: '24 months', label: '24 Months' }
                      ]}
                    />
                  </div>
                </div>
              </SAPCard>
            ))}

            {/* Add Part Button */}
            <SAPButton
              variant="secondary"
              onClick={addNewPart}
              icon={<Plus size={16} />}
              style={{ alignSelf: 'flex-start' }}
            >
              Add Another Part
            </SAPButton>

            {parts.length > 0 && (
              <div style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'var(--sap-background-1)',
                borderRadius: 'var(--sap-border-radius)',
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center'
              }}>
                <span style={{ fontWeight: 'var(--auth-font-semibold)' }}>
                  Total Parts Cost:
                </span>
                <span style={{ 
                  fontSize: 'var(--sap-font-header-4)',
                  fontWeight: 'var(--auth-font-semibold)',
                  color: 'var(--brand-primary)'
                }}>
                  KES {parts.reduce((sum, part) => sum + part.total_cost, 0).toLocaleString()}
                </span>
              </div>
            )}
          </div>
        </div>

        {/* Footer */}
        <div style={{
          padding: 'var(--sap-space-lg)',
          borderTop: '1px solid var(--sap-border-color)',
          display: 'flex',
          gap: 'var(--sap-space-md)',
          justifyContent: 'flex-end'
        }}>
          <SAPButton
            variant="secondary"
            onClick={handleSkip}
            icon={<SkipForward size={16} />}
            disabled={processing}
          >
            Skip for Now
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={handleSave}
            icon={<Save size={16} />}
            disabled={processing}
            loading={processing}
          >
            Save Parts ({parts.filter(p => p.part_name.trim()).length})
          </SAPButton>
        </div>
      </div>
    </div>
  );
}