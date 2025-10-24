import React, { ReactNode } from 'react';

interface SAPTableColumn {
  key: string;
  label: string | ReactNode;
  width?: string;
  align?: 'left' | 'center' | 'right';
  render?: (value: any, row: any) => ReactNode;
  sortable?: boolean;
  sortKey?: string; // if provided, use this key for sorting instead of column key
}

interface SAPTableProps {
  columns: SAPTableColumn[];
  data: any[];
  loading?: boolean;
  emptyMessage?: string;
  emptyIcon?: ReactNode;
  onRowClick?: (row: any) => void;
  className?: string;
  pagination?: {
    currentPage: number;
    lastPage: number;
    perPage: number;
    total: number;
    onPageChange: (page: number) => void;
  };
  sort?: { key: string; direction: 'asc' | 'desc' };
  onSortChange?: (key: string, direction: 'asc' | 'desc') => void;
}

export function SAPTable({ 
  columns, 
  data, 
  loading = false, 
  emptyMessage = 'No data available',
  emptyIcon,
  onRowClick,
  className = '',
  pagination,
  sort,
  onSortChange
}: SAPTableProps) {
  if (loading) {
    return (
      <div className={`sap-table-container ${className}`}>
        <div className="sap-table-loading">
          <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
          <span>Loading...</span>
        </div>
      </div>
    );
  }

  if (data.length === 0) {
    return (
      <div className={`sap-table-container ${className}`}>
        <div className="sap-table-empty">
          {emptyIcon && <div className="sap-table-empty-icon">{emptyIcon}</div>}
          <div className="sap-table-empty-message">{emptyMessage}</div>
        </div>
      </div>
    );
  }

  return (
    <div className={`sap-table-container ${className}`}>
      <table className="sap-table">
        <thead>
          <tr>
            {columns.map((column) => {
              const isSortable = !!column.sortable && !!onSortChange;
              const active = isSortable && sort && (sort.key === (column.sortKey || column.key));
              const nextDirection = active && sort?.direction === 'asc' ? 'desc' : 'asc';
              return (
                <th 
                  key={column.key}
                  style={{ 
                    width: column.width,
                    textAlign: column.align || 'left'
                  }}
                >
                  {isSortable ? (
                    <button
                      type="button"
                      className={`sap-table-sortable ${active ? 'active' : ''}`}
                      onClick={() => onSortChange?.(column.sortKey || column.key, nextDirection)}
                    >
                      <span>{column.label}</span>
                      <span className="sap-table-sort-indicator">
                        {active ? (sort?.direction === 'asc' ? '▲' : '▼') : '↕'}
                      </span>
                    </button>
                  ) : (
                    <span>{column.label}</span>
                  )}
                </th>
              );
            })}
          </tr>
        </thead>
        <tbody>
          {data.map((row, index) => {
            // Add null safety check for each row
            if (!row) {
              console.warn(`SAPTable: Null/undefined row found at index ${index}`);
              return (
                <tr key={`empty-${index}`}>
                  {columns.map((column) => (
                    <td key={column.key} style={{ textAlign: column.align || 'left' }}>
                      <span className="text-gray-400 text-sm">No data</span>
                    </td>
                  ))}
                </tr>
              );
            }
            
            // Debug duplicate IDs
            if (row.id !== undefined) {
              const duplicateIndex = data.findIndex((otherRow, otherIndex) => 
                otherIndex !== index && otherRow && otherRow.id === row.id
              );
              if (duplicateIndex !== -1) {
                console.warn(`SAPTable: Duplicate ID "${row.id}" found at indices ${index} and ${duplicateIndex}`);
              }
            }
            
            return (
              <tr 
                key={row.id ? `row-${row.id}-${index}` : `index-${index}`}
                onClick={() => onRowClick?.(row)}
                className={onRowClick ? 'cursor-pointer' : ''}
              >
                {columns.map((column) => (
                  <td 
                    key={column.key}
                    style={{ textAlign: column.align || 'left' }}
                  >
                    {column.render 
                      ? column.render(row)
                      : (() => {
                          const value = row[column.key];
                          if (value === null || value === undefined) {
                            return '';
                          }
                          if (typeof value === 'object') {
                            // Log the problematic object for debugging
                            console.warn(`SAPTable: Object found in column "${column.key}":`, value, 'Row:', row);
                            
                            // Handle arrays and objects gracefully
                            if (Array.isArray(value)) {
                              return value.length > 0 ? `${value.length} items` : 'None';
                            }
                            
                            // Handle role objects specifically
                            if (value && typeof value === 'object' && 'name' in value) {
                              return String(value.name);
                            }
                            
                            return JSON.stringify(value); // Fallback for other objects
                          }
                          return String(value);
                        })()
                    }
                  </td>
                ))}
              </tr>
            );
          })}
        </tbody>
      </table>
      {pagination && (
        <div className="sap-table-pagination">
          <button
            onClick={() => pagination.onPageChange(pagination.currentPage - 1)}
            disabled={pagination.currentPage === 1}
          >
            Previous
          </button>
          <span>Page {pagination.currentPage} of {pagination.lastPage}</span>
          <button
            onClick={() => pagination.onPageChange(pagination.currentPage + 1)}
            disabled={pagination.currentPage === pagination.lastPage}
          >
            Next
          </button>
        </div>
      )}
    </div>
  );
}

export default SAPTable;