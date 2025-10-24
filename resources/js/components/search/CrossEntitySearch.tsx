import React, { useState, useEffect, useRef } from 'react';
import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import {
  SAPInput,
  SAPButton,
  SAPBadge,
  SAPCard,
} from '@/components/sap';
import SearchResultHighlighter from './SearchResultHighlighter';
import {
  Search,
  Users,
  Wrench,
  FileText,
  Briefcase,
  MapPin,
  Phone,
  Mail,
  Calendar,
  Star,
  ExternalLink,
  Loader2,
} from 'lucide-react';

interface SearchResult {
  id: number;
  type: 'service_provider' | 'work_order' | 'document';
  title: string;
  subtitle?: string;
  description?: string;
  metadata?: Record<string, any>;
  url?: string;
  relevance_score?: number;
  created_at?: string;
  updated_at?: string;
}

interface CrossEntitySearchProps {
  placeholder?: string;
  className?: string;
  onResultSelect?: (result: SearchResult) => void;
  showCategories?: boolean;
  maxResults?: number;
  minSearchLength?: number;
}

const ENTITY_CONFIGS = {
  service_provider: {
    icon: Users,
    label: 'Service Providers',
    color: 'var(--sap-text-primary)',
    bgColor: 'var(--sap-background-primary-subtle)',
  },
  work_order: {
    icon: Wrench,
    label: 'Work Orders',
    color: 'var(--sap-text-success)',
    bgColor: 'var(--sap-background-success-subtle)',
  },
  document: {
    icon: FileText,
    label: 'Documents',
    color: 'var(--sap-text-warning)',
    bgColor: 'var(--sap-background-warning-subtle)',
  },
};

export default function CrossEntitySearch({
  placeholder = 'Search across all entities...',
  className = '',
  onResultSelect,
  showCategories = true,
  maxResults = 20,
  minSearchLength = 2,
}: CrossEntitySearchProps) {
  const [searchTerm, setSearchTerm] = useState('');
  const [results, setResults] = useState<SearchResult[]>([]);
  const [isLoading, setIsLoading] = useState(false);
  const [isOpen, setIsOpen] = useState(false);
  const [selectedIndex, setSelectedIndex] = useState(-1);
  const [categories, setCategories] = useState<Record<string, number>>({});

  const searchRef = useRef<HTMLDivElement>(null);
  const inputRef = useRef<HTMLInputElement>(null);
  const resultsRef = useRef<HTMLDivElement>(null);
  const debounceRef = useRef<NodeJS.Timeout>();

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (searchRef.current && !searchRef.current.contains(event.target as Node)) {
        setIsOpen(false);
        setSelectedIndex(-1);
      }
    };

    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  useEffect(() => {
    if (searchTerm.length >= minSearchLength) {
      // Debounce search
      if (debounceRef.current) {
        clearTimeout(debounceRef.current);
      }
      
      debounceRef.current = setTimeout(() => {
        performSearch(searchTerm);
      }, 300);
    } else {
      setResults([]);
      setCategories({});
      setIsOpen(false);
    }

    return () => {
      if (debounceRef.current) {
        clearTimeout(debounceRef.current);
      }
    };
  }, [searchTerm, minSearchLength]);

  const performSearch = async (term: string) => {
    if (!term.trim()) return;

    setIsLoading(true);
    try {
      const response = await fetch('/api/cross-entity-search', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        },
        body: JSON.stringify({
          query: term,
          max_results: maxResults,
          include_categories: showCategories,
        }),
      });

      const data = await response.json();

      if (data.success) {
        setResults(data.results || []);
        setCategories(data.categories || {});
        setIsOpen(true);
        setSelectedIndex(-1);
      } else {
        toast.error('Search failed');
      }
    } catch (error) {
      toast.error('Search failed');
    } finally {
      setIsLoading(false);
    }
  };

  const handleInputChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    setSearchTerm(e.target.value);
  };

  const handleKeyDown = (e: React.KeyboardEvent) => {
    if (!isOpen || results.length === 0) return;

    switch (e.key) {
      case 'ArrowDown':
        e.preventDefault();
        setSelectedIndex(prev => 
          prev < results.length - 1 ? prev + 1 : prev
        );
        break;
      case 'ArrowUp':
        e.preventDefault();
        setSelectedIndex(prev => prev > 0 ? prev - 1 : -1);
        break;
      case 'Enter':
        e.preventDefault();
        if (selectedIndex >= 0 && selectedIndex < results.length) {
          handleResultSelect(results[selectedIndex]);
        }
        break;
      case 'Escape':
        setIsOpen(false);
        setSelectedIndex(-1);
        inputRef.current?.blur();
        break;
    }
  };

  const handleResultSelect = (result: SearchResult) => {
    setIsOpen(false);
    setSelectedIndex(-1);
    
    if (onResultSelect) {
      onResultSelect(result);
    } else if (result.url) {
      router.visit(result.url);
    }
  };

  const getEntityIcon = (type: string) => {
    const config = ENTITY_CONFIGS[type as keyof typeof ENTITY_CONFIGS];
    return config ? config.icon : FileText;
  };

  const getEntityConfig = (type: string) => {
    return ENTITY_CONFIGS[type as keyof typeof ENTITY_CONFIGS] || ENTITY_CONFIGS.document;
  };

  const formatMetadata = (result: SearchResult) => {
    const metadata = result.metadata || {};
    const items = [];

    if (result.type === 'service_provider') {
      if (metadata.location) items.push({ icon: MapPin, text: metadata.location });
      if (metadata.phone) items.push({ icon: Phone, text: metadata.phone });
      if (metadata.email) items.push({ icon: Mail, text: metadata.email });
      if (metadata.average_rating) {
        items.push({ 
          icon: Star, 
          text: `${metadata.average_rating.toFixed(1)} rating` 
        });
      }
    } else if (result.type === 'work_order') {
      if (metadata.status) items.push({ icon: Briefcase, text: metadata.status });
      if (metadata.service_provider) items.push({ icon: Users, text: metadata.service_provider });
      if (metadata.vehicle) items.push({ icon: Wrench, text: metadata.vehicle });
    } else if (result.type === 'document') {
      if (metadata.document_type) items.push({ icon: FileText, text: metadata.document_type });
      if (metadata.file_size) items.push({ icon: FileText, text: formatFileSize(metadata.file_size) });
    }

    if (result.created_at) {
      items.push({ 
        icon: Calendar, 
        text: new Date(result.created_at).toLocaleDateString() 
      });
    }

    return items.slice(0, 3); // Limit to 3 items
  };

  const formatFileSize = (bytes: number): string => {
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    if (bytes === 0) return '0 Bytes';
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return Math.round(bytes / Math.pow(1024, i) * 100) / 100 + ' ' + sizes[i];
  };

  const groupedResults = results.reduce((groups, result) => {
    const type = result.type;
    if (!groups[type]) groups[type] = [];
    groups[type].push(result);
    return groups;
  }, {} as Record<string, SearchResult[]>);

  return (
    <div ref={searchRef} className={`cross-entity-search ${className}`} style={{ position: 'relative' }}>
      {/* Search Input */}
      <div style={{ position: 'relative' }}>
        <SAPInput
          ref={inputRef}
          value={searchTerm}
          onChange={handleInputChange}
          onKeyDown={handleKeyDown}
          placeholder={placeholder}
          style={{
            paddingLeft: '40px',
            paddingRight: isLoading ? '40px' : '12px',
          }}
        />
        
        {/* Search Icon */}
        <Search
          size={16}
          style={{
            position: 'absolute',
            left: '12px',
            top: '50%',
            transform: 'translateY(-50%)',
            color: 'var(--auth-gray-500)',
          }}
        />
        
        {/* Loading Spinner */}
        {isLoading && (
          <Loader2
            size={16}
            style={{
              position: 'absolute',
              right: '12px',
              top: '50%',
              transform: 'translateY(-50%)',
              color: 'var(--auth-gray-500)',
              animation: 'spin 1s linear infinite',
            }}
          />
        )}
      </div>

      {/* Search Results Dropdown */}
      {isOpen && (results.length > 0 || isLoading) && (
        <div
          ref={resultsRef}
          style={{
            position: 'absolute',
            top: '100%',
            left: 0,
            right: 0,
            zIndex: 1000,
            marginTop: 'var(--sap-space-xs)',
            backgroundColor: 'var(--sap-background-level-0)',
            border: '1px solid var(--sap-border-color)',
            borderRadius: 'var(--sap-border-radius)',
            boxShadow: 'var(--sap-shadow-level-2)',
            maxHeight: '400px',
            overflowY: 'auto',
          }}
        >
          {/* Category Summary */}
          {showCategories && Object.keys(categories).length > 0 && (
            <div style={{
              padding: 'var(--sap-space-sm) var(--sap-space-md)',
              borderBottom: '1px solid var(--sap-border-color)',
              backgroundColor: 'var(--sap-background-level-1)',
            }}>
              <div style={{ display: 'flex', gap: 'var(--sap-space-sm)', flexWrap: 'wrap' }}>
                {Object.entries(categories).map(([type, count]) => {
                  const config = getEntityConfig(type);
                  const Icon = config.icon;
                  return (
                    <SAPBadge
                      key={type}
                      variant="neutral"
                      style={{
                        display: 'flex',
                        alignItems: 'center',
                        gap: 'var(--sap-space-xs)',
                      }}
                    >
                      <Icon size={12} />
                      {count} {config.label}
                    </SAPBadge>
                  );
                })}
              </div>
            </div>
          )}

          {/* Results */}
          <div style={{ padding: 'var(--sap-space-xs)' }}>
            {Object.entries(groupedResults).map(([type, typeResults]) => {
              const config = getEntityConfig(type);
              const Icon = config.icon;

              return (
                <div key={type}>
                  {/* Type Header */}
                  {showCategories && Object.keys(groupedResults).length > 1 && (
                    <div style={{
                      padding: 'var(--sap-space-sm) var(--sap-space-md)',
                      fontSize: 'var(--sap-font-caption)',
                      fontWeight: 'var(--auth-font-semibold)',
                      color: config.color,
                      backgroundColor: config.bgColor,
                      margin: 'var(--sap-space-xs) 0',
                      borderRadius: 'var(--sap-border-radius-sm)',
                      display: 'flex',
                      alignItems: 'center',
                      gap: 'var(--sap-space-xs)',
                    }}>
                      <Icon size={14} />
                      {config.label}
                    </div>
                  )}

                  {/* Results for this type */}
                  {typeResults.map((result, index) => {
                    const globalIndex = results.indexOf(result);
                    const isSelected = globalIndex === selectedIndex;
                    const metadata = formatMetadata(result);

                    return (
                      <div
                        key={`${result.type}-${result.id}`}
                        onClick={() => handleResultSelect(result)}
                        style={{
                          padding: 'var(--sap-space-md)',
                          margin: 'var(--sap-space-xs) 0',
                          borderRadius: 'var(--sap-border-radius)',
                          cursor: 'pointer',
                          backgroundColor: isSelected ? 'var(--sap-background-level-2)' : 'transparent',
                          border: isSelected ? '1px solid var(--sap-border-color-primary)' : '1px solid transparent',
                          transition: 'all 0.2s ease',
                        }}
                        onMouseEnter={() => setSelectedIndex(globalIndex)}
                      >
                        <div style={{
                          display: 'flex',
                          alignItems: 'flex-start',
                          gap: 'var(--sap-space-sm)',
                        }}>
                          <Icon
                            size={16}
                            style={{
                              color: config.color,
                              marginTop: '2px',
                              flexShrink: 0,
                            }}
                          />
                          
                          <div style={{ flex: 1, minWidth: 0 }}>
                            {/* Title */}
                            <div style={{
                              fontWeight: 'var(--auth-font-semibold)',
                              color: 'var(--auth-gray-800)',
                              marginBottom: '2px',
                            }}>
                              <SearchResultHighlighter
                                text={result.title}
                                searchTerm={searchTerm}
                              />
                            </div>

                            {/* Subtitle */}
                            {result.subtitle && (
                              <div style={{
                                fontSize: 'var(--sap-font-caption)',
                                color: 'var(--auth-gray-600)',
                                marginBottom: '4px',
                              }}>
                                <SearchResultHighlighter
                                  text={result.subtitle}
                                  searchTerm={searchTerm}
                                />
                              </div>
                            )}

                            {/* Description */}
                            {result.description && (
                              <div style={{
                                fontSize: 'var(--sap-font-caption)',
                                color: 'var(--auth-gray-600)',
                                marginBottom: '8px',
                                lineHeight: 1.4,
                              }}>
                                <SearchResultHighlighter
                                  text={result.description.length > 100 
                                    ? result.description.substring(0, 100) + '...'
                                    : result.description
                                  }
                                  searchTerm={searchTerm}
                                />
                              </div>
                            )}

                            {/* Metadata */}
                            {metadata.length > 0 && (
                              <div style={{
                                display: 'flex',
                                gap: 'var(--sap-space-md)',
                                flexWrap: 'wrap',
                              }}>
                                {metadata.map((item, metaIndex) => {
                                  const MetaIcon = item.icon;
                                  return (
                                    <div
                                      key={metaIndex}
                                      style={{
                                        display: 'flex',
                                        alignItems: 'center',
                                        gap: 'var(--sap-space-xs)',
                                        fontSize: 'var(--sap-font-caption)',
                                        color: 'var(--auth-gray-500)',
                                      }}
                                    >
                                      <MetaIcon size={12} />
                                      <span>{item.text}</span>
                                    </div>
                                  );
                                })}
                              </div>
                            )}
                          </div>

                          {/* Relevance Score */}
                          {result.relevance_score && (
                            <div style={{
                              fontSize: 'var(--sap-font-caption)',
                              color: 'var(--auth-gray-500)',
                              flexShrink: 0,
                            }}>
                              {Math.round(result.relevance_score * 100)}%
                            </div>
                          )}

                          {/* External Link Icon */}
                          <ExternalLink
                            size={12}
                            style={{
                              color: 'var(--auth-gray-400)',
                              flexShrink: 0,
                            }}
                          />
                        </div>
                      </div>
                    );
                  })}
                </div>
              );
            })}
          </div>

          {/* No Results */}
          {!isLoading && results.length === 0 && searchTerm.length >= minSearchLength && (
            <div style={{
              padding: 'var(--sap-space-xl)',
              textAlign: 'center',
              color: 'var(--auth-gray-500)',
            }}>
              <Search size={32} style={{ marginBottom: 'var(--sap-space-sm)', opacity: 0.5 }} />
              <div>No results found for "{searchTerm}"</div>
              <div style={{ fontSize: 'var(--sap-font-caption)', marginTop: 'var(--sap-space-xs)' }}>
                Try different keywords or check spelling
              </div>
            </div>
          )}
        </div>
      )}

      <style jsx>{`
        @keyframes spin {
          from { transform: rotate(0deg); }
          to { transform: rotate(360deg); }
        }
      `}</style>
    </div>
  );
}