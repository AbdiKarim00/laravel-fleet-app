import React from 'react';
import { SAPButton } from './SAPButton';

interface Props {
  csvHref: string;
  xlsxHref: string;
  onBackgroundExport: (format: 'csv' | 'xlsx') => void;
}

export default function SAPExportDropdown({ csvHref, xlsxHref, onBackgroundExport }: Props) {
  const [open, setOpen] = React.useState(false);
  const menuRef = React.useRef<HTMLDivElement | null>(null);

  React.useEffect(() => {
    const handler = (e: MouseEvent) => {
      if (menuRef.current && !menuRef.current.contains(e.target as Node)) {
        setOpen(false);
      }
    };
    document.addEventListener('mousedown', handler);
    return () => document.removeEventListener('mousedown', handler);
  }, []);

  return (
    <div className="relative" ref={menuRef}>
      <SAPButton type="button" variant="secondary" onClick={() => setOpen(!open)}>
        Export
      </SAPButton>
      {open && (
        <div className="absolute right-0 mt-2 w-56 rounded-md border bg-white shadow z-10">
          <div className="py-1">
            <a href={csvHref} className="block px-4 py-2 text-sm hover:bg-gray-50">Download CSV</a>
            <a href={xlsxHref} className="block px-4 py-2 text-sm hover:bg-gray-50">Download Excel (XLSX)</a>
            <button
              type="button"
              className="w-full text-left px-4 py-2 text-sm hover:bg-gray-50"
              onClick={() => { setOpen(false); onBackgroundExport('csv'); }}
            >
              Export in background (CSV)
            </button>
            <button
              type="button"
              className="w-full text-left px-4 py-2 text-sm hover:bg-gray-50"
              onClick={() => { setOpen(false); onBackgroundExport('xlsx'); }}
            >
              Export in background (Excel)
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
