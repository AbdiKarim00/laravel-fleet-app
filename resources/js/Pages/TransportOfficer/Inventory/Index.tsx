import React, { useState, useEffect } from 'react';
import { Head } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { transportNavigationConfig } from '@/config/transportNavigation';
import { PageProps } from '@/types';
import {
  SAPCard,
  SAPButton,
  SAPBadge,
  SAPTable,
  SAPInput,
  SAPSelect,
  SAPMetricTile
} from '@/components/sap';
import {
  Package,
  AlertTriangle,
  TrendingUp,
  Search,
  Filter,
  Plus,
  Download
} from 'lucide-react';

interface InventoryPart {
  id: number;
  part_name: string;
  part_number: string;
  category: string;
  stock_quantity: number;
  minimum_stock_level: number;
  unit_cost: number;
  supplier: string;
  stock_status: string;
  last_restocked_at: string;
}

interface InventoryStats {
  total_parts: number;
  low_stock_count: number;
  out_of_stock_count: number;
  total_inventory_value: number;
  categories: Record<string, { count: number; value: number }>;
}

interface InventoryIndexProps extends PageProps {
  parts: InventoryPart[];
  stats: InventoryStats;
  categories: Record<string, string>;
}

export default function InventoryIndex({
  parts: initialParts,
  stats,
  categories
}: InventoryIndexProps) {
  const [parts, setParts] = useState<InventoryPart[]>(initialParts);
  const [searchTerm, setSearchTerm] = useState('');
  const [selectedCategory, setSelectedCategory] = useState('');
  const [stockFilter, setStockFilter] = useState('');
  const [isLoading, setIsLoading] = useState(false);

  const formatCurrency = (amount: number) => {
    return amount.toLocaleString('en-KE', {
      style: 'currency',
      currency: 'KES',
      minimumFractionDigits: 2
    });
  };

  const getStockBadgeVariant = (status: string) => {
    switch (status) {
      case 'out_of_stock': return 'error';
      case 'low_stock': return 'warning';
      case 'overstocked': return 'info';
      default: return 'success';
    }
  };

  const getStockStatusLabel = (status: string) => {
    switch (status) {
      case 'out_of_stock': return 'Out of Stock';
      case 'low_stock': return 'Low Stock';
      case 'overstocked': return 'Overstocked';
      default: return 'Normal';
    }
  };

  const filteredParts = parts.filter(part => {
    const matchesSearch = !searchTerm || 
      part.part_name.toLowerCase().includes(searchTerm.toLowerCase()) ||
      part.part_number.toLowerCase().includes(searchTerm.toLowerCase());
    
    const matchesCategory = !selectedCategory || part.category === selectedCategory;
    const matchesStock = !stockFilter || part.stock_status === stockFilter;
    
    return matchesSearch && matchesCategory && matchesStock;
  });

  const columns = [
    {
      key: 'part_info',
      label: 'Part Information',
      render: (part: InventoryPart) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)', marginBottom: '2px' }}>
            {part.part_name}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            {part.part_number} • {categories[part.category] || part.category}
          </div>
        </div>
      )
    },
    {
      key: 'stock',
      label: 'Stock Level',
      render: (part: InventoryPart) => (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-sm)' }}>
          <div>
            <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
              {part.stock_quantity}
            </div>
            <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
              Min: {part.minimum_stock_level}
            </div>
          </div>
          <SAPBadge variant={getStockBadgeVariant(part.stock_status)} size="sm">
            {getStockStatusLabel(part.stock_status)}
          </SAPBadge>
        </div>
      )
    },
    {
      key: 'cost',
      label: 'Unit Cost',
      render: (part: InventoryPart) => (
        <div>
          <div style={{ fontWeight: 'var(--auth-font-semibold)' }}>
            {formatCurrency(part.unit_cost)}
          </div>
          <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
            Total: {formatCurrency(part.unit_cost * part.stock_quantity)}
          </div>
        </div>
      )
    },
    {
      key: 'supplier',
      label: 'Supplier',
      render: (part: InventoryPart) => part.supplier
    },
    {
      key: 'last_restocked',
      label: 'Last Restocked',
      render: (part: InventoryPart) => (
        <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
          {part.last_restocked_at ? new Date(part.last_restocked_at).toLocaleDateString() : 'Never'}
        </div>
      )
    }
  ];

  return (
    <DashboardLayout
      title="Parts Inventory"
      subtitle="Manage vehicle parts and supplies inventory"
      breadcrumbs={[
        { label: 'Transport', href: '/transport' },
        { label: 'Inventory' }
      ]}
      navigationConfig={transportNavigationConfig}
      dashboardType="transport"
      basePath="/transport"
      actions={
        <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
          <SAPButton
            variant="secondary"
            icon={<Download size={16} />}
          >
            Export
          </SAPButton>
          <SAPButton
            variant="primary"
            icon={<Plus size={16} />}
          >
            Add Part
          </SAPButton>
        </div>
      }
    >
      <Head title="Parts Inventory - Transport" />

      {/* Inventory Overview */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-lg)' }}>
        <SAPMetricTile
          title="Total Parts"
          value={stats.total_parts.toString()}
          icon={<Package size={24} />}
          trend={{ value: 0, label: 'Active parts' }}
        />
        
        <SAPMetricTile
          title="Low Stock Items"
          value={stats.low_stock_count.toString()}
          icon={<AlertTriangle size={24} />}
          trend={{ value: 0, label: 'Need restocking' }}
          variant={stats.low_stock_count > 0 ? 'warning' : 'success'}
        />
        
        <SAPMetricTile
          title="Out of Stock"
          value={stats.out_of_stock_count.toString()}
          icon={<AlertTriangle size={24} />}
          trend={{ value: 0, label: 'Urgent attention' }}
          variant={stats.out_of_stock_count > 0 ? 'error' : 'success'}
        />
        
        <SAPMetricTile
          title="Inventory Value"
          value={formatCurrency(stats.total_inventory_value)}
          icon={<TrendingUp size={24} />}
          trend={{ value: 0, label: 'Total value' }}
        />
      </div>

      {/* Filters and Search */}
      <SAPCard
        title="Inventory Management"
        subtitle="Search and filter parts inventory"
      >
        <div style={{ display: 'flex', gap: 'var(--sap-space-md)', marginBottom: 'var(--sap-space-lg)', flexWrap: 'wrap' }}>
          <div style={{ flex: '2', minWidth: '300px' }}>
            <SAPInput
              placeholder="Search parts by name or part number..."
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
              icon={<Search size={16} />}
            />
          </div>
          
          <div style={{ flex: '1', minWidth: '200px' }}>
            <SAPSelect
              placeholder="All Categories"
              value={selectedCategory}
              onChange={(value) => setSelectedCategory(value)}
              options={[
                { value: '', label: 'All Categories' },
                ...Object.entries(categories).map(([key, label]) => ({ value: key, label }))
              ]}
            />
          </div>
          
          <div style={{ flex: '1', minWidth: '200px' }}>
            <SAPSelect
              placeholder="Stock Status"
              value={stockFilter}
              onChange={(value) => setStockFilter(value)}
              options={[
                { value: '', label: 'All Stock Levels' },
                { value: 'normal', label: 'Normal Stock' },
                { value: 'low_stock', label: 'Low Stock' },
                { value: 'out_of_stock', label: 'Out of Stock' },
                { value: 'overstocked', label: 'Overstocked' }
              ]}
            />
          </div>
        </div>

        {/* Results Summary */}
        <div style={{ 
          display: 'flex', 
          justifyContent: 'space-between', 
          alignItems: 'center',
          marginBottom: 'var(--sap-space-md)',
          padding: 'var(--sap-space-sm)',
          backgroundColor: 'var(--sap-background-1)',
          borderRadius: 'var(--sap-border-radius)'
        }}>
          <span style={{ fontSize: 'var(--sap-font-body)', color: 'var(--auth-gray-700)' }}>
            Showing {filteredParts.length} of {parts.length} parts
          </span>
          
          {(searchTerm || selectedCategory || stockFilter) && (
            <SAPButton
              variant="ghost"
              size="sm"
              onClick={() => {
                setSearchTerm('');
                setSelectedCategory('');
                setStockFilter('');
              }}
            >
              Clear Filters
            </SAPButton>
          )}
        </div>

        {/* Parts Table */}
        <SAPTable
          columns={columns}
          data={filteredParts}
          emptyMessage="No parts found matching your criteria"
          loading={isLoading}
        />
      </SAPCard>

      {/* Category Breakdown */}
      <SAPCard
        title="Inventory by Category"
        subtitle="Parts distribution and value across categories"
      >
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: 'var(--sap-space-md)' }}>
          {Object.entries(stats.categories).map(([category, data]) => (
            <div
              key={category}
              style={{
                padding: 'var(--sap-space-md)',
                backgroundColor: 'var(--sap-background-1)',
                borderRadius: 'var(--sap-border-radius)',
                border: '1px solid var(--sap-border-color)'
              }}
            >
              <div style={{ 
                fontSize: 'var(--sap-font-body)', 
                fontWeight: 'var(--auth-font-semibold)',
                textTransform: 'capitalize',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {categories[category] || category}
              </div>
              <div style={{ fontSize: 'var(--sap-font-caption)', color: 'var(--auth-gray-600)' }}>
                {data.count} parts • {formatCurrency(data.value)}
              </div>
            </div>
          ))}
        </div>
      </SAPCard>
    </DashboardLayout>
  );
}