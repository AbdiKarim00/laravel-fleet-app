import React, { useState, useEffect, useRef } from 'react';
import { User, Car, Users, FileText, Settings, Clock, ArrowRight } from 'lucide-react';
import { Link } from '@inertiajs/react';

export interface SearchResult {
  id: string;
  title: string;
  subtitle?: string;
  category: 'users' | 'vehicles' | 'drivers' | 'reports' | 'settings' | 'recent';
  url: string;
  icon?: React.ReactNode;
  metadata?: string;
}

interface SearchResultsProps {
  results: SearchResult[];
  isLoading: boolean;
  query: string;
  onResultClick?: (result: SearchResult) => void;
  onClose?: () => void;
  isVisible: boolean;
}

const categoryConfig = {
  users: { label: 'Users', icon: <Users size={16} />, color: 'text-blue-600' },
  vehicles: { label: 'Vehicles', icon: <Car size={16} />, color: 'text-green-600' },
  drivers: { label: 'Drivers', icon: <User size={16} />, color: 'text-purple-600' },
  reports: { label: 'Reports', icon: <FileText size={16} />, color: 'text-orange-600' },
  settings: { label: 'Settings', icon: <Settings size={16} />, color: 'text-gray-600' },
  recent: { label: 'Recent Searches', icon: <Clock size={16} />, color: 'text-gray-500' },
};

export default function SearchResults({
  results,
  isLoading,
  query,
  onResultClick,
  onClose,
  isVisible,
}: SearchResultsProps) {
  const [selectedIndex, setSelectedIndex] = useState(-1);
  const resultsRef = useRef<HTMLDivElement>(null);
  const resultItemRefs = useRef<(HTMLAnchorElement | null)[]>([]);

  // Group results by category
  const groupedResults = results.reduce(
    (acc, result) => {
      if (!acc[result.category]) {
        acc[result.category] = [];
      }
      acc[result.category].push(result);
      return acc;
    },
    {} as Record<string, SearchResult[]>
  );

  // Reset selection when results change
  useEffect(() => {
    setSelectedIndex(-1);
    resultItemRefs.current = [];
  }, [results]);

  // Keyboard navigation
  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if (!isVisible) return;

      switch (e.key) {
        case 'ArrowDown':
          e.preventDefault();
          setSelectedIndex(prev => (prev < results.length - 1 ? prev + 1 : prev));
          break;
        case 'ArrowUp':
          e.preventDefault();
          setSelectedIndex(prev => (prev > 0 ? prev - 1 : -1));
          break;
        case 'Enter':
          e.preventDefault();
          if (selectedIndex >= 0 && results[selectedIndex]) {
            handleResultClick(results[selectedIndex]);
          }
          break;
        case 'Escape':
          onClose?.();
          break;
      }
    };

    document.addEventListener('keydown', handleKeyDown);
    return () => document.removeEventListener('keydown', handleKeyDown);
  }, [isVisible, selectedIndex, results, onClose]);

  // Scroll selected item into view
  useEffect(() => {
    if (selectedIndex >= 0 && resultItemRefs.current[selectedIndex]) {
      resultItemRefs.current[selectedIndex]?.scrollIntoView({
        behavior: 'smooth',
        block: 'nearest',
      });
    }
  }, [selectedIndex]);

  const handleResultClick = (result: SearchResult) => {
    onResultClick?.(result);
    onClose?.();
  };

  const highlightText = (text: string, query: string) => {
    if (!query.trim()) return text;

    const regex = new RegExp(`(${query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
    const parts = text.split(regex);

    return parts.map((part, index) =>
      regex.test(part) ? (
        <mark key={index} className='bg-yellow-200 text-yellow-900 px-0.5 rounded'>
          {part}
        </mark>
      ) : (
        part
      )
    );
  };

  if (!isVisible) return null;

  return (
    <div className='search-results-dropdown'>
      <div ref={resultsRef} className='search-results-container'>
        {isLoading ? (
          <div className='search-loading'>
            <div className='loading-spinner'></div>
            <span>Searching...</span>
          </div>
        ) : results.length === 0 ? (
          <div className='search-no-results'>
            <div className='no-results-icon'>🔍</div>
            <p className='no-results-title'>No results found</p>
            <p className='no-results-subtitle'>
              Try searching for users, vehicles, drivers, or reports
            </p>
          </div>
        ) : (
          <div className='search-results-list'>
            {Object.entries(groupedResults).map(([category, categoryResults]) => {
              const config = categoryConfig[category as keyof typeof categoryConfig];
              let currentIndex = 0;

              // Calculate the starting index for this category
              for (const [cat, catResults] of Object.entries(groupedResults)) {
                if (cat === category) break;
                currentIndex += catResults.length;
              }

              return (
                <div key={category} className='search-category'>
                  <div className='search-category-header'>
                    <span className={`search-category-icon ${config.color}`}>{config.icon}</span>
                    <span className='search-category-label'>{config.label}</span>
                    <span className='search-category-count'>{categoryResults.length}</span>
                  </div>
                  <div className='search-category-results'>
                    {categoryResults.map((result, index) => {
                      const globalIndex = currentIndex + index;
                      return (
                        <Link
                          key={result.id}
                          href={result.url}
                          ref={el => (resultItemRefs.current[globalIndex] = el)}
                          className={`search-result-item ${
                            selectedIndex === globalIndex ? 'selected' : ''
                          }`}
                          onClick={() => handleResultClick(result)}
                        >
                          <div className='search-result-content'>
                            <div className='search-result-main'>
                              <span className='search-result-title'>
                                {highlightText(result.title, query)}
                              </span>
                              {result.subtitle && (
                                <span className='search-result-subtitle'>
                                  {highlightText(result.subtitle, query)}
                                </span>
                              )}
                            </div>
                            {result.metadata && (
                              <span className='search-result-metadata'>{result.metadata}</span>
                            )}
                          </div>
                          <ArrowRight size={14} className='search-result-arrow' />
                        </Link>
                      );
                    })}
                  </div>
                </div>
              );
            })}
          </div>
        )}

        {!isLoading && results.length > 0 && (
          <div className='search-results-footer'>
            <div className='search-keyboard-hints'>
              <span className='keyboard-hint'>
                <kbd>↑</kbd>
                <kbd>↓</kbd> Navigate
              </span>
              <span className='keyboard-hint'>
                <kbd>Enter</kbd> Select
              </span>
              <span className='keyboard-hint'>
                <kbd>Esc</kbd> Close
              </span>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
