import React from 'react';
import { SAPTabs, SAPTabsList, SAPTabsTrigger, SAPTabsContent } from '@/components/sap/SAPTabsNew';

interface TabsProps {
  defaultValue?: string;
  value?: string;
  onValueChange?: (value: string) => void;
  className?: string;
  children?: React.ReactNode;
}

interface TabsListProps {
  className?: string;
  children?: React.ReactNode;
}

interface TabsTriggerProps {
  value: string;
  className?: string;
  children?: React.ReactNode;
}

interface TabsContentProps {
  value: string;
  className?: string;
  children?: React.ReactNode;
}

const Tabs: React.FC<TabsProps> & {
  List: React.FC<TabsListProps>;
  Trigger: React.FC<TabsTriggerProps>;
  Content: React.FC<TabsContentProps>;
} = ({ defaultValue, value, onValueChange, className = '', children }) => {
  // Use defaultValue if value is not provided
  const activeValue = value !== undefined ? value : defaultValue || '';
  const handleChange = onValueChange || (() => {});
  
  return (
    <SAPTabs
      value={activeValue}
      onValueChange={handleChange}
      className={className}
    >
      {children}
    </SAPTabs>
  );
};

const TabsList: React.FC<TabsListProps> = ({ className = '', children, ...props }) => {
  return (
    <SAPTabsList className={`sap-tabs-list ${className}`} {...props}>
      {children}
    </SAPTabsList>
  );
};

const TabsTrigger: React.FC<TabsTriggerProps> = ({ value, className = '', children, ...props }) => {
  return (
    <SAPTabsTrigger 
      value={value}
      className={`sap-tab-trigger ${className}`}
      {...props}
    >
      {children}
    </SAPTabsTrigger>
  );
};

const TabsContent: React.FC<TabsContentProps> = ({ value, className = '', children, ...props }) => {
  return (
    <SAPTabsContent 
      value={value}
      className={`sap-tab-content ${className}`}
      {...props}
    >
      {children}
    </SAPTabsContent>
  );
};

Tabs.List = TabsList;
Tabs.Trigger = TabsTrigger;
Tabs.Content = TabsContent;

export { Tabs, TabsList, TabsTrigger, TabsContent };