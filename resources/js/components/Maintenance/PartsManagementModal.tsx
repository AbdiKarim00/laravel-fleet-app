import React, { useState, useEffect } from 'react';
import { Plus, Trash2, Package, AlertCircle, Search, Zap } from 'lucide-react';
import { SAPModal } from '@/components/sap/SAPModal';
import { SAPButton } from '@/components/sap/SAPButton';
import SAPInput from '@/components/sap/SAPInput';
import { SAPAlert } from '@/components/sap/SAPAlert';
import { SAPTabs, SAPTabsList, SAPTabsTrigger, SAPTabsContent } from '@/components/sap/SAPTabsNew';
import SmartPartsSearch from './SmartPartsSearch';
import CostAnalytics from './CostAnalytics';

interface Part {
  id?: number;
  inventory_part_id?: number;
  part_name: string;
  part_number: string;
  quantity: number;
  unit_cost: number;
  total_cost: number;
  supplier: string;
  warranty_period: string;
  source_type?: 'inventory' | 'external';
  stock_quantity?: number;
  stock_status?: string;
}

interface PartsManagementModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSave: (parts: Part[]) => void;
  maintenanceType: string;
  maintenanceTitle: string;
  suggestedParts?: Part[];
  existingParts?: Part[];
}

export function PartsManagementModal({
  isOpen,
  onClose,
  onSave,
  maintenanceType,
  maintenanceTitle,
  suggestedParts = [],
  existingParts = []
}: PartsManagementModalProps) {
  const [parts, setParts] = useState<Part[]>([]);
  const [showSuggestions, setShowSuggestions] = useState(true);
  const [isSaving, setIsSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [activeTab, setActiveTab] = useState('parts');
  const [estimatedCost, setEstimatedCost] = useState<number>(0);

  // Initialize parts when modal opens
  useEffect(() => {
    if (isOpen) {
      if (existingParts.length > 0) {
        setParts(existingParts);
        setShowSuggestions(false);
      } else if (suggestedParts.length > 0) {
        setParts(suggestedParts.map(part => ({
          ...part,
          unit_cost: 0,
          total_cost: 0,
          supplier: '',
          warranty_period: ''
        })));
        setShowSuggestions(true);
      } else {
        // No suggestions available, start with empty part
        setParts([createEmptyPart()]);
        setShowSuggestions(false);
      }
    }
  }, [isOpen, existingParts, suggestedParts]);

  const createEmptyPart = (): Part => ({
    part_name: '',
    part_number: '',
    quantity: 1,
    unit_cost: 0,
    total_cost: 0,
    supplier: '',
    warranty_period: '',
    source_type: 'external'
  });

  const handleInventoryPartSelect = (inventoryPart: any) => {
    const newPart: Part = {
      inventory_part_id: inventoryPart.id,
      part_name: inventoryPart.part_name,
      part_number: inventoryPart.part_number,
      quantity: 1,
      unit_cost: inventoryPart.unit_cost,
      total_cost: inventoryPart.unit_cost,
      supplier: inventoryPart.supplier,
      warranty_period: inventoryPart.warranty_period || '',
      source_type: 'inventory',
      stock_quantity: inventoryPart.stock_quantity,
      stock_status: inventoryPart.stock_status
    };
    
    setParts([...parts, newPart]);
  };

  const addPart = () => {
    setParts([...parts, createEmptyPart()]);
  };

  const removePart = (index: number) => {
    setParts(parts.filter((_, i) => i !== index));
  };

  const updatePart = (index: number, field: keyof Part, value: string | number) => {
    const updatedParts = [...parts];
    updatedParts[index] = { ...updatedParts[index], [field]: value };
    
    // Auto-calculate total cost when quantity or unit cost changes
    if (field === 'quantity' || field === 'unit_cost') {
      const quantity = field === 'quantity' ? Number(value) : updatedParts[index].quantity;
      const unitCost = field === 'unit_cost' ? Number(value) : updatedParts[index].unit_cost;
      updatedParts[index].total_cost = quantity * unitCost;
    }
    
    // Auto-generate part number suggestion when part name changes
    if (field === 'part_name' && typeof value === 'string' && value.trim() !== '') {
      if (!updatedParts[index].part_number) {
        // Generate simple part number from name (first 3 letters + random number)
        const namePrefix = value.trim().replace(/\s+/g, '').substring(0, 3).toUpperCase();
        const randomSuffix = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
        updatedParts[index].part_number = `${namePrefix}-${randomSuffix}`;
      }
    }
    
    setParts(updatedParts);
  };

  const handleSave = async () => {
    // Filter out empty parts
    const validParts = parts.filter(part => 
      part.part_name.trim() !== '' && part.quantity > 0
    );
    
    if (validParts.length === 0) {
      setError('Please add at least one part or click "Skip for Now"');
      return;
    }

    setIsSaving(true);
    setError(null);
    
    try {
      await onSave(validParts);
      onClose();
    } catch (err) {
      setError('Failed to save parts. Please try again.');
      setIsSaving(false);
    }
  };

  const handleSkip = () => {
    onClose();
  };

  const useSuggestedParts = () => {
    if (suggestedParts.length > 0) {
      setParts(suggestedParts.map(part => ({
        ...part,
        unit_cost: 0,
        total_cost: 0,
        supplier: '',
        warranty_period: ''
      })));
    }
    setShowSuggestions(false);
  };

  const totalCost = parts.reduce((sum, part) => sum + (part.total_cost || 0), 0);
  const averagePartCost = parts.length > 0 ? totalCost / parts.length : 0;
  
  // Calculate cost breakdown by category (simplified)
  const costBreakdown = [
    { category: 'engine', cost: parts.filter(p => p.part_name.toLowerCase().includes('engine') || p.part_name.toLowerCase().includes('oil')).reduce((sum, p) => sum + p.total_cost, 0), percentage: 0 },
    { category: 'brakes', cost: parts.filter(p => p.part_name.toLowerCase().includes('brake')).reduce((sum, p) => sum + p.total_cost, 0), percentage: 0 },
    { category: 'filters', cost: parts.filter(p => p.part_name.toLowerCase().includes('filter')).reduce((sum, p) => sum + p.total_cost, 0), percentage: 0 },
    { category: 'other', cost: 0, percentage: 0 }
  ].map(item => ({
    ...item,
    percentage: totalCost > 0 ? (item.cost / totalCost) * 100 : 0
  })).filter(item => item.cost > 0);

  // Calculate "other" category
  const categorizedCost = costBreakdown.reduce((sum, item) => sum + item.cost, 0);
  if (totalCost > categorizedCost) {
    costBreakdown.push({
      category: 'other',
      cost: totalCost - categorizedCost,
      percentage: ((totalCost - categorizedCost) / totalCost) * 100
    });
  }

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={onClose}
      title="Advanced Parts Management"
      subtitle={`Smart parts selection for: ${maintenanceTitle}`}
      size="xl"
      closeOnOverlayClick={false}
    >
      <SAPTabs value={activeTab} onValueChange={setActiveTab}>
        <SAPTabsList>
          <SAPTabsTrigger value="parts">
            <Package size={16} />
            Parts Selection
          </SAPTabsTrigger>
          <SAPTabsTrigger value="analytics">
            <Zap size={16} />
            Cost Analytics
          </SAPTabsTrigger>
        </SAPTabsList>

        <SAPTabsContent value="parts">
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
        
        {/* Error Alert */}
        {error && (
          <SAPAlert
            variant="error"
            icon={<AlertCircle size={16} />}
            title="Error"
            message={error}
            onClose={() => setError(null)}
          />
        )}

        {/* Suggested Parts Alert */}
        {showSuggestions && suggestedParts.length > 0 && (
          <SAPAlert
            variant="info"
            icon={<Package size={16} />}
            title="Suggested Parts Available"
            message={`We've pre-populated common parts for ${maintenanceType}. You can modify quantities, costs, and suppliers as needed.`}
            actions={
              <SAPButton
                variant="secondary"
                size="sm"
                onClick={() => setShowSuggestions(false)}
              >
                Got it
              </SAPButton>
            }
          />
        )}

        {/* Smart Parts Search */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
          <div>
            <h3 style={{ 
              fontSize: 'var(--sap-font-header-4)', 
              fontWeight: 'var(--auth-font-semibold)',
              margin: 0,
              marginBottom: 'var(--sap-space-xs)'
            }}>
              Add Parts from Inventory
            </h3>
            <p style={{
              fontSize: 'var(--sap-font-caption)',
              color: 'var(--auth-gray-600)',
              margin: 0,
              marginBottom: 'var(--sap-space-md)'
            }}>
              Search inventory for parts with real-time stock levels and pricing
            </p>
          </div>
          
          <SmartPartsSearch
            onPartSelect={handleInventoryPartSelect}
            maintenanceType={maintenanceType}
            placeholder="Search parts inventory by name or part number..."
          />
        </div>

        {/* Parts List */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
            <div>
              <h3 style={{ 
                fontSize: 'var(--sap-font-header-4)', 
                fontWeight: 'var(--auth-font-semibold)',
                margin: 0,
                marginBottom: 'var(--sap-space-xs)'
              }}>
                Selected Parts
              </h3>
              <p style={{
                fontSize: 'var(--sap-font-caption)',
                color: 'var(--auth-gray-600)',
                margin: 0
              }}>
                Review and modify selected parts. Use Ctrl+Enter to save quickly.
              </p>
            </div>
            <SAPButton
              variant="secondary"
              size="sm"
              onClick={addPart}
              icon={<Plus size={16} />}
            >
              Add Custom Part
            </SAPButton>
          </div>

          {parts.length === 0 ? (
            <div style={{
              textAlign: 'center',
              padding: 'var(--sap-space-xl)',
              color: 'var(--auth-gray-500)'
            }}>
              <Package size={48} style={{ marginBottom: 'var(--sap-space-md)' }} />
              <p>No parts added yet. Click "Add Part" to get started.</p>
            </div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              {parts.map((part, index) => (
                <div
                  key={index}
                  style={{
                    border: '1px solid var(--sap-border-color)',
                    borderRadius: 'var(--sap-border-radius)',
                    padding: 'var(--sap-space-md)',
                    backgroundColor: 'var(--sap-background-1)'
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 'var(--sap-space-md)' }}>
                    <h4 style={{ 
                      fontSize: 'var(--sap-font-body)', 
                      fontWeight: 'var(--auth-font-semibold)',
                      margin: 0 
                    }}>
                      Part #{index + 1}
                    </h4>
                    {parts.length > 1 && (
                      <SAPButton
                        variant="ghost"
                        size="sm"
                        onClick={() => removePart(index)}
                        icon={<Trash2 size={16} />}
                        style={{ color: 'var(--sap-color-danger)' }}
                      />
                    )}
                  </div>

                  <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-md)' }}>
                    <SAPInput
                      label="Part Name *"
                      value={part.part_name}
                      onChange={(e) => updatePart(index, 'part_name', e.target.value)}
                      placeholder="Enter part name"
                      required
                      error={part.part_name.trim() === '' ? 'Part name is required' : undefined}
                    />
                    <SAPInput
                      label="Part Number"
                      value={part.part_number}
                      onChange={(e) => updatePart(index, 'part_number', e.target.value)}
                      placeholder="Optional part number"
                    />
                  </div>

                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-md)' }}>
                    <SAPInput
                      label="Quantity *"
                      type="number"
                      min="1"
                      value={part.quantity}
                      onChange={(e) => updatePart(index, 'quantity', parseInt(e.target.value) || 1)}
                      required
                      error={part.quantity < 1 ? 'Quantity must be at least 1' : undefined}
                    />
                    <SAPInput
                      label="Unit Cost (KES)"
                      type="number"
                      min="0"
                      step="0.01"
                      value={part.unit_cost}
                      onChange={(e) => updatePart(index, 'unit_cost', parseFloat(e.target.value) || 0)}
                      placeholder="0.00"
                    />
                    <div>
                      <label style={{
                        fontSize: '0.875rem',
                        fontWeight: '600',
                        color: 'var(--auth-gray-700)',
                        marginBottom: '0.25rem',
                        display: 'block'
                      }}>
                        Total Cost (KES)
                      </label>
                      <div style={{
                        padding: 'var(--sap-space-sm)',
                        border: '1px solid var(--sap-border-color)',
                        borderRadius: 'var(--sap-border-radius)',
                        backgroundColor: 'var(--sap-background-disabled)',
                        fontSize: 'var(--sap-font-body)',
                        fontWeight: 'var(--auth-font-semibold)',
                        color: 'var(--auth-gray-900)'
                      }}>
                        {part.total_cost.toLocaleString('en-KE', { 
                          style: 'currency', 
                          currency: 'KES',
                          minimumFractionDigits: 2 
                        })}
                      </div>
                    </div>
                  </div>

                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 'var(--sap-space-md)' }}>
                    <SAPInput
                      label="Supplier"
                      value={part.supplier}
                      onChange={(e) => updatePart(index, 'supplier', e.target.value)}
                      placeholder="Supplier name"
                    />
                    <SAPInput
                      label="Warranty Period"
                      value={part.warranty_period}
                      onChange={(e) => updatePart(index, 'warranty_period', e.target.value)}
                      placeholder="e.g., 12 months, 2 years"
                    />
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>

        {/* Summary & Progress */}
        {parts.length > 0 && (
          <div style={{
            padding: 'var(--sap-space-md)',
            backgroundColor: 'var(--sap-background-2)',
            borderRadius: 'var(--sap-border-radius)',
            border: '1px solid var(--sap-border-color)'
          }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 'var(--sap-space-sm)' }}>
              <div>
                <span style={{ fontSize: 'var(--sap-font-body)', fontWeight: 'var(--auth-font-semibold)' }}>
                  Parts Summary:
                </span>
                <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                  {parts.filter(p => p.part_name.trim() !== '').length} parts • Total: {totalCost.toLocaleString('en-KE', { 
                    style: 'currency', 
                    currency: 'KES',
                    minimumFractionDigits: 2 
                  })}
                </div>
              </div>
              <span style={{ 
                fontSize: 'var(--sap-font-header-4)', 
                fontWeight: 'var(--auth-font-bold)',
                color: totalCost > 0 ? 'var(--brand-primary)' : 'var(--auth-gray-500)'
              }}>
                {totalCost > 0 ? totalCost.toLocaleString('en-KE', { 
                  style: 'currency', 
                  currency: 'KES',
                  minimumFractionDigits: 2 
                }) : 'No cost entered'}
              </span>
            </div>
            
            {/* Progress indicator */}
            <div style={{
              width: '100%',
              height: '4px',
              backgroundColor: 'var(--sap-border-color)',
              borderRadius: '2px',
              overflow: 'hidden'
            }}>
              <div style={{
                width: `${Math.min((parts.filter(p => p.part_name.trim() !== '' && p.unit_cost > 0).length / Math.max(parts.length, 1)) * 100, 100)}%`,
                height: '100%',
                backgroundColor: 'var(--brand-primary)',
                transition: 'width 0.3s ease'
              }} />
            </div>
            <div style={{ 
              fontSize: 'var(--sap-font-caption)', 
              color: 'var(--auth-gray-600)', 
              marginTop: 'var(--sap-space-xs)',
              textAlign: 'center'
            }}>
              {parts.filter(p => p.part_name.trim() !== '' && p.unit_cost > 0).length} of {parts.length} parts have pricing
            </div>
          </div>
        )}

        {/* Action Buttons */}
        <div style={{ 
          display: 'flex', 
          gap: 'var(--sap-space-md)', 
          justifyContent: 'flex-end',
          paddingTop: 'var(--sap-space-md)',
          borderTop: '1px solid var(--sap-border-color)'
        }}>
          <SAPButton
            variant="secondary"
            onClick={handleSkip}
          >
            Skip for Now
          </SAPButton>
          <SAPButton
            variant="primary"
            onClick={handleSave}
            disabled={isSaving}
            loading={isSaving}
          >
            {isSaving ? 'Saving...' : `Save Parts (${parts.filter(p => p.part_name.trim() !== '').length})`}
          </SAPButton>
        </div>
          </div>
        </SAPTabsContent>

        <SAPTabsContent value="analytics">
          <CostAnalytics
            totalCost={totalCost}
            estimatedCost={estimatedCost}
            partsCount={parts.filter(p => p.part_name.trim() !== '').length}
            averagePartCost={averagePartCost}
            costBreakdown={costBreakdown}
          />
          
          {/* Analytics Action Buttons */}
          <div style={{ 
            display: 'flex', 
            gap: 'var(--sap-space-md)', 
            justifyContent: 'flex-end',
            paddingTop: 'var(--sap-space-md)',
            borderTop: '1px solid var(--sap-border-color)'
          }}>
            <SAPButton
              variant="secondary"
              onClick={() => setActiveTab('parts')}
            >
              Back to Parts
            </SAPButton>
            <SAPButton
              variant="primary"
              onClick={handleSave}
              disabled={isSaving}
              loading={isSaving}
            >
              {isSaving ? 'Saving...' : `Save Parts (${parts.filter(p => p.part_name.trim() !== '').length})`}
            </SAPButton>
          </div>
        </SAPTabsContent>
      </SAPTabs>
    </SAPModal>
  );
}

export default PartsManagementModal;