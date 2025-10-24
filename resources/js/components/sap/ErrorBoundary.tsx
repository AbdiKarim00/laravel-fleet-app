import React, { Component, ErrorInfo, ReactNode } from 'react';
import { SAPError, ErrorBoundaryProps, ErrorBoundaryState } from './errorTypes';
import SAPAlert from './SAPAlert';
import SAPButton from './SAPButton';

/**
 * Error Boundary Component for SAP Components
 * 
 * This component catches JavaScript errors anywhere in the child component tree,
 * logs those errors, and displays a fallback UI.
 */
class ErrorBoundary extends Component<ErrorBoundaryProps, ErrorBoundaryState> {
  public state: ErrorBoundaryState = {
    hasError: false
  };

  /**
   * Static method to catch errors in the component tree
   */
  public static getDerivedStateFromError(error: Error): ErrorBoundaryState {
    return { hasError: true, error };
  }

  /**
   * Method called when an error is caught
   */
  public componentDidCatch(error: Error, errorInfo: ErrorInfo) {
    console.error('SAP Component Error:', error, errorInfo);
    
    // Call the provided error handler if available
    if (this.props.onError) {
      this.props.onError(error, errorInfo);
    }
  }

  /**
   * Method to reset the error state
   */
  public resetError = () => {
    this.setState({ hasError: false, error: undefined, errorInfo: undefined });
  };

  /**
   * Render method
   */
  public render() {
    if (this.state.hasError) {
      // If a fallback UI is provided, render it
      if (this.props.fallback) {
        return this.props.fallback;
      }

      // Default fallback UI
      return (
        <div className="sap-error-boundary">
          <SAPAlert
            variant="error"
            title="Something went wrong"
            message="An unexpected error occurred in this component."
            actions={
              <SAPButton variant="primary" onClick={this.resetError}>
                Try Again
              </SAPButton>
            }
          />
          
          {/* Development mode error details */}
          {process.env.NODE_ENV === 'development' && this.state.error && (
            <div className="sap-error-details" style={{ marginTop: '1rem', padding: '1rem', backgroundColor: '#fef2f2', borderRadius: '0.5rem' }}>
              <h3 style={{ color: '#dc2626', margin: '0 0 0.5rem 0' }}>Error Details</h3>
              <p style={{ margin: '0.5rem 0', fontWeight: 'bold' }}>{this.state.error.message}</p>
              {this.state.error.stack && (
                <pre style={{ 
                  fontSize: '0.875rem', 
                  overflow: 'auto', 
                  backgroundColor: '#fee2e2', 
                  padding: '0.5rem', 
                  borderRadius: '0.25rem',
                  maxHeight: '200px'
                }}>
                  {this.state.error.stack}
                </pre>
              )}
            </div>
          )}
        </div>
      );
    }

    return this.props.children;
  }
}

export default ErrorBoundary;