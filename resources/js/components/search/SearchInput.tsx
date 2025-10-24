import React, { useState, useRef, useEffect } from 'react';
import { Search, X } from 'lucide-react';
import SearchResults, { SearchResult } from './SearchResults';

interface SearchInputProps {
  onSearch?: (query: string) => void;
  placeholder?: string;
  className?: string;
  results?: SearchResult[];
  isLoading?: boolean;
}

export default function SearchInput({ 
  onSearch, 
  placeholder = "Search users, vehicles, drivers...",
  className = "",
  results = [],
  isLoading = false
}: SearchInputProps) {
  const [searchOpen, setSearchOpen] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [showResults, setShowResults] = useState(false);
  const searchInputRef = useRef<HTMLInputElement>(null);
  const containerRef = useRef<HTMLDivElement>(null);

  const openSearch = () => {
    setSearchOpen(true);
    setTimeout(() => {
      searchInputRef.current?.focus();
    }, 100);
  };

  const closeSearch = () => {
    setSearchOpen(false);
    setSearchQuery('');
    setShowResults(false);
  };

  const handleSearchSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (searchQuery.trim()) {
      onSearch?.(searchQuery.trim());
    }
  };

  const handleInputChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const value = e.target.value;
    setSearchQuery(value);
    
    // Show/hide results based on query
    if (value.trim().length >= 2) {
      setShowResults(true);
      // Debounced search - trigger search after user stops typing
      const timeoutId = setTimeout(() => {
        onSearch?.(value.trim());
      }, 300);
      
      return () => clearTimeout(timeoutId);
    } else {
      setShowResults(false);
    }
  };

  // Click outside to close
  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (containerRef.current && !containerRef.current.contains(event.target as Node)) {
        if (searchOpen && !showResults) {
          closeSearch();
        } else if (showResults) {
          setShowResults(false);
        }
      }
    };

    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, [searchOpen, showResults]);

  // Keyboard shortcuts
  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      // Don't handle if results are showing (let SearchResults handle it)
      if (showResults) return;
      
      // Ctrl+K or Cmd+K to open search
      if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        openSearch();
      }
      // Escape to close search
      if (e.key === 'Escape' && searchOpen) {
        closeSearch();
      }
    };

    document.addEventListener('keydown', handleKeyDown);
    return () => document.removeEventListener('keydown', handleKeyDown);
  }, [searchOpen, showResults]);

  const handleResultClick = (result: SearchResult) => {
    // Handle result selection
    console.log('Selected result:', result);
    closeSearch();
  };

  return (
    <div ref={containerRef} className={`search-container ${className}`}>
      {!searchOpen ? (
        <button
          className="sap-header-action search-trigger"
          onClick={openSearch}
          aria-label="Search (Ctrl+K)"
          title="Search (Ctrl+K)"
        >
          <Search size={20} />
        </button>
      ) : (
        <div className="search-form-wrapper">
          <form onSubmit={handleSearchSubmit} className="search-form">
            <div className="search-input-container">
              <Search size={16} className="search-input-icon" />
              <input
                ref={searchInputRef}
                type="text"
                value={searchQuery}
                onChange={handleInputChange}
                placeholder={placeholder}
                className="search-input"
                autoComplete="off"
              />
              <button
                type="button"
                onClick={closeSearch}
                className="search-close"
                aria-label="Close search"
              >
                <X size={16} />
              </button>
            </div>
          </form>
          
          <SearchResults
            results={results}
            isLoading={isLoading}
            query={searchQuery}
            onResultClick={handleResultClick}
            onClose={() => setShowResults(false)}
            isVisible={showResults && searchQuery.trim().length >= 2}
          />
        </div>
      )}
    </div>
  );
}