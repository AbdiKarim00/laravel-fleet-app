import React, { useId } from 'react';

interface RememberMeCheckboxProps {
  checked: boolean;
  onChange: (checked: boolean) => void;
  disabled?: boolean;
}

export const RememberMeCheckbox: React.FC<RememberMeCheckboxProps> = ({
  checked,
  onChange,
  disabled = false,
}) => {
  const checkboxId = useId();

  return (
    <div className="remember-me-container">
      <input
        id={checkboxId}
        type="checkbox"
        checked={checked}
        onChange={(e) => onChange(e.target.checked)}
        disabled={disabled}
        className="remember-me-checkbox"
        aria-describedby={`${checkboxId}-label`}
      />
      <label 
        id={`${checkboxId}-label`}
        htmlFor={checkboxId} 
        className="remember-me-label"
      >
        Remember me for 30 days
      </label>
    </div>
  );
};