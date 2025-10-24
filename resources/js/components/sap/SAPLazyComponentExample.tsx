import React, { Suspense } from 'react';
import { LazyWorkOrderCompletionModal, LazySAPDateRangePicker } from '@/components/sap';
import { SAPButton, SAPCard } from '@/components/sap';

interface SAPLazyComponentExampleProps {
  workOrder?: any;
  serviceProvider?: any;
}

export default function SAPLazyComponentExample({ 
  workOrder, 
  serviceProvider 
}: SAPLazyComponentExampleProps) {
  const [isWorkOrderModalOpen, setIsWorkOrderModalOpen] = React.useState(false);
  const [dateRange, setDateRange] = React.useState<{ startDate: Date | null; endDate: Date | null }>({
    startDate: null,
    endDate: null
  });

  return (
    <div style={{ padding: 'var(--sap-space-lg)' }}>
      <SAPCard>
        <div style={{ padding: 'var(--sap-space-lg)' }}>
          <h2 style={{ 
            fontSize: 'var(--sap-font-heading)', 
            fontWeight: 'var(--auth-font-semibold)',
            marginBottom: 'var(--sap-space-md)'
          }}>
            Lazy Component Example
          </h2>
          
          <div style={{ 
            display: 'flex', 
            gap: 'var(--sap-space-md)', 
            marginBottom: 'var(--sap-space-lg)' 
          }}>
            <SAPButton onClick={() => setIsWorkOrderModalOpen(true)}>
              Open Work Order Modal
            </SAPButton>
            
            <Suspense fallback={<div>Loading date range picker...</div>}>
              <div style={{ minWidth: '300px' }}>
                <LazySAPDateRangePicker
                  startDate={dateRange.startDate || undefined}
                  endDate={dateRange.endDate || undefined}
                  onDateChange={(startDate, endDate) => 
                    setDateRange({ startDate, endDate })
                  }
                  label="Select Date Range"
                />
              </div>
            </Suspense>
          </div>
          
          <div style={{ 
            padding: 'var(--sap-space-md)', 
            backgroundColor: 'var(--auth-gray-50)', 
            borderRadius: 'var(--sap-border-radius)',
            border: '1px solid var(--sap-border-color)'
          }}>
            <h3 style={{ 
              fontSize: 'var(--sap-font-subheading)', 
              fontWeight: 'var(--auth-font-medium)',
              marginBottom: 'var(--sap-space-sm)'
            }}>
              Selected Date Range:
            </h3>
            <p>
              {dateRange.startDate 
                ? dateRange.startDate.toLocaleDateString() 
                : 'No start date selected'} 
              {' - '}
              {dateRange.endDate 
                ? dateRange.endDate.toLocaleDateString() 
                : 'No end date selected'}
            </p>
          </div>
        </div>
      </SAPCard>

      <Suspense fallback={<div>Loading work order modal...</div>}>
        {workOrder && serviceProvider && (
          <LazyWorkOrderCompletionModal
            workOrder={workOrder}
            serviceProvider={serviceProvider}
            isOpen={isWorkOrderModalOpen}
            onClose={() => setIsWorkOrderModalOpen(false)}
            onCompleted={() => {
              console.log('Work order completed');
              setIsWorkOrderModalOpen(false);
            }}
          />
        )}
      </Suspense>
    </div>
  );
}