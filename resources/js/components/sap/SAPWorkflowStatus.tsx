import React from 'react';
import { CheckCircle, Clock, AlertCircle, XCircle } from 'lucide-react';

interface WorkflowStep {
  id: string;
  label: string;
  status: 'completed' | 'current' | 'pending' | 'error';
  description?: string;
  timestamp?: string;
}

interface SAPWorkflowStatusProps {
  steps: WorkflowStep[];
  className?: string;
}

export function SAPWorkflowStatus({ steps, className = '' }: SAPWorkflowStatusProps) {
  const getStepIcon = (status: WorkflowStep['status']) => {
    switch (status) {
      case 'completed':
        return <CheckCircle size={20} style={{ color: 'var(--sap-success)' }} />;
      case 'current':
        return <Clock size={20} style={{ color: 'var(--auth-primary)' }} />;
      case 'error':
        return <XCircle size={20} style={{ color: 'var(--sap-error)' }} />;
      default:
        return <AlertCircle size={20} style={{ color: 'var(--auth-gray-400)' }} />;
    }
  };

  const getStepColor = (status: WorkflowStep['status']) => {
    switch (status) {
      case 'completed':
        return 'var(--sap-success)';
      case 'current':
        return 'var(--auth-primary)';
      case 'error':
        return 'var(--sap-error)';
      default:
        return 'var(--auth-gray-400)';
    }
  };

  return (
    <div className={`sap-workflow-status ${className}`}>
      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--sap-space-md)' }}>
        {steps.map((step, index) => (
          <div key={step.id} style={{ display: 'flex', alignItems: 'flex-start', gap: 'var(--sap-space-md)' }}>
            {/* Step Icon */}
            <div style={{ 
              display: 'flex', 
              alignItems: 'center', 
              justifyContent: 'center',
              width: '40px',
              height: '40px',
              borderRadius: '50%',
              backgroundColor: step.status === 'completed' ? 'var(--sap-success-light)' : 
                             step.status === 'current' ? 'var(--auth-primary-light)' :
                             step.status === 'error' ? 'var(--sap-error-light)' : 'var(--sap-background-2)',
              border: `2px solid ${getStepColor(step.status)}`,
              flexShrink: 0
            }}>
              {getStepIcon(step.status)}
            </div>

            {/* Step Content */}
            <div style={{ flex: 1, minWidth: 0 }}>
              <div style={{ 
                fontWeight: 'var(--auth-font-semibold)',
                fontSize: 'var(--sap-font-body)',
                color: step.status === 'pending' ? 'var(--auth-gray-500)' : 'var(--auth-gray-900)',
                marginBottom: 'var(--sap-space-xs)'
              }}>
                {step.label}
              </div>
              
              {step.description && (
                <div style={{ 
                  fontSize: 'var(--sap-font-caption)',
                  color: 'var(--auth-gray-600)',
                  marginBottom: step.timestamp ? 'var(--sap-space-xs)' : 0
                }}>
                  {step.description}
                </div>
              )}
              
              {step.timestamp && (
                <div style={{ 
                  fontSize: 'var(--sap-font-caption)',
                  color: 'var(--auth-gray-500)'
                }}>
                  {step.timestamp}
                </div>
              )}
            </div>

            {/* Connector Line */}
            {index < steps.length - 1 && (
              <div style={{
                position: 'absolute',
                left: '19px',
                top: '40px',
                width: '2px',
                height: '24px',
                backgroundColor: step.status === 'completed' ? 'var(--sap-success)' : 'var(--auth-gray-300)',
                marginLeft: '20px'
              }} />
            )}
          </div>
        ))}
      </div>
    </div>
  );
}

export default SAPWorkflowStatus;