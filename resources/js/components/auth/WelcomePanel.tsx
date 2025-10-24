import React, { useEffect, useRef } from 'react';
import { FeatureHighlight } from '@/types/auth';

interface WelcomePanelProps {
  logo?: string;
  companyName?: string;
  features: FeatureHighlight[];
  className?: string;
}

export const WelcomePanel: React.FC<WelcomePanelProps> = ({ 
  logo, 
  companyName = 'SDATIMS',
  features,
  className = ''
}) => {
  const animationRef = useRef<HTMLDivElement>(null);

  // Pause animation when user prefers reduced motion
  useEffect(() => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    
    const handleMotionChange = (e: MediaQueryListEvent) => {
      if (animationRef.current) {
        if (e.matches) {
          animationRef.current.style.animationPlayState = 'paused';
        } else {
          animationRef.current.style.animationPlayState = 'running';
        }
      }
    };

    // Set initial state
    if (animationRef.current && prefersReducedMotion.matches) {
      animationRef.current.style.animationPlayState = 'paused';
    }

    // Listen for changes
    prefersReducedMotion.addEventListener('change', handleMotionChange);

    return () => {
      prefersReducedMotion.removeEventListener('change', handleMotionChange);
    };
  }, []);

  return (
    <div className={`welcome-panel ${className}`} role="complementary" aria-label="Welcome information">
      <div className="welcome-content fade-in" ref={animationRef}>
        <div className="welcome-logo-container">
          <img 
            src={logo || '/logo-sdatims.png'} 
            alt={`${companyName} Logo`} 
            className="welcome-logo-image"
            loading="eager"
            onError={(e) => {
              // Fallback if logo fails to load
              console.warn('Logo failed to load:', e.currentTarget.src);
            }}
          />
        </div>
        
        <header>
          <h1 className="welcome-title">
            Welcome to {companyName}
          </h1>
          
          <p className="welcome-description">
            Secure Digital Asset & Transport Information Management System. 
            Your gateway to comprehensive fleet operations and government transport services.
          </p>
        </header>
        
        <section className="feature-highlights" aria-label="System features" role="list">
          {features.map((feature, index) => (
            <div 
              key={index} 
              className="feature-item"
              role="listitem"
              style={{
                animationDelay: `${(index * 0.15) + 0.3}s`
              }}
            >
              <div 
                className="feature-icon" 
                dangerouslySetInnerHTML={{ __html: feature.icon }}
                aria-hidden="true"
              />
              <div className="feature-content">
                <span className="feature-text">{feature.text}</span>
                {feature.description && (
                  <span 
                    className="feature-description"
                    title={feature.description}
                  >
                    {feature.description}
                  </span>
                )}
              </div>
            </div>
          ))}
        </section>
      </div>
    </div>
  );
};