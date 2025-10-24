import React from 'react';
import { Link } from '@inertiajs/react';

export type PaginatorLink = { url: string | null; label: string; active: boolean };

interface Props {
  links: PaginatorLink[];
}

const Paginator: React.FC<Props> = ({ links }) => {
  if (!links || links.length === 0) return null;
  return (
    <div className="flex items-center gap-1">
      {links.map((l, idx) => (
        <Link
          key={idx}
          href={l.url || '#'}
          preserveScroll
          className={`px-3 py-1 rounded ${l.active ? 'bg-emerald-600 text-white' : 'bg-white border text-gray-700 hover:bg-gray-50'}`}
          dangerouslySetInnerHTML={{ __html: l.label }}
        />
      ))}
    </div>
  );
};

export default Paginator;
