import React from 'react';
import { ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight } from 'lucide-react';
import { SAPButton } from './SAPButton';

interface SAPPaginationProps {
  currentPage: number;
  lastPage: number;
  total: number;
  from: number;
  to: number;
  perPage?: number;
  onPageChange: (page: number) => void;
  className?: string;
}

export function SAPPagination({
  currentPage,
  lastPage,
  total,
  from,
  to,
  perPage = 10,
  onPageChange,
  className = ''
}: SAPPaginationProps) {
  const getVisiblePages = () => {
    const delta = 2;
    const range = [];
    const rangeWithDots = [];

    for (let i = Math.max(2, currentPage - delta); i <= Math.min(lastPage - 1, currentPage + delta); i++) {
      range.push(i);
    }

    if (currentPage - delta > 2) {
      rangeWithDots.push(1, '...');
    } else {
      rangeWithDots.push(1);
    }

    rangeWithDots.push(...range);

    if (currentPage + delta < lastPage - 1) {
      rangeWithDots.push('...', lastPage);
    } else if (lastPage > 1) {
      rangeWithDots.push(lastPage);
    }

    return rangeWithDots;
  };

  if (lastPage <= 1) {
    return null;
  }

  const visiblePages = getVisiblePages();

  return (
    <div className={`sap-pagination ${className}`}>
      <div className="sap-pagination-info">
        <span>
          Showing {from} to {to} of {total} results
        </span>
      </div>

      <div className="sap-pagination-controls">
        {/* First Page */}
        <SAPButton
          variant="secondary"
          size="sm"
          onClick={() => onPageChange(1)}
          disabled={currentPage === 1}
          title="First page"
        >
          <ChevronsLeft size={16} />
        </SAPButton>

        {/* Previous Page */}
        <SAPButton
          variant="secondary"
          size="sm"
          onClick={() => onPageChange(currentPage - 1)}
          disabled={currentPage === 1}
          title="Previous page"
        >
          <ChevronLeft size={16} />
        </SAPButton>

        {/* Page Numbers */}
        <div className="sap-pagination-pages">
          {visiblePages.map((page, index) => (
            <React.Fragment key={index}>
              {page === '...' ? (
                <span className="sap-pagination-dots">...</span>
              ) : (
                <SAPButton
                  variant={currentPage === page ? "primary" : "secondary"}
                  size="sm"
                  onClick={() => onPageChange(page as number)}
                  className={currentPage === page ? "sap-pagination-active" : ""}
                >
                  {page}
                </SAPButton>
              )}
            </React.Fragment>
          ))}
        </div>

        {/* Next Page */}
        <SAPButton
          variant="secondary"
          size="sm"
          onClick={() => onPageChange(currentPage + 1)}
          disabled={currentPage === lastPage}
          title="Next page"
        >
          <ChevronRight size={16} />
        </SAPButton>

        {/* Last Page */}
        <SAPButton
          variant="secondary"
          size="sm"
          onClick={() => onPageChange(lastPage)}
          disabled={currentPage === lastPage}
          title="Last page"
        >
          <ChevronsRight size={16} />
        </SAPButton>
      </div>
    </div>
  );
}

export default SAPPagination;