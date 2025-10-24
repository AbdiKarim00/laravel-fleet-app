import React, { useState, useEffect, useRef } from 'react';
import { Search, Package, AlertTriangle, CheckCircle, Clock } from 'lucide-react';
import SAPInput from '@/components/sap/SAPInput';
import { SAPBadge } from '@/components/sap/SAPBadge';

interface InventoryPart {
  id: number;
  part_name: string;
  part_number: string;
  category: string;
  unit_cost: number;
  stock_quantity: number;
  minimum_stock_level: number;
  supplier: string;
  warranty_period: string;
  stock_status: 'normal' | 'low_stock' | 'out_of_stock' | 'overstocked';
}

interface SmartPartsSearchProps {
  onPartSelect: (part: InventoryPart) => void;
  placeholder?: string;
  maintenanceType?: string;
}

export function SmartPartsSearch({ 
  onPartSelect, 
  placeholder = "Search parts inventory...",
  maintenanceType 
}: SmartPartsSearchProps) {
  const [searchTerm, setSearchTerm] = useState('');
  const [searchResults, setSearchResults] = useState<InventoryPart[]>([]);
  const [isLoading, setIsLoading] = useState(false);
  const [showResults, setShowResults] = useState(false);
  const searchRef = useRef<HTMLDivElement>(null);

  // Debounced search
  useEffect(() => {
    const timeoutId = setTimeout(() => {
      if (searchTerm.trim().length >= 2) {
        performSearch(searchTerm.trim());
      } else {
        setSearchResults([]);
        setShowResults(false);
      }
    }, 300);

    return () => clearTimeout(timeoutId);
  }, [searchTerm, maintenanceType]);

  // Click outside to close
  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (searchRef.current && !searchRef.current.contains(event.target as Node)) {
        setShowResults(false);
      }
    };

    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  const performSearch = async (query: string) => {
    setIsLoading(true);
    try {
      const params = new URLSearchParams({
        search: query,
        limit: '10'
      });
      
      if (maintenanceType) {
        params.append('maintenance_type', maintenanceType);
      }

      const response = await fetch(`/api/parts/search?${params}`, {
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        }
      });

      if (response.ok) {
        const data = await response.json();
        setSearchResults(data.parts || []);
        setShowResults(true);
      }
    } catch (error) {
      console.error('Parts search error:', error);
      setSearchResults([]);
    } finally {
      setIsLoading(false);
    }
  };

  const handlePartSelect = (part: InventoryPart) => {
    onPartSelect(part);
    setSearchTerm('');
    setShowResults(false);
  };

  const getStockBadgeVariant = (status: string) => {
    switch (status) {
      case 'out_of_stock': return 'error';
      case 'low_stock': return 'warning';
      case 'overstocked': return 'info';
      default: return 'success';
    }
  };

  const getStockIcon = (status: string) => {
    switch (status) {
      case 'out_of_stock': return <AlertTriangle size={12} />;
      case 'low_stock': return <Clock size={12} />;
      case 'overstocked': return <Package size={12} />;
      default: return <CheckCircle size={12} />;
    }
  };

  return (
    <div ref={searchRef} style={{ position: 'relative', width: '100%' }}>
      <SAPInput
        label="Search Parts Inventory"
        value={searchTerm}
        onChange={(e) => setSearchTerm(e.target.value)}
        placeholder={placeholder}
        icon={<Search size={16} />}
        loading={isLoading}
      />

      {showResults && searchResults.length > 0 && (
        <div style={{
          position: 'absolute',
          top: '100%',
          left: 0,
          right: 0,
          zIndex: 100,
          backgroundColor: 'var(--auth-white)',
          border: '1px solid var(--sap-border-color)',
          borderRadius: 'var(--sap-border-radius)',
          boxShadow: '0 4px 12px rgba(0, 0, 0, 0.1)',
          marginTop: '2px',
          maxHeight: '300px',
          overflowY: 'auto'
        }}>
          {searchResults.map((part) => (
            <button
              key={part.id}
              type="button"
              onClick={() => handlePartSelect(part)}
              style={{
                width: '100%',
                padding: 'var(--sap-space-md)',
                border: 'none',
                borderBottom: '1px solid var(--sap-border-color)',
                backgroundColor: 'transparent',
                cursor: 'pointer',
                textAlign: 'left',
                transition: 'background-color 0.2s ease'
              }}
              onMouseEnter={(e) => {
                e.currentTarget.style.backgroundColor = 'var(--sap-background-1)';
              }}
              onMouseLeave={(e) => {
                e.currentTarget.style.backgroundColor = 'transparent';
              }}
            >
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: 'var(--sap-space-xs)' }}>
                <div style={{ flex: 1 }}>
                  <div style={{ 
                    fontWeight: 'var(--auth-font-semibold)', 
                    fontSize: 'var(--sap-font-body)',
                    marginBottom: '2px'
                  }}>
                    {part.part_name}
                  </div>
                  <div style={{ 
                    fontSize: 'var(--sap-font-caption)', 
                    color: 'var(--auth-gray-600)',
                    marginBottom: '4px'
                  }}>
                    Part #: {part.part_number} • {part.category}
                  </div>
                </div>
                
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
                  <SAPBadge 
                    variant={getStockBadgeVariant(part.stock_status)}
                    size="sm"
                  >
                    {getStockIcon(part.stock_status)}
                    {part.stock_quantity}
                  </SAPBadge>
                </div>
              </div>

              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <div style={{ 
                  fontSize: 'var(--sap-font-caption)', 
                  color: 'var(--auth-gray-600)' 
                }}>
                  {part.supplier} • {part.warranty_period || 'No warranty'}
                </div>
                <div style={{ 
                  fontSize: 'var(--sap-font-body)', 
                  fontWeight: 'var(--auth-font-semibold)',
                  color: 'var(--brand-primary)'
                }}>
                  {part.unit_cost.toLocaleString('en-KE', { 
                    style: 'currency', 
                    currency: 'KES',
                    minimumFractionDigits: 2 
                  })}
                </div>
              </div>
            </button>
          ))}
        </div>
      )}

      {showResults && searchResults.length === 0 && !isLoading && searchTerm.length >= 2 && (
        <div style={{
          position: 'absolute',
          top: '100%',
          left: 0,
          right: 0,
          zIndex: 100,
          backgroundColor: 'var(--auth-white)',
          border: '1px solid var(--sap-border-color)',
          borderRadius: 'var(--sap-border-radius)',
          boxShadow: '0 4px 12px rgba(0, 0, 0, 0.1)',
          marginTop: '2px',
          padding: 'var(--sap-space-lg)',
          textAlign: 'center',
          color: 'var(--auth-gray-600)'
        }}>
          <Package size={24} style={{ marginBottom: 'var(--sap-space-sm)' }} />
          <div>No parts found matching "{searchTerm}"</div>
          <div style={{ fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
            Try a different search term or add as custom part
          </div>
        </div>
      )}
    </div>
  );
}

export default SmartPartsSearch;