import React from 'react';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Label } from '@/components/ui/label';

interface SAPSelectFieldProps {
  label: string;
  name: string;
  value: string;
  onValueChange: (value: string) => void;
  options: { value: string; label: string }[];
  error?: string;
  placeholder?: string;
  disabled?: boolean;
}

export function SAPSelectField({
  label,
  name,
  value,
  onValueChange,
  options,
  error,
  placeholder,
  disabled
}: SAPSelectFieldProps) {
  return (
    <div className="sap-form-field">
      <Label htmlFor={name} className="sap-form-label text-black">{label}</Label>
      <Select value={value} onValueChange={onValueChange} disabled={disabled}>
        <SelectTrigger id={name} className="sap-input bg-white text-black">
          <SelectValue placeholder={placeholder} />
        </SelectTrigger>
        <SelectContent className="corporate-dropdown bg-white text-black border-black">
          {options.map((option) => (
            <SelectItem key={option.value} value={option.value} className="cursor-pointer hover:bg-accent/30 transition-colors text-black">
              {option.label}
            </SelectItem>
          ))}
        </SelectContent>
      </Select>
      {error && <p className="sap-form-error text-destructive-foreground">{error}</p>}
    </div>
  );
} 