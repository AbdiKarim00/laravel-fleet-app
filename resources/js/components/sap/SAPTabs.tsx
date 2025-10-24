import React, { ReactNode, useState } from 'react';

interface SAPTabItem {
  key: string;
  label: string;
  content: ReactNode;
  disabled?: boolean;
  badge?: string | number;
  icon?: ReactNode;
}

interface SAPTabsProps {
  items: SAPTabItem[];
  defaultActiveKey?: string;
  activeKey?: string;
  onChange?: (key: string) => void;
  variant?: 'default' | 'pills' | 'underline';
  size?: 'sm' | 'md' | 'lg';
  className?: string;
}

export function SAPTabs({
  items,
  defaultActiveKey,
  activeKey: controlledActiveKey,
  onChange,
  variant = 'default',
  size = 'md',
  className = ''
}: SAPTabsProps) {
  const [internalActiveKey, setInternalActiveKey] = useState(
    defaultActiveKey || items[0]?.key || ''
  );

  const activeKey = controlledActiveKey !== undefined ? controlledActiveKey : internalActiveKey;

  const handleTabClick = (key: string) => {
    const item = items.find(item => item.key === key);
    if (item?.disabled) return;

    if (controlledActiveKey === undefined) {
      setInternalActiveKey(key);
    }
    onChange?.(key);
  };

  const activeItem = items.find(item => item.key === activeKey);

  return (
    <div className={`sap-tabs sap-tabs-${variant} sap-tabs-${size} ${className}`}>
      {/* Tab Navigation */}
      <div className="sap-tabs-nav">
        <div className="sap-tabs-nav-list">
          {items.map((item) => (
            <button
              key={item.key}
              className={`sap-tabs-nav-item ${
                activeKey === item.key ? 'active' : ''
              } ${item.disabled ? 'disabled' : ''}`}
              onClick={() => handleTabClick(item.key)}
              disabled={item.disabled}
              aria-selected={activeKey === item.key}
              role="tab"
            >
              {item.icon && (
                <span className="sap-tabs-nav-icon">{item.icon}</span>
              )}
              <span className="sap-tabs-nav-label">{item.label}</span>
              {item.badge && (
                <span className="sap-tabs-nav-badge">{item.badge}</span>
              )}
            </button>
          ))}
        </div>
      </div>

      {/* Tab Content */}
      <div className="sap-tabs-content">
        {activeItem && (
          <div
            className="sap-tabs-panel"
            role="tabpanel"
            aria-labelledby={`tab-${activeKey}`}
          >
            {activeItem.content}
          </div>
        )}
      </div>
    </div>
  );
}

export default SAPTabs;