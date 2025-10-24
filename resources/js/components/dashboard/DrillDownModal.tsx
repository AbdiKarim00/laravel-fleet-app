import React, { useState, useEffect } from 'react';
import { X, RefreshCw, Download, Filter, Search } from 'lucide-react';

interface DrillDownData {
  title: string;
  subtitle?: string;
  data: any[];
  columns: {
    key: string;
    label: string;
    type?: 'text' | 'number' | 'date' | 'status' | 'currency';
    sortable?: boolean;
  }[];
  totalCount?: number;
  filters?: {
    key: string;
    label: string;
    type: 'select' | 'date' | 'text';
    options?: { value: string; label: string; }[];
  }[];
}

interface DrillDownModalProps {
  isOpen: boolean;
  onClose: () => void;
  data: DrillDownData;
  onRefresh?: () => void;
  onExport?: (format: 'csv' | 'excel') => void;
  isLoading?: boolean;
}

const DrillDownModal: React.FC<DrillDownModalProps> = ({
  isOpen,
  onClose,
  data,
  onRefresh,
  onExport,
  isLoading = false
}) => {
  const [sortColumn, setSortColumn] = useState<string>('');
  const [sortDirection, setSortDirection] = useState<'asc' | 'desc'>('asc');
  const [filters, setFilters] = useState<Record<string, string>>({});
  const [searchTerm, setSearchTerm] = useState('');
  const [currentPage, setCurrentPage] = useState(1);
  const itemsPerPage = 10;

  useEffect(() => {
    if (isOpen) {
      // Reset state when modal opens
      setSortColumn('');
      setSortDirection('asc');
      setFilters({});
      setSearchTerm('');
      setCurrentPage(1);
    }
  }, [isOpen]);

  if (!isOpen) return null;

  // Apply filters and search
  let filteredData = data.data.filter(item => {
    // Apply filters
    for (const [key, value] of Object.entries(filters)) {
      if (value && item[key] !== value) return false;
    }

    // Apply search
    if (searchTerm) {
      const searchLower = searchTerm.toLowerCase();
      return Object.values(item).some(val => 
        String(val).toLowerCase().includes(searchLower)
      );
    }

    return true;
  });

  // Apply sorting
  if (sortColumn) {
    filteredData = [...filteredData].sort((a, b) => {
      const aVal = a[sortColumn];
      const bVal = b[sortColumn];
      
      if (aVal < bVal) return sortDirection === 'asc' ? -1 : 1;
      if (aVal > bVal) return sortDirection === 'asc' ? 1 : -1;
      return 0;
    });
  }

  // Pagination
  const totalPages = Math.ceil(filteredData.length / itemsPerPage);
  const startIndex = (currentPage - 1) * itemsPerPage;
  const paginatedData = filteredData.slice(startIndex, startIndex + itemsPerPage);

  const handleSort = (column: string) => {
    if (sortColumn === column) {
      setSortDirection(sortDirection === 'asc' ? 'desc' : 'asc');
    } else {
      setSortColumn(column);
      setSortDirection('asc');
    }
  };

  const handleFilterChange = (key: string, value: string) => {
    setFilters(prev => ({ ...prev, [key]: value }));
    setCurrentPage(1);
  };

  const formatCellValue = (value: any, type: string = 'text') => {
    if (value === null || value === undefined) return '-';
    
    switch (type) {
      case 'date':
        return new Date(value).toLocaleDateString();
      case 'currency':
        return new Intl.NumberFormat('en-US', { 
          style: 'currency', 
          currency: 'USD' 
        }).format(value);
      case 'number':
        return new Intl.NumberFormat().format(value);
      case 'status':
        return (
          <span style={{
            padding: '2px 8px',
            borderRadius: '12px',
            fontSize: 'var(--sap-font-size-small)',
            fontWeight: 'var(--sap-font-weight-medium)',
            backgroundColor: getStatusColor(value).background,
            color: getStatusColor(value).text
          }}>
            {value}
          </span>
        );
      default:
        return String(value);
    }
  };

  const getStatusColor = (status: string) => {
    switch (status.toLowerCase()) {
      case 'active':
      case 'completed':
      case 'approved':
        return { background: 'var(--sap-status-success-background)', text: 'var(--sap-status-success)' };
      case 'pending':
      case 'in_progress':
        return { background: 'var(--sap-status-warning-background)', text: 'var(--sap-status-warning)' };
      case 'rejected':
      case 'cancelled':
      case 'failed':
        return { background: 'var(--sap-status-error-background)', text: 'var(--sap-status-error)' };
      default:
        return { background: 'var(--sap-status-neutral-background)', text: 'var(--sap-status-neutral)' };
    }
  };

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
        backgroundColor: 'var(--sap-background-color)',
        borderRadius: 'var(--sap-border-radius)',
        boxShadow: 'var(--sap-shadow-level-3)',
        width: '90%',
        maxWidth: '1200px',
        maxHeight: '90vh',
        overflow: 'hidden',
        display: 'flex',
        flexDirection: 'column'
      }}>
        {/* Header */}
        <div style={{
          padding: 'var(--sap-space-md)',
          borderBottom: '1px solid var(--sap-border-color)',
          backgroundColor: 'var(--sap-background-color-secondary)'
        }}>
          <div style={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            marginBottom: 'var(--sap-space-sm)'
          }}>
            <div>
              <h2 style={{
                margin: 0,
                fontSize: 'var(--sap-font-size-xl)',
                fontWeight: 'var(--sap-font-weight-semibold)',
                color: 'var(--sap-text-color)'
              }}>
                {data.title}
              </h2>
              {data.subtitle && (
                <p style={{
                  margin: '4px 0 0',
                  fontSize: 'var(--sap-font-size-small)',
                  color: 'var(--sap-text-color-secondary)'
                }}>
                  {data.subtitle}
                </p>
              )}
            </div>

            <div style={{ display: 'flex', gap: 'var(--sap-space-sm)' }}>
              {onRefresh && (
                <button
                  onClick={onRefresh}
                  disabled={isLoading}
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--sap-space-xs)',
                    padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                    backgroundColor: 'transparent',
                    color: 'var(--sap-text-color)',
                    border: '1px solid var(--sap-border-color)',
                    borderRadius: 'var(--sap-border-radius)',
                    fontSize: 'var(--sap-font-size-small)',
                    cursor: isLoading ? 'not-allowed' : 'pointer',
                    opacity: isLoading ? 0.6 : 1
                  }}
                >
                  <RefreshCw 
                    size={14} 
                    style={{ animation: isLoading ? 'spin 1s linear infinite' : 'none' }} 
                  />
                  Refresh
                </button>
              )}

              {onExport && (
                <div style={{ display: 'flex', gap: 'var(--sap-space-xs)' }}>
                  <button
                    onClick={() => onExport('csv')}
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: 'var(--sap-space-xs)',
                      padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                      backgroundColor: 'var(--sap-status-success)',
                      color: 'white',
                      border: 'none',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-small)',
                      cursor: 'pointer'
                    }}
                  >
                    <Download size={14} />
                    CSV
                  </button>
                  <button
                    onClick={() => onExport('excel')}
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      gap: 'var(--sap-space-xs)',
                      padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                      backgroundColor: 'var(--sap-status-information)',
                      color: 'white',
                      border: 'none',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-small)',
                      cursor: 'pointer'
                    }}
                  >
                    <Download size={14} />
                    Excel
                  </button>
                </div>
              )}

              <button
                onClick={onClose}
                style={{
                  background: 'none',
                  border: 'none',
                  cursor: 'pointer',
                  padding: 'var(--sap-space-xs)',
                  borderRadius: 'var(--sap-border-radius)',
                  color: 'var(--sap-icon-color)'
                }}
              >
                <X size={20} />
              </button>
            </div>
          </div>

          {/* Filters and Search */}
          <div style={{
            display: 'flex',
            gap: 'var(--sap-space-sm)',
            alignItems: 'center',
            flexWrap: 'wrap'
          }}>
            {/* Search */}
            <div style={{ position: 'relative', minWidth: '200px' }}>
              <Search 
                size={14} 
                color="var(--sap-icon-color)"
                style={{
                  position: 'absolute',
                  left: 'var(--sap-space-xs)',
                  top: '50%',
                  transform: 'translateY(-50%)',
                  pointerEvents: 'none'
                }}
              />
              <input
                type="text"
                placeholder="Search..."
                value={searchTerm}
                onChange={(e) => {
                  setSearchTerm(e.target.value);
                  setCurrentPage(1);
                }}
                style={{
                  width: '100%',
                  padding: 'var(--sap-space-xs) var(--sap-space-xs) var(--sap-space-xs) 28px',
                  border: '1px solid var(--sap-border-color)',
                  borderRadius: 'var(--sap-border-radius)',
                  fontSize: 'var(--sap-font-size-small)',
                  backgroundColor: 'var(--sap-background-color)'
                }}
              />
            </div>

            {/* Filters */}
            {data.filters?.map(filter => (
              <div key={filter.key}>
                {filter.type === 'select' && (
                  <select
                    value={filters[filter.key] || ''}
                    onChange={(e) => handleFilterChange(filter.key, e.target.value)}
                    style={{
                      padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                      border: '1px solid var(--sap-border-color)',
                      borderRadius: 'var(--sap-border-radius)',
                      fontSize: 'var(--sap-font-size-small)',
                      backgroundColor: 'var(--sap-background-color)'
                    }}
                  >
                    <option value="">{filter.label}</option>
                    {filter.options?.map(option => (
                      <option key={option.value} value={option.value}>
                        {option.label}
                      </option>
                    ))}
                  </select>
                )}
              </div>
            ))}

            <div style={{
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              {filteredData.length} of {data.data.length} items
            </div>
          </div>
        </div>

        {/* Table */}
        <div style={{ flex: 1, overflow: 'auto' }}>
          {isLoading ? (
            <div style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              padding: 'var(--sap-space-xl)',
              color: 'var(--sap-text-color-secondary)'
            }}>
              <RefreshCw size={20} style={{ animation: 'spin 1s linear infinite', marginRight: '8px' }} />
              Loading data...
            </div>
          ) : (
            <table style={{
              width: '100%',
              borderCollapse: 'collapse',
              fontSize: 'var(--sap-font-size-small)'
            }}>
              <thead>
                <tr style={{ backgroundColor: 'var(--sap-background-color-secondary)' }}>
                  {data.columns.map(column => (
                    <th
                      key={column.key}
                      onClick={() => column.sortable !== false && handleSort(column.key)}
                      style={{
                        padding: 'var(--sap-space-sm)',
                        textAlign: 'left',
                        borderBottom: '1px solid var(--sap-border-color)',
                        fontWeight: 'var(--sap-font-weight-semibold)',
                        color: 'var(--sap-text-color)',
                        cursor: column.sortable !== false ? 'pointer' : 'default',
                        position: 'relative'
                      }}
                    >
                      {column.label}
                      {sortColumn === column.key && (
                        <span style={{
                          marginLeft: 'var(--sap-space-xs)',
                          fontSize: '10px'
                        }}>
                          {sortDirection === 'asc' ? '↑' : '↓'}
                        </span>
                      )}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {paginatedData.map((item, index) => (
                  <tr
                    key={index}
                    style={{
                      borderBottom: '1px solid var(--sap-border-color)',
                      backgroundColor: index % 2 === 0 ? 'transparent' : 'var(--sap-background-color-secondary)'
                    }}
                  >
                    {data.columns.map(column => (
                      <td
                        key={column.key}
                        style={{
                          padding: 'var(--sap-space-sm)',
                          color: 'var(--sap-text-color)'
                        }}
                      >
                        {formatCellValue(item[column.key], column.type)}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>

        {/* Pagination */}
        {totalPages > 1 && (
          <div style={{
            padding: 'var(--sap-space-md)',
            borderTop: '1px solid var(--sap-border-color)',
            display: 'flex',
            justifyContent: 'center',
            gap: 'var(--sap-space-xs)'
          }}>
            <button
              onClick={() => setCurrentPage(Math.max(1, currentPage - 1))}
              disabled={currentPage === 1}
              style={{
                padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                backgroundColor: 'var(--sap-background-color)',
                color: 'var(--sap-text-color)',
                cursor: currentPage === 1 ? 'not-allowed' : 'pointer',
                opacity: currentPage === 1 ? 0.5 : 1
              }}
            >
              Previous
            </button>

            <span style={{
              padding: 'var(--sap-space-xs) var(--sap-space-sm)',
              fontSize: 'var(--sap-font-size-small)',
              color: 'var(--sap-text-color-secondary)',
              display: 'flex',
              alignItems: 'center'
            }}>
              Page {currentPage} of {totalPages}
            </span>

            <button
              onClick={() => setCurrentPage(Math.min(totalPages, currentPage + 1))}
              disabled={currentPage === totalPages}
              style={{
                padding: 'var(--sap-space-xs) var(--sap-space-sm)',
                border: '1px solid var(--sap-border-color)',
                borderRadius: 'var(--sap-border-radius)',
                backgroundColor: 'var(--sap-background-color)',
                color: 'var(--sap-text-color)',
                cursor: currentPage === totalPages ? 'not-allowed' : 'pointer',
                opacity: currentPage === totalPages ? 0.5 : 1
              }}
            >
              Next
            </button>
          </div>
        )}
      </div>

      <style>{`
        @keyframes spin {
          from { transform: rotate(0deg); }
          to { transform: rotate(360deg); }
        }
      `}</style>
    </div>
  );
};

export default DrillDownModal;