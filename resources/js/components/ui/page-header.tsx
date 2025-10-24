import React from 'react';
import SAPPageHeader from '@/components/sap/SAPPageHeader';

interface PageHeaderProps {
  title: string | React.ReactNode;
  description?: string | React.ReactNode;
  actions?: React.ReactNode;
  icon?: React.ReactNode;
  className?: string;
  style?: React.CSSProperties;
}

const PageHeader: React.FC<PageHeaderProps> = ({
  title,
  description,
  actions,
  icon,
  className = '',
  style = {},
}) => {
  return (
    <SAPPageHeader
      title={title}
      description={description}
      actions={actions}
      icon={icon}
      className={className}
      style={style}
    />
  );
};

export { PageHeader };