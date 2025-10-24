import React from 'react';

interface SAPDetailItemProps {
  label: string;
  value: string | React.ReactNode;
  icon?: React.ReactNode;
}

export default function SAPDetailItem({ label, value, icon }: SAPDetailItemProps) {
  return (
    <div className="flex items-center space-x-3 text-black">
      {icon && <span className="text-muted-foreground text-black">{icon}</span>}
      <div>
        <p className="text-sm font-medium text-black">{label}</p>
        <div className="text-sm text-muted-foreground text-black">{value}</div>
      </div>
    </div>
  );
} 