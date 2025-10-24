import React, { createContext, useContext, ReactNode } from 'react';

// Context for tabs state
interface TabsContextType {
  value: string;
  onValueChange: (value: string) => void;
}

const TabsContext = createContext<TabsContextType | undefined>(undefined);

// Main Tabs container
interface SAPTabsProps {
  value: string;
  onValueChange: (value: string) => void;
  children: ReactNode;
  className?: string;
  style?: React.CSSProperties;
}

export function SAPTabs({ value, onValueChange, children, className = '', style }: SAPTabsProps) {
  return (
    <TabsContext.Provider value={{ value, onValueChange }}>
      <div 
        className={`sap-tabs ${className}`}
        style={{
          display: 'flex',
          flexDirection: 'column',
          gap: 'var(--sap-space-lg)',
          ...style
        }}
      >
        {children}
      </div>
    </TabsContext.Provider>
  );
}

// Tabs list (navigation)
interface SAPTabsListProps {
  children: ReactNode;
  className?: string;
  style?: React.CSSProperties;
}

export function SAPTabsList({ children, className = '', style }: SAPTabsListProps) {
  return (
    <div 
      className={`sap-tabs-list ${className}`}
      role="tablist"
      style={{
        display: 'flex',
        gap: 'var(--sap-space-xs)',
        borderBottom: '1px solid var(--sap-border-color)',
        ...style
      }}
    >
      {children}
    </div>
  );
}

// Individual tab trigger
interface SAPTabsTriggerProps {
  value: string;
  children: ReactNode;
  icon?: ReactNode;
  disabled?: boolean;
  className?: string;
  style?: React.CSSProperties;
}

export function SAPTabsTrigger({ 
  value, 
  children, 
  icon, 
  disabled = false, 
  className = '', 
  style 
}: SAPTabsTriggerProps) {
  const context = useContext(TabsContext);
  if (!context) {
    throw new Error('SAPTabsTrigger must be used within SAPTabs');
  }

  const { value: activeValue, onValueChange } = context;
  const isActive = activeValue === value;

  return (
    <button
      type="button"
      role="tab"
      aria-selected={isActive}
      disabled={disabled}
      onClick={() => !disabled && onValueChange(value)}
      className={`sap-tabs-trigger ${isActive ? 'active' : ''} ${disabled ? 'disabled' : ''} ${className}`}
      style={{
        display: 'flex',
        alignItems: 'center',
        gap: 'var(--sap-space-xs)',
        padding: 'var(--sap-space-sm) var(--sap-space-md)',
        border: 'none',
        backgroundColor: 'var(--sap-background-color)',
        color: isActive ? 'var(--brand-primary)' : 'var(--auth-gray-600)',
        fontSize: 'var(--sap-font-body)',
        fontWeight: isActive ? '600' : '400',
        cursor: disabled ? 'not-allowed' : 'pointer',
        borderBottom: isActive ? '2px solid var(--brand-primary)' : '2px solid transparent',
        transition: 'all 0.2s ease',
        opacity: disabled ? 0.5 : 1,
        ...style
      }}
      onMouseEnter={(e) => {
        if (!disabled && !isActive) {
          e.currentTarget.style.color = 'var(--auth-gray-800)';
          e.currentTarget.style.backgroundColor = 'rgba(0, 102, 204, 0.05)';
        }
      }}
      onMouseLeave={(e) => {
        if (!disabled && !isActive) {
          e.currentTarget.style.color = 'var(--auth-gray-600)';
          e.currentTarget.style.backgroundColor = 'var(--sap-background-color)';
        }
      }}
    >
      {icon && <span style={{ display: 'flex', alignItems: 'center' }}>{icon}</span>}
      {children}
    </button>
  );
}

// Tab content panel
interface SAPTabsContentProps {
  value: string;
  children: ReactNode;
  className?: string;
  style?: React.CSSProperties;
}

export function SAPTabsContent({ value, children, className = '', style }: SAPTabsContentProps) {
  const context = useContext(TabsContext);
  if (!context) {
    throw new Error('SAPTabsContent must be used within SAPTabs');
  }

  const { value: activeValue } = context;
  
  if (activeValue !== value) {
    return null;
  }

  return (
    <div 
      className={`sap-tabs-content ${className}`}
      role="tabpanel"
      style={{
        ...style
      }}
    >
      {children}
    </div>
  );
}

// Export default
export default SAPTabs;