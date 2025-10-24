import React from 'react';

interface Option {
  value: string | number;
  label: string;
}

interface Props {
  label: string;
  value?: string | number;
  options: Array<string | number | Option>;
  onChange: (value: string) => void;
}

const toOption = (o: string | number | Option): Option =>
  typeof o === 'object' && 'label' in o ? (o as Option) : { value: o as string, label: String(o || 'All') };

const FilterSelect: React.FC<Props> = ({ label, value, options, onChange }) => {
  const normalized = options.map(toOption);
  return (
    <div>
      <label className="block text-sm font-medium text-gray-700">{label}</label>
      <select
        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
        value={value === undefined || value === null ? '' : String(value)}
        onChange={(e) => onChange(e.target.value)}
      >
        {normalized.map((opt) => (
          <option key={String(opt.value)} value={String(opt.value)}>
            {opt.label}
          </option>
        ))}
      </select>
    </div>
  );
};

export default FilterSelect;
