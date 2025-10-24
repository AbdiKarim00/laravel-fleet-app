import React from 'react';
import SAPProgress from '@/components/sap/SAPProgress';

interface ProgressProps {
  value?: number;
  max?: number;
  className?: string;
  style?: React.CSSProperties;
}

const Progress: React.FC<ProgressProps> = ({ 
  value = 0, 
  max = 100, 
  className = '',
  style 
}) => {
  return (
    <SAPProgress
      value={value}
      max={max}
      className={className}
      style={style}
    />
  );
};

export { Progress };