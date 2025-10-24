import React from 'react';

interface SearchResultHighlighterProps {
  text: string;
  searchTerm?: string;
  className?: string;
  highlightClassName?: string;
}

export default function SearchResultHighlighter({
  text,
  searchTerm,
  className = '',
  highlightClassName = '',
}: SearchResultHighlighterProps) {
  if (!searchTerm || !text) {
    return <span className={className}>{text}</span>;
  }

  // Escape special regex characters
  const escapedTerm = searchTerm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  
  // Create regex for case-insensitive matching
  const regex = new RegExp(`(${escapedTerm})`, 'gi');
  
  // Split text by search term
  const parts = text.split(regex);
  
  return (
    <span className={className}>
      {parts.map((part, index) => {
        // Check if this part matches the search term (case-insensitive)
        const isMatch = regex.test(part);
        regex.lastIndex = 0; // Reset regex for next test
        
        return isMatch ? (
          <mark
            key={index}
            className={highlightClassName}
            style={{
              backgroundColor: 'var(--sap-background-warning)',
              color: 'var(--sap-text-warning)',
              padding: '1px 2px',
              borderRadius: '2px',
              fontWeight: 'var(--auth-font-semibold)',
              ...(!highlightClassName && {
                backgroundColor: '#fff3cd',
                color: '#856404',
              })
            }}
          >
            {part}
          </mark>
        ) : (
          <span key={index}>{part}</span>
        );
      })}
    </span>
  );
}

// Helper component for highlighting multiple terms
interface MultiTermHighlighterProps {
  text: string;
  searchTerms: string[];
  className?: string;
  highlightClassName?: string;
}

export function MultiTermHighlighter({
  text,
  searchTerms,
  className = '',
  highlightClassName = '',
}: MultiTermHighlighterProps) {
  if (!searchTerms.length || !text) {
    return <span className={className}>{text}</span>;
  }

  // Combine all search terms into one regex
  const escapedTerms = searchTerms
    .filter(term => term.trim())
    .map(term => term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
  
  if (escapedTerms.length === 0) {
    return <span className={className}>{text}</span>;
  }

  const regex = new RegExp(`(${escapedTerms.join('|')})`, 'gi');
  const parts = text.split(regex);
  
  return (
    <span className={className}>
      {parts.map((part, index) => {
        const isMatch = escapedTerms.some(term => 
          new RegExp(`^${term}$`, 'i').test(part)
        );
        
        return isMatch ? (
          <mark
            key={index}
            className={highlightClassName}
            style={{
              backgroundColor: 'var(--sap-background-warning)',
              color: 'var(--sap-text-warning)',
              padding: '1px 2px',
              borderRadius: '2px',
              fontWeight: 'var(--auth-font-semibold)',
              ...(!highlightClassName && {
                backgroundColor: '#fff3cd',
                color: '#856404',
              })
            }}
          >
            {part}
          </mark>
        ) : (
          <span key={index}>{part}</span>
        );
      })}
    </span>
  );
}

// Helper component for snippet generation
interface SearchSnippetProps {
  text: string;
  searchTerm: string;
  maxLength?: number;
  contextLength?: number;
  className?: string;
}

export function SearchSnippet({
  text,
  searchTerm,
  maxLength = 200,
  contextLength = 50,
  className = '',
}: SearchSnippetProps) {
  if (!searchTerm || !text) {
    return (
      <span className={className}>
        {text.length > maxLength ? `${text.substring(0, maxLength)}...` : text}
      </span>
    );
  }

  const lowerText = text.toLowerCase();
  const lowerTerm = searchTerm.toLowerCase();
  const termIndex = lowerText.indexOf(lowerTerm);
  
  if (termIndex === -1) {
    // Term not found, return truncated text
    return (
      <span className={className}>
        {text.length > maxLength ? `${text.substring(0, maxLength)}...` : text}
      </span>
    );
  }

  // Calculate snippet boundaries
  const start = Math.max(0, termIndex - contextLength);
  const end = Math.min(text.length, termIndex + searchTerm.length + contextLength);
  
  let snippet = text.substring(start, end);
  
  // Add ellipsis if we truncated
  if (start > 0) snippet = '...' + snippet;
  if (end < text.length) snippet = snippet + '...';
  
  return (
    <span className={className}>
      <SearchResultHighlighter
        text={snippet}
        searchTerm={searchTerm}
      />
    </span>
  );
}