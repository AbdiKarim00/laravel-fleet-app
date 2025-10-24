import { SearchResult } from '@/components/search/SearchResults';

interface SearchResponse {
  success: boolean;
  query: string;
  category: string;
  results: SearchResult[];
  total: number;
  timestamp: string;
}

interface SuggestionsResponse {
  success: boolean;
  query: string;
  suggestions: string[];
}

interface RecentSearchesResponse {
  success: boolean;
  recent_searches: string[];
}

export class SearchService {
  private static instance: SearchService;
  private baseUrl = '/api/search';

  static getInstance(): SearchService {
    if (!SearchService.instance) {
      SearchService.instance = new SearchService();
    }
    return SearchService.instance;
  }

  /**
   * Perform search via API
   */
  async search(query: string, category: string = 'all', limit: number = 20): Promise<SearchResult[]> {
    if (!query.trim()) {
      return this.getRecentSearches();
    }

    try {
      const params = new URLSearchParams({
        q: query.trim(),
        category,
        limit: limit.toString()
      });

      const response = await fetch(`${this.baseUrl}?${params}`, {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin'
      });

      if (!response.ok) {
        throw new Error(`Search failed: ${response.status}`);
      }

      const data: SearchResponse = await response.json();
      
      if (!data.success) {
        throw new Error('Search request failed');
      }

      return data.results || [];

    } catch (error) {
      console.error('Search API error:', error);
      
      // Fallback to empty results on error
      return [];
    }
  }

  /**
   * Get search suggestions/autocomplete
   */
  async getSuggestions(query: string, limit: number = 5): Promise<string[]> {
    if (!query.trim() || query.length < 2) {
      return [];
    }

    try {
      const params = new URLSearchParams({
        q: query.trim(),
        limit: limit.toString()
      });

      const response = await fetch(`${this.baseUrl}/suggestions?${params}`, {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin'
      });

      if (!response.ok) {
        throw new Error(`Suggestions failed: ${response.status}`);
      }

      const data: SuggestionsResponse = await response.json();
      
      return data.success ? data.suggestions : [];

    } catch (error) {
      console.error('Suggestions API error:', error);
      return [];
    }
  }

  /**
   * Get recent searches from API
   */
  async getRecentSearches(limit: number = 5): Promise<SearchResult[]> {
    try {
      const params = new URLSearchParams({
        limit: limit.toString()
      });

      const response = await fetch(`${this.baseUrl}/recent?${params}`, {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin'
      });

      if (!response.ok) {
        throw new Error(`Recent searches failed: ${response.status}`);
      }

      const data: RecentSearchesResponse = await response.json();
      
      if (!data.success) {
        return [];
      }

      // Convert recent search strings to SearchResult objects
      return data.recent_searches.map((query, index) => ({
        id: `recent-${index}`,
        title: query,
        subtitle: 'Recent search',
        category: 'recent' as const,
        url: '#',
        metadata: 'Click to search again'
      }));

    } catch (error) {
      console.error('Recent searches API error:', error);
      return [];
    }
  }

  /**
   * Clear recent searches
   */
  async clearRecentSearches(): Promise<boolean> {
    try {
      const response = await fetch(`${this.baseUrl}/recent`, {
        method: 'DELETE',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': this.getCsrfToken()
        },
        credentials: 'same-origin'
      });

      if (!response.ok) {
        throw new Error(`Clear recent searches failed: ${response.status}`);
      }

      const data = await response.json();
      return data.success || false;

    } catch (error) {
      console.error('Clear recent searches API error:', error);
      return false;
    }
  }

  /**
   * Add result to recent searches (handled by backend automatically)
   */
  addToRecentSearches(result: SearchResult): void {
    // This is now handled automatically by the backend when searches are performed
    // No client-side action needed
  }

  /**
   * Get CSRF token from meta tag
   */
  private getCsrfToken(): string {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    return token || '';
  }
}

export const searchService = SearchService.getInstance();