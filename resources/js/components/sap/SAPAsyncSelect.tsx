import React from 'react';

export type AsyncOption = { value: string | number; label: string };

interface Props {
  label: string;
  placeholder?: string;
  value?: AsyncOption | null;
  onChange: (opt: AsyncOption | null) => void;
  loadOptions: (term: string) => Promise<AsyncOption[]>;
  disabled?: boolean;
}

export default function SAPAsyncSelect({ label, placeholder = 'Search...', value, onChange, loadOptions, disabled }: Props) {
  const [term, setTerm] = React.useState('');
  const [options, setOptions] = React.useState<AsyncOption[]>([]);
  const [loading, setLoading] = React.useState(false);

  const fetchOptions = React.useCallback(async (t: string) => {
    setLoading(true);
    try {
      const opts = await loadOptions(t);
      setOptions(opts);
    } finally {
      setLoading(false);
    }
  }, [loadOptions]);

  React.useEffect(() => {
    const id = setTimeout(() => fetchOptions(term), 250);
    return () => clearTimeout(id);
  }, [term, fetchOptions]);

  return (
    <div className="sap-form-field">
      <label className="sap-form-label">{label}</label>
      <input
        type="text"
        className="sap-form-input"
        placeholder={placeholder}
        value={value ? value.label : term}
        disabled={disabled}
        onChange={(e) => {
          const v = e.target.value;
          setTerm(v);
          if (value) onChange(null);
        }}
      />
      <div className="mt-2 max-h-48 overflow-auto border rounded">
        {loading ? (
          <div className="p-2 text-sm text-gray-500">Loading...</div>
        ) : options.length === 0 ? (
          <div className="p-2 text-sm text-gray-500">No results</div>
        ) : (
          options.map((opt) => (
            <button
              type="button"
              key={String(opt.value)}
              className={`block w-full text-left px-3 py-2 hover:bg-gray-50 ${value?.value === opt.value ? 'bg-gray-100' : ''}`}
              onClick={() => onChange(opt)}
            >
              {opt.label}
            </button>
          ))
        )}
      </div>
    </div>
  );
}
