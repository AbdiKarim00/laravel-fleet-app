import React, { ReactNode } from 'react';
import SAPTable from '@/components/sap/SAPTable';
import { SAPPagination } from '@/components/sap/SAPPagination';

interface SAPTableColumn {
  key: string;
  label: string | ReactNode;
  width?: string;
  align?: 'left' | 'center' | 'right';
  render?: (value: any, row: any) => ReactNode;
  sortable?: boolean;
  sortKey?: string;
}

interface DataTableColumn<T> extends Omit<SAPTableColumn, 'render'> {
  render?: (item: T) => ReactNode;
}

interface DataTableProps<T> {
  data: {
    data: T[];
    links: any;
    meta: any;
  };
  columns: DataTableColumn<T>[];
  filters?: Record<string, string>;
  onSort?: (column: string) => void;
  onPageChange?: (url: string) => void;
  currentPage?: number;
  sortColumn?: string;
  sortDirection?: 'asc' | 'desc';
  loading?: boolean;
  emptyMessage?: string;
  className?: string;
}

export function DataTable<T>({
  data,
  columns,
  filters = {},
  onSort,
  onPageChange,
  currentPage = 1,
  sortColumn,
  sortDirection,
  loading = false,
  emptyMessage = 'No data available',
  className = '',
}: DataTableProps<T>) {
  const handleSortChange = (key: string, direction: 'asc' | 'desc') => {
    onSort?.(key);
  };

  const handlePageChange = (page: number) => {
    if (data.links && data.links.length > 0) {
      const pageLink = data.links.find((link: any) => link.label === page.toString());
      if (pageLink && pageLink.url && onPageChange) {
        onPageChange(pageLink.url);
      }
    }
  };

  const pagination = data.meta
    ? {
        currentPage: data.meta.current_page || currentPage,
        lastPage: data.meta.last_page || 1,
        perPage: data.meta.per_page || 10,
        total: data.meta.total || 0,
        from: data.meta.from || 1,
        to: data.meta.to || 10,
        onPageChange: handlePageChange,
      }
    : undefined;

  const sort = sortColumn
    ? {
        key: sortColumn,
        direction: sortDirection || 'asc',
      }
    : undefined;

  return (
    <div className={className}>
      <SAPTable
        columns={columns.map(col => ({
          ...col,
          render: col.render ? (value, row) => col.render?.(row) : undefined
        }))}
        data={data.data}
        loading={loading}
        emptyMessage={emptyMessage}
        onSortChange={onSort ? handleSortChange : undefined}
        pagination={pagination}
        sort={sort}
      />
      {pagination && pagination.lastPage > 1 && (
        <div className="mt-4">
          <SAPPagination
            currentPage={pagination.currentPage}
            lastPage={pagination.lastPage}
            total={pagination.total}
            from={pagination.from}
            to={pagination.to}
            perPage={pagination.perPage}
            onPageChange={pagination.onPageChange}
          />
        </div>
      )}
    </div>
  );
}

export type { DataTableColumn };