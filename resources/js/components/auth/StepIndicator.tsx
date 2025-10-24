import React from 'react';
import { Check } from 'lucide-react';

interface Step {
    id: number;
    title: string;
    description: string;
}

interface StepIndicatorProps {
    steps: Step[];
    currentStep: number;
    className?: string;
}

export const StepIndicator: React.FC<StepIndicatorProps> = ({
    steps,
    currentStep,
    className = '',
}) => {
    return (
        <div className={`step-indicator ${className}`}>
            <div className="step-indicator-container">
                {steps.map((step, index) => {
                    const isCompleted = step.id < currentStep;
                    const isCurrent = step.id === currentStep;
                    const isUpcoming = step.id > currentStep;
                    
                    return (
                        <div key={step.id} className="step-indicator-item">
                            {/* Step Circle */}
                            <div className={`step-circle ${
                                isCompleted ? 'step-circle--completed' :
                                isCurrent ? 'step-circle--current' :
                                'step-circle--upcoming'
                            }`}>
                                {isCompleted ? (
                                    <Check className="step-check-icon" />
                                ) : (
                                    <span className="step-number">{step.id}</span>
                                )}
                            </div>
                            
                            {/* Step Content */}
                            <div className="step-content">
                                <div className={`step-title ${
                                    isCompleted ? 'step-title--completed' :
                                    isCurrent ? 'step-title--current' :
                                    'step-title--upcoming'
                                }`}>
                                    {step.title}
                                </div>
                                <div className="step-description">
                                    {step.description}
                                </div>
                            </div>
                            
                            {/* Connector Line */}
                            {index < steps.length - 1 && (
                                <div className={`step-connector ${
                                    step.id < currentStep ? 'step-connector--completed' : 'step-connector--upcoming'
                                }`} />
                            )}
                        </div>
                    );
                })}
            </div>
        </div>
    );
};