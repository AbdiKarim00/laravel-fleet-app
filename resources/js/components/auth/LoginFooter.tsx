import React from 'react';

interface LoginFooterProps {
  showAccessRequest?: boolean;
  showContactAdmin?: boolean;
  accessRequestUrl?: string;
  companyName?: string;
  year?: number;
}

export const LoginFooter: React.FC<LoginFooterProps> = ({
  showAccessRequest = true,
  accessRequestUrl = '/access-request',
  companyName = 'Government of Kenya',
  year = new Date().getFullYear(),
}) => {
  return (
    <div className="login-footer">
      <div className="login-footer-links">
        {showAccessRequest && (
          <a 
            href={accessRequestUrl} 
            className="login-footer-link"
            aria-label="Request access to the system"
          >
            Request Access
          </a>
        )}
      </div>
      
      <div className="login-footer-copyright">
        <p>© {year} {companyName}. All rights reserved.</p>
        <p>SDATIMS - Secure Digital Asset & Transport Information Management System</p>
      </div>
    </div>
  );
};