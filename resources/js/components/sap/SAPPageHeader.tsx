import React from 'react';

interface SAPPageHeaderProps {
  title: string | React.ReactNode;
  description?: string | React.ReactNode;
  actions?: React.ReactNode;
  icon?: React.ReactNode;
  className?: string;
  style?: React.CSSProperties;
}

const SAPPageHeader: React.FC<SAPPageHeaderProps> = ({
  title,
  description,
  actions,
  icon,
  className = '',
  style = {},
}) => {
  return (
    <div
      className={`sap-page-header flex flex-col gap-2 md:flex-row md:items-center md:justify-between ${className}`}
      style={style}
    >
      <div className="flex items-center gap-3">
        {icon && (
          <span className="sap-page-header-icon flex items-center text-2xl text-primary">
            {icon}
          </span>
        )}
        <div>
          <h1 className="sap-page-header-title text-2xl font-bold leading-tight">
            {title}
          </h1>
          {description && (
            <div className="sap-page-header-description text-muted-foreground text-base">
              {description}
            </div>
          )}
        </div>
      </div>
      {actions && (
        <div className="sap-page-header-actions mt-2 md:mt-0 flex-shrink-0">
          {actions}
        </div>
      )}
    </div>
  );
};

export default SAPPageHeader;
