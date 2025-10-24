import React from 'react';

interface MobileHeaderProps {
  logo?: string;
  companyName?: string;
}

export const MobileHeader: React.FC<MobileHeaderProps> = ({ 
  logo, 
  companyName = 'Portal' 
}) => {
  return (
    <div className="mobile-header fade-in">
      <div className="mobile-logo-container">
        <img 
          src={logo || '/logo-sdatims.png'} 
          alt={`${companyName} Logo`} 
          className="mobile-logo-image" 
        />
      </div>
      <h1 className="mobile-welcome-title">
        Welcome Back
      </h1>
    </div>
  );
};