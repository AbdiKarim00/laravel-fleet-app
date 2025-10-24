import React from 'react';

// SAP Table Sub-components for composable table structure
export function SAPTableHeader({ children, ...props }: React.ComponentProps<'thead'>) {
  return (
    <thead className="sap-table-header" {...props}>
      {children}
    </thead>
  );
}

export function SAPTableBody({ children, ...props }: React.ComponentProps<'tbody'>) {
  return (
    <tbody className="sap-table-body" {...props}>
      {children}
    </tbody>
  );
}

export function SAPTableRow({ children, ...props }: React.ComponentProps<'tr'>) {
  return (
    <tr className="sap-table-row" {...props}>
      {children}
    </tr>
  );
}

export function SAPTableHead({ children, ...props }: React.ComponentProps<'th'>) {
  return (
    <th className="sap-table-head" {...props}>
      {children}
    </th>
  );
}

export function SAPTableCell({ children, ...props }: React.ComponentProps<'td'>) {
  return (
    <td className="sap-table-cell" {...props}>
      {children}
    </td>
  );
}