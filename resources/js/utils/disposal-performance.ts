// Performance Optimization Utilities for Disposal Management

import { useMemo, useCallback } from 'react';
import type { 
  DisposalEvaluation, 
  ApprovalItem, 
  AssetValuation, 
  Document,
  FilterOptions 
} from '@/types/disposal';

/**
 * Debounce function for search inputs
 */
export function debounce<T extends (...args: any[]) => any>(
  func: T,
  wait: number
): (...args: Parameters<T>) => void {
  let timeout: NodeJS.Timeout;
  return (...args: Parameters<T>) => {
    clearTimeout(timeout);
    timeout = setTimeout(() => func(...args), wait);
  };
}

/**
 * Memoized search filter for evaluations
 */
export const useEvaluationFilter = (
  evaluations: DisposalEvaluation[],
  filters: FilterOptions
) => {
  return useMemo(() => {
    if (!filters.search && !filters.status && !filters.type) {
      return evaluations;
    }

    return evaluations.filter(evaluation => {
      const matchesSearch = !filters.search || 
        evaluation.vehicle.registration_number.toLowerCase().includes(filters.search.toLowerCase()) ||
        evaluation.vehicle.make_model.toLowerCase().includes(filters.search.toLowerCase()) ||
        evaluation.evaluator.name.toLowerCase().includes(filters.search.toLowerCase());

      const matchesStatus = !filters.status || evaluation.status === filters.status;
      const matchesType = !filters.type || evaluation.evaluation_type === filters.type;

      return matchesSearch && matchesStatus && matchesType;
    });
  }, [evaluations, filters.search, filters.status, filters.type]);
};

/**
 * Memoized search filter for approvals
 */
export const useApprovalFilter = (
  approvals: ApprovalItem[],
  filters: FilterOptions
) => {
  return useMemo(() => {
    if (!filters.search && !filters.status && !filters.type) {
      return approvals;
    }

    return approvals.filter(approval => {
      const matchesSearch = !filters.search || 
        approval.vehicle.registration_number.toLowerCase().includes(filters.search.toLowerCase()) ||
        approval.vehicle.make_model.toLowerCase().includes(filters.search.toLowerCase()) ||
        approval.submitted_by.name.toLowerCase().includes(filters.search.toLowerCase());

      const matchesStatus = !filters.status || approval.status === filters.status;
      const matchesType = !filters.type || approval.type === filters.type;

      return matchesSearch && matchesStatus && matchesType;
    });
  }, [approvals, filters.search, filters.status, filters.type]);
};

/**
 * Memoized search filter for valuations
 */
export const useValuationFilter = (
  valuations: AssetValuation[],
  filters: FilterOptions
) => {
  return useMemo(() => {
    if (!filters.search && !filters.status && !filters.type) {
      return valuations;
    }

    return valuations.filter(valuation => {
      const matchesSearch = !filters.search || 
        valuation.vehicle.registration_number.toLowerCase().includes(filters.search.toLowerCase()) ||
        valuation.vehicle.make_model.toLowerCase().includes(filters.search.toLowerCase()) ||
        valuation.valuator.name.toLowerCase().includes(filters.search.toLowerCase());

      const matchesStatus = !filters.status || valuation.status === filters.status;
      const matchesType = !filters.type || valuation.valuation_type === filters.type;

      return matchesSearch && matchesStatus && matchesType;
    });
  }, [valuations, filters.search, filters.status, filters.type]);
};

/**
 * Memoized search filter for documents
 */
export const useDocumentFilter = (
  documents: Document[],
  filters: FilterOptions
) => {
  return useMemo(() => {
    if (!filters.search && !filters.status && !filters.type && !filters.category) {
      return documents;
    }

    return documents.filter(document => {
      const matchesSearch = !filters.search || 
        document.title.toLowerCase().includes(filters.search.toLowerCase()) ||
        document.file_name.toLowerCase().includes(filters.search.toLowerCase()) ||
        document.uploaded_by.name.toLowerCase().includes(filters.search.toLowerCase()) ||
        document.tags.some(tag => tag.toLowerCase().includes(filters.search.toLowerCase()));

      const matchesStatus = !filters.status || document.status === filters.status;
      const matchesType = !filters.type || document.document_type === filters.type;
      const matchesCategory = !filters.category || document.category === filters.category;

      return matchesSearch && matchesStatus && matchesType && matchesCategory;
    });
  }, [documents, filters.search, filters.status, filters.type, filters.category]);
};

/**
 * Memoized sorting function
 */
export const useSortedData = <T extends Record<string, any>>(
  data: T[],
  sortField?: string,
  sortDirection?: 'asc' | 'desc'
) => {
  return useMemo(() => {
    if (!sortField || !sortDirection) {
      return data;
    }

    return [...data].sort((a, b) => {
      const aValue = getNestedValue(a, sortField);
      const bValue = getNestedValue(b, sortField);

      if (aValue === bValue) return 0;

      const comparison = aValue < bValue ? -1 : 1;
      return sortDirection === 'asc' ? comparison : -comparison;
    });
  }, [data, sortField, sortDirection]);
};

/**
 * Get nested object value by dot notation
 */
function getNestedValue(obj: any, path: string): any {
  return path.split('.').reduce((current, key) => current?.[key], obj);
}

/**
 * Memoized pagination
 */
export const usePagination = <T>(
  data: T[],
  currentPage: number,
  itemsPerPage: number
) => {
  return useMemo(() => {
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = startIndex + itemsPerPage;
    
    return {
      items: data.slice(startIndex, endIndex),
      totalPages: Math.ceil(data.length / itemsPerPage),
      totalItems: data.length,
      hasNextPage: endIndex < data.length,
      hasPreviousPage: currentPage > 1,
    };
  }, [data, currentPage, itemsPerPage]);
};

/**
 * Optimized file size formatter
 */
export const formatFileSize = (bytes: number): string => {
  if (bytes === 0) return '0 Bytes';
  
  const k = 1024;
  const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  
  return `${parseFloat((bytes / Math.pow(k, i)).toFixed(2))} ${sizes[i]}`;
};

/**
 * Optimized date formatter
 */
export const formatDate = (dateString: string, options?: Intl.DateTimeFormatOptions): string => {
  try {
    const date = new Date(dateString);
    return date.toLocaleDateString(undefined, options);
  } catch {
    return 'Invalid Date';
  }
};

/**
 * Optimized currency formatter
 */
export const formatCurrency = (amount: number, currency = 'USD'): string => {
  try {
    return new Intl.NumberFormat(undefined, {
      style: 'currency',
      currency,
      minimumFractionDigits: 0,
      maximumFractionDigits: 0,
    }).format(amount);
  } catch {
    return `$${amount.toLocaleString()}`;
  }
};

/**
 * Memoized status color getter
 */
export const useStatusColor = () => {
  return useCallback((status: string): string => {
    const colorMap: Record<string, string> = {
      pending: '#f59e0b',
      approved: '#10b981',
      rejected: '#ef4444',
      completed: '#059669',
      expired: '#dc2626',
      active: '#10b981',
      draft: '#6b7280',
      overdue: '#dc2626',
      compliant: '#10b981',
      non_compliant: '#ef4444',
      under_review: '#f59e0b',
      not_applicable: '#6b7280',
    };
    
    return colorMap[status] || '#6b7280';
  }, []);
};

/**
 * Memoized priority color getter
 */
export const usePriorityColor = () => {
  return useCallback((priority: string): string => {
    const colorMap: Record<string, string> = {
      low: '#6b7280',
      normal: '#10b981',
      high: '#f59e0b',
      urgent: '#ef4444',
      critical: '#dc2626',
    };
    
    return colorMap[priority] || '#6b7280';
  }, []);
};

/**
 * Optimized confidence level color
 */
export const getConfidenceColor = (level: number): string => {
  if (level >= 90) return '#10b981';
  if (level >= 75) return '#f59e0b';
  return '#ef4444';
};

/**
 * Batch processing utility for large datasets
 */
export const processBatch = <T, R>(
  items: T[],
  processor: (item: T) => R,
  batchSize = 100
): Promise<R[]> => {
  return new Promise((resolve) => {
    const results: R[] = [];
    let currentIndex = 0;

    const processBatch = () => {
      const endIndex = Math.min(currentIndex + batchSize, items.length);
      
      for (let i = currentIndex; i < endIndex; i++) {
        results.push(processor(items[i]));
      }
      
      currentIndex = endIndex;
      
      if (currentIndex < items.length) {
        // Use setTimeout to prevent blocking the main thread
        setTimeout(processBatch, 0);
      } else {
        resolve(results);
      }
    };

    processBatch();
  });
};

/**
 * Virtual scrolling helper for large lists
 */
export const useVirtualScrolling = (
  itemCount: number,
  itemHeight: number,
  containerHeight: number,
  scrollTop: number
) => {
  return useMemo(() => {
    const visibleItemCount = Math.ceil(containerHeight / itemHeight);
    const startIndex = Math.floor(scrollTop / itemHeight);
    const endIndex = Math.min(startIndex + visibleItemCount + 1, itemCount);
    
    return {
      startIndex: Math.max(0, startIndex),
      endIndex,
      visibleItemCount,
      totalHeight: itemCount * itemHeight,
      offsetY: startIndex * itemHeight,
    };
  }, [itemCount, itemHeight, containerHeight, scrollTop]);
};

/**
 * Memoized search highlighting
 */
export const useHighlightSearch = () => {
  return useCallback((text: string, searchTerm: string): string => {
    if (!searchTerm.trim()) return text;
    
    const regex = new RegExp(`(${searchTerm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
    return text.replace(regex, '<mark>$1</mark>');
  }, []);
};

/**
 * Performance monitoring hook
 */
export const usePerformanceMonitor = (componentName: string) => {
  const startTime = useMemo(() => performance.now(), []);
  
  return useCallback(() => {
    const endTime = performance.now();
    const renderTime = endTime - startTime;
    
    if (renderTime > 100) {
      console.warn(`${componentName} took ${renderTime.toFixed(2)}ms to render`);
    }
    
    return renderTime;
  }, [componentName, startTime]);
};

/**
 * Optimized image loading
 */
export const useOptimizedImage = (src: string, placeholder?: string) => {
  return useMemo(() => {
    const img = new Image();
    img.src = src;
    
    return {
      src: img.complete ? src : placeholder || '',
      loading: !img.complete,
    };
  }, [src, placeholder]);
};

/**
 * Memory-efficient data caching
 */
class LRUCache<K, V> {
  private cache = new Map<K, V>();
  private maxSize: number;

  constructor(maxSize = 100) {
    this.maxSize = maxSize;
  }

  get(key: K): V | undefined {
    if (this.cache.has(key)) {
      const value = this.cache.get(key)!;
      // Move to end (most recently used)
      this.cache.delete(key);
      this.cache.set(key, value);
      return value;
    }
    return undefined;
  }

  set(key: K, value: V): void {
    if (this.cache.has(key)) {
      this.cache.delete(key);
    } else if (this.cache.size >= this.maxSize) {
      // Remove least recently used (first item)
      const firstKey = this.cache.keys().next().value;
      this.cache.delete(firstKey);
    }
    this.cache.set(key, value);
  }

  clear(): void {
    this.cache.clear();
  }
}

export const dataCache = new LRUCache<string, any>(50);

/**
 * Optimized data fetching with caching
 */
export const useCachedData = <T>(key: string, fetcher: () => Promise<T>) => {
  return useMemo(async () => {
    const cached = dataCache.get(key);
    if (cached) {
      return cached as T;
    }

    const data = await fetcher();
    dataCache.set(key, data);
    return data;
  }, [key, fetcher]);
};