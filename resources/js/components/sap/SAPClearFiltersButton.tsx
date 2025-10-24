import React from 'react';
import { SAPButton } from './SAPButton';

interface Props {
  onClear: () => void;
  className?: string;
}

const SAPClearFiltersButton: React.FC<Props> = ({ onClear, className }) => {
  return (
    <SAPButton type="button" variant="secondary" onClick={onClear} className={className}>
      Clear filters
    </SAPButton>
  );
};

export default SAPClearFiltersButton;
