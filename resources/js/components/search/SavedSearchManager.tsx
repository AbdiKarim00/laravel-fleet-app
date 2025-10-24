import React, { useState, useEffect } from 'react';
import { toast } from 'sonner';
import {
  SAPModal,
  SAPButton,
  SAPInput,
  SAPCheckbox,
  SAPBadge,
  SAPCard,
} from '@/components/sap';
import {
  Save,
  Search,
  Star,
  Share2,
  Edit3,
  Trash2,
  Copy,
  Clock,
  Filter,
  Users,
  Eye,
  MoreHorizontal,
} from 'lucide-react';

interface SavedSearch {
  id: number;
  name: string;
  description?: string;
  summary: {
    filters_count: number;
    summary_text: string;
    sort: string;
  };
  is_default: boolean;
  is_shared: boolean;
  last_used_at?: string;
  created_at: string;
  created_by?: string;
}

interface SavedSearchManagerProps {
  isOpen: boolean;
  onClose: () => void;
  onLoadSearch: (searchId: number) => void;
  onSaveCurrentSearch?: (searchData: {
    name: string;
    description?: string;
    is_default: boolean;
    is_shared: boolean;
  }) => void;
  currentSearchCriteria?: any;
  hasUnsavedChanges?: boolean;
}

export default function SavedSearchManager({
  isOpen,
  onClose,
  onLoadSearch,
  onSaveCurrentSearch,
  currentSearchCriteria,
  hasUnsavedChanges = false,
}: SavedSearchManagerProps) {
  const [savedSearches, setSavedSearches] = useState<SavedSearch[]>([]);
  const [sharedSearches, setSharedSearches] = useState<SavedSearch[]>([]);
  const [isLoading, setIsLoading] = useState(false);
  const [selectedSearch, setSelectedSearch] = useState<SavedSearch | null>(null);
  const [showSaveForm, setShowSaveForm] = useState(false);
  const [showEditForm, setShowEditForm] = useState(false);
  const [saveForm, setSaveForm] = useState({
    name: '',
    description: '',
    is_default: false,
    is_shared: false,
  });

  useEffect(() => {
    if (isOpen) {
      loadSavedSearches();
    }
  }, [isOpen]);

  const loadSavedSearches = async () => {
    setIsLoading(true);
    try {
      const response = await fetch('/api/service-providers/search/saved');
      const data = await response.json();
      
      if (data.success) {
        setSavedSearches(data.saved_searches || []);
        setSharedSearches(data.shared_searches || []);
      } else {
        toast.error('Failed to load saved searches');
      }
    } catch (error) {
      toast.error('Failed to load saved searches');
    } finally {
      setIsLoading(false);
    }
  };

  const handleSaveSearch = async () => {
    if (!saveForm.name.trim()) {
      toast.error('Please enter a name for the search');
      return;
    }

    if (!onSaveCurrentSearch) {
      toast.error('No search criteria to save');
      return;
    }

    try {
      await onSaveCurrentSearch(saveForm);
      setShowSaveForm(false);
      setSaveForm({ name: '', description: '', is_default: false, is_shared: false });
      loadSavedSearches();
    } catch (error) {
      // Error handling is done in the parent component
    }
  };

  const handleUpdateSearch = async () => {
    if (!selectedSearch || !saveForm.name.trim()) {
      toast.error('Please enter a name for the search');
      return;
    }

    try {
      const response = await fetch(`/api/service-providers/search/saved/${selectedSearch.id}`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        },
        body: JSON.stringify({
          name: saveForm.name,
          description: saveForm.description,
          search_criteria: currentSearchCriteria,
          is_default: saveForm.is_default,
          is_shared: saveForm.is_shared,
        }),
      });

      const data = await response.json();
      
      if (data.success) {
        toast.success('Search updated successfully');
        setShowEditForm(false);
        setSelectedSearch(null);
        setSaveForm({ name: '', description: '', is_default: false, is_shared: false });
        loadSavedSearches();
      } else {
        toast.error(data.message || 'Failed to update search');
      }
    } catch (error) {
      toast.error('Failed to update search');
    }
  };

  const handleDeleteSearch = async (searchId: number) => {
    if (!confirm('Are you sure you want to delete this saved search?')) {
      return;
    }

    try {
      const response = await fetch(`/api/service-providers/search/saved/${searchId}`, {
        method: 'DELETE',
        headers: {
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        },
      });

      const data = await response.json();
      
      if (data.success) {
        toast.success('Search deleted successfully');
        loadSavedSearches();
      } else {
        toast.error(data.message || 'Failed to delete search');
      }
    } catch (error) {
      toast.error('Failed to delete search');
    }
  };

  const handleDuplicateSharedSearch = async (searchId: number) => {
    try {
      const response = await fetch(`/api/service-providers/search/saved/${searchId}/duplicate`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        },
        body: JSON.stringify({
          name: `Copy of ${sharedSearches.find(s => s.id === searchId)?.name}`,
        }),
      });

      const data = await response.json();
      
      if (data.success) {
        toast.success('Search duplicated successfully');
        loadSavedSearches();
      } else {
        toast.error(data.message || 'Failed to duplicate search');
      }
    } catch (error) {
      toast.error('Failed to duplicate search');
    }
  };

  const handleEditSearch = (search: SavedSearch) => {
    setSelectedSearch(search);
    setSaveForm({
      name: search.name,
      description: search.description || '',
      is_default: search.is_default,
      is_shared: search.is_shared,
    });
    setShowEditForm(true);
  };

  const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  };

  const SearchCard = ({ search, isShared = false }: { search: SavedSearch; isShared?: boolean }) => (
    <SAPCard
      key={search.id}
      style={{
        cursor: 'pointer',
        transition: 'all 0.2s ease',
        border: '1px solid var(--sap-border-color)',
      }}
      onMouseEnter={(e) => {
        e.currentTarget.style.borderColor = 'var(--sap-border-color-hover)';
        e.currentTarget.style.boxShadow = 'var(--sap-shadow-level-1)';
      }}
      onMouseLeave={(e) => {
        e.currentTarget.style.borderColor = 'var(--sap-border-color)';
        e.currentTarget.style.boxShadow = 'none';
      }}
    >
      <div style={{ padding: 'var(--sap-space-md)' }}>
        {/* Header */}
        <div style={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'flex-start',
          marginBottom: 'var(--sap-space-sm)',
        }}>
          <div style={{ flex: 1 }}>
            <div style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--sap-space-xs)',
              marginBottom: 'var(--sap-space-xs)',
            }}>
              <h4 style={{
                margin: 0,
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                color: 'var(--auth-gray-800)',
              }}>
                {search.name}
              </h4>
              
              {search.is_default && (
                <SAPBadge variant="primary" size="sm">
                  <Star size={10} style={{ marginRight: '2px' }} />
                  Default
                </SAPBadge>
              )}
              
              {search.is_shared && (
                <SAPBadge variant="secondary" size="sm">
                  <Share2 size={10} style={{ marginRight: '2px' }} />
                  Shared
                </SAPBadge>
              )}
            </div>

            {search.description && (
              <p style={{
                margin: '0 0 var(--sap-space-sm) 0',
                fontSize: 'var(--sap-font-caption)',
                color: 'var(--auth-gray-600)',
                lineHeight: 1.4,
              }}>
                {search.description}
              </p>
            )}
          </div>

          {/* Actions */}
          <div style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--sap-space-xs)',
          }}>
            <SAPButton
              variant="ghost"
              size="sm"
              onClick={(e) => {
                e.stopPropagation();
                onLoadSearch(search.id);
                onClose();
              }}
              title="Load this search"
            >
              <Eye size={14} />
            </SAPButton>

            {isShared ? (
              <SAPButton
                variant="ghost"
                size="sm"
                onClick={(e) => {
                  e.stopPropagation();
                  handleDuplicateSharedSearch(search.id);
                }}
                title="Duplicate to my searches"
              >
                <Copy size={14} />
              </SAPButton>
            ) : (
              <>
                <SAPButton
                  variant="ghost"
                  size="sm"
                  onClick={(e) => {
                    e.stopPropagation();
                    handleEditSearch(search);
                  }}
                  title="Edit search"
                >
                  <Edit3 size={14} />
                </SAPButton>
                <SAPButton
                  variant="ghost"
                  size="sm"
                  onClick={(e) => {
                    e.stopPropagation();
                    handleDeleteSearch(search.id);
                  }}
                  title="Delete search"
                  style={{ color: 'var(--sap-text-error)' }}
                >
                  <Trash2 size={14} />
                </SAPButton>
              </>
            )}
          </div>
        </div>

        {/* Summary */}
        <div style={{
          display: 'flex',
          alignItems: 'center',
          gap: 'var(--sap-space-sm)',
          marginBottom: 'var(--sap-space-sm)',
        }}>
          <SAPBadge variant="neutral" size="sm">
            <Filter size={10} style={{ marginRight: '2px' }} />
            {search.summary.filters_count} filters
          </SAPBadge>
          
          <span style={{
            fontSize: 'var(--sap-font-caption)',
            color: 'var(--auth-gray-600)',
          }}>
            Sort: {search.summary.sort}
          </span>
        </div>

        <div style={{
          fontSize: 'var(--sap-font-caption)',
          color: 'var(--auth-gray-600)',
          marginBottom: 'var(--sap-space-sm)',
          lineHeight: 1.3,
        }}>
          {search.summary.summary_text}
        </div>

        {/* Footer */}
        <div style={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          fontSize: 'var(--sap-font-caption)',
          color: 'var(--auth-gray-500)',
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
            <Clock size={10} />
            {search.last_used_at ? (
              <span>Used {formatDate(search.last_used_at)}</span>
            ) : (
              <span>Never used</span>
            )}
          </div>
          
          {isShared && search.created_by && (
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--sap-space-xs)' }}>
              <Users size={10} />
              <span>by {search.created_by}</span>
            </div>
          )}
        </div>
      </div>
    </SAPCard>
  );

  return (
    <SAPModal
      isOpen={isOpen}
      onClose={onClose}
      title="Saved Searches"
      size="lg"
    >
      <div style={{ padding: 'var(--sap-space-lg)' }}>
        {/* Header Actions */}
        <div style={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          marginBottom: 'var(--sap-space-lg)',
          paddingBottom: 'var(--sap-space-md)',
          borderBottom: '1px solid var(--sap-border-color)',
        }}>
          <div>
            <h3 style={{ margin: 0, fontSize: 'var(--sap-font-heading-3)' }}>
              Manage Your Searches
            </h3>
            <p style={{
              margin: 'var(--sap-space-xs) 0 0 0',
              fontSize: 'var(--sap-font-caption)',
              color: 'var(--auth-gray-600)',
            }}>
              Save, organize, and share your search configurations
            </p>
          </div>

          {hasUnsavedChanges && onSaveCurrentSearch && (
            <SAPButton
              variant="primary"
              onClick={() => setShowSaveForm(true)}
              icon={<Save size={16} />}
            >
              Save Current Search
            </SAPButton>
          )}
        </div>

        {isLoading ? (
          <div style={{
            display: 'flex',
            justifyContent: 'center',
            alignItems: 'center',
            padding: 'var(--sap-space-xl)',
            color: 'var(--auth-gray-500)',
          }}>
            Loading saved searches...
          </div>
        ) : (
          <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-lg)' }}>
            {/* My Saved Searches */}
            <div>
              <h4 style={{
                margin: '0 0 var(--sap-space-md) 0',
                fontSize: 'var(--sap-font-body)',
                fontWeight: 'var(--auth-font-semibold)',
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--sap-space-xs)',
              }}>
                <Search size={16} />
                My Searches ({savedSearches.length})
              </h4>
              
              {savedSearches.length > 0 ? (
                <div style={{
                  display: 'grid',
                  gridTemplateColumns: 'repeat(auto-fill, minmax(350px, 1fr))',
                  gap: 'var(--sap-space-md)',
                }}>
                  {savedSearches.map((search) => (
                    <SearchCard key={search.id} search={search} />
                  ))}
                </div>
              ) : (
                <div style={{
                  textAlign: 'center',
                  padding: 'var(--sap-space-xl)',
                  color: 'var(--auth-gray-500)',
                  backgroundColor: 'var(--sap-background-level-1)',
                  borderRadius: 'var(--sap-border-radius)',
                  border: '1px dashed var(--sap-border-color)',
                }}>
                  <Search size={32} style={{ marginBottom: 'var(--sap-space-sm)', opacity: 0.5 }} />
                  <p style={{ margin: 0, fontSize: 'var(--sap-font-body)' }}>
                    No saved searches yet
                  </p>
                  <p style={{
                    margin: 'var(--sap-space-xs) 0 0 0',
                    fontSize: 'var(--sap-font-caption)',
                  }}>
                    Create and save your first search to get started
                  </p>
                </div>
              )}
            </div>

            {/* Shared Searches */}
            {sharedSearches.length > 0 && (
              <div>
                <h4 style={{
                  margin: '0 0 var(--sap-space-md) 0',
                  fontSize: 'var(--sap-font-body)',
                  fontWeight: 'var(--auth-font-semibold)',
                  display: 'flex',
                  alignItems: 'center',
                  gap: 'var(--sap-space-xs)',
                }}>
                  <Share2 size={16} />
                  Shared Searches ({sharedSearches.length})
                </h4>
                
                <div style={{
                  display: 'grid',
                  gridTemplateColumns: 'repeat(auto-fill, minmax(350px, 1fr))',
                  gap: 'var(--sap-space-md)',
                }}>
                  {sharedSearches.map((search) => (
                    <SearchCard key={search.id} search={search} isShared />
                  ))}
                </div>
              </div>
            )}
          </div>
        )}
      </div>

      {/* Save Search Modal */}
      {showSaveForm && (
        <SAPModal
          isOpen={showSaveForm}
          onClose={() => setShowSaveForm(false)}
          title="Save Current Search"
          size="sm"
        >
          <div style={{ padding: 'var(--sap-space-lg)' }}>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              <SAPInput
                label="Search Name"
                placeholder="Enter a name for this search..."
                value={saveForm.name}
                onChange={(e) => setSaveForm(prev => ({ ...prev, name: e.target.value }))}
                required
              />
              
              <SAPInput
                label="Description (Optional)"
                placeholder="Describe what this search is for..."
                value={saveForm.description}
                onChange={(e) => setSaveForm(prev => ({ ...prev, description: e.target.value }))}
              />
              
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <SAPCheckbox
                  label="Set as my default search"
                  checked={saveForm.is_default}
                  onChange={(checked) => setSaveForm(prev => ({ ...prev, is_default: checked }))}
                />
                <SAPCheckbox
                  label="Share with other users"
                  checked={saveForm.is_shared}
                  onChange={(checked) => setSaveForm(prev => ({ ...prev, is_shared: checked }))}
                />
              </div>
            </div>

            <div style={{
              display: 'flex',
              justifyContent: 'flex-end',
              gap: 'var(--sap-space-sm)',
              marginTop: 'var(--sap-space-xl)',
              paddingTop: 'var(--sap-space-lg)',
              borderTop: '1px solid var(--sap-border-color)',
            }}>
              <SAPButton variant="ghost" onClick={() => setShowSaveForm(false)}>
                Cancel
              </SAPButton>
              <SAPButton
                variant="primary"
                onClick={handleSaveSearch}
                disabled={!saveForm.name.trim()}
              >
                Save Search
              </SAPButton>
            </div>
          </div>
        </SAPModal>
      )}

      {/* Edit Search Modal */}
      {showEditForm && selectedSearch && (
        <SAPModal
          isOpen={showEditForm}
          onClose={() => setShowEditForm(false)}
          title={`Edit "${selectedSearch.name}"`}
          size="sm"
        >
          <div style={{ padding: 'var(--sap-space-lg)' }}>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
              <SAPInput
                label="Search Name"
                placeholder="Enter a name for this search..."
                value={saveForm.name}
                onChange={(e) => setSaveForm(prev => ({ ...prev, name: e.target.value }))}
                required
              />
              
              <SAPInput
                label="Description (Optional)"
                placeholder="Describe what this search is for..."
                value={saveForm.description}
                onChange={(e) => setSaveForm(prev => ({ ...prev, description: e.target.value }))}
              />
              
              <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-sm)' }}>
                <SAPCheckbox
                  label="Set as my default search"
                  checked={saveForm.is_default}
                  onChange={(checked) => setSaveForm(prev => ({ ...prev, is_default: checked }))}
                />
                <SAPCheckbox
                  label="Share with other users"
                  checked={saveForm.is_shared}
                  onChange={(checked) => setSaveForm(prev => ({ ...prev, is_shared: checked }))}
                />
              </div>
            </div>

            <div style={{
              display: 'flex',
              justifyContent: 'flex-end',
              gap: 'var(--sap-space-sm)',
              marginTop: 'var(--sap-space-xl)',
              paddingTop: 'var(--sap-space-lg)',
              borderTop: '1px solid var(--sap-border-color)',
            }}>
              <SAPButton variant="ghost" onClick={() => setShowEditForm(false)}>
                Cancel
              </SAPButton>
              <SAPButton
                variant="primary"
                onClick={handleUpdateSearch}
                disabled={!saveForm.name.trim()}
              >
                Update Search
              </SAPButton>
            </div>
          </div>
        </SAPModal>
      )}
    </SAPModal>
  );
}