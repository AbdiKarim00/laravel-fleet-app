import React from 'react';
import { Clock, CheckCircle, XCircle, AlertTriangle } from 'lucide-react';
import { SAPBadge } from '@/components/sap';

interface AccessRequestStatusIndicatorProps {
    status: string;
    size?: 'sm' | 'md' | 'lg';
    showIcon?: boolean;
    showText?: boolean;
    className?: string;
}

export default function AccessRequestStatusIndicator({
    status,
    size = 'md',
    showIcon = true,
    showText = true,
    className = ''
}: AccessRequestStatusIndicatorProps) {
    const getStatusConfig = (status: string) => {
        switch (status.toLowerCase()) {
            case 'approved':
                return {
                    text: 'Approved',
                    variant: 'success' as const,
                    icon: CheckCircle,
                    color: '#10B981'
                };
            case 'rejected':
                return {
                    text: 'Rejected',
                    variant: 'error' as const,
                    icon: XCircle,
                    color: '#EF4444'
                };
            case 'pending':
                return {
                    text: 'Pending Admin Approval',
                    variant: 'warning' as const,
                    icon: Clock,
                    color: '#F59E0B'
                };
            default:
                return {
                    text: 'Unknown',
                    variant: 'neutral' as const,
                    icon: AlertTriangle,
                    color: '#6B7280'
                };
        }
    };

    const config = getStatusConfig(status);
    const IconComponent = config.icon;
    
    const iconSize = size === 'sm' ? 14 : size === 'lg' ? 20 : 16;

    if (!showText && showIcon) {
        // Icon only mode
        return (
            <div className={`inline-flex items-center ${className}`}>
                <IconComponent size={iconSize} style={{ color: config.color }} />
            </div>
        );
    }

    if (!showIcon && showText) {
        // Text only mode (using SAPBadge)
        return (
            <SAPBadge 
                variant={config.variant} 
                size={size}
                className={className}
            >
                {config.text}
            </SAPBadge>
        );
    }

    // Both icon and text mode
    return (
        <div className={`inline-flex items-center gap-2 ${className}`}>
            <IconComponent size={iconSize} style={{ color: config.color }} />
            <SAPBadge variant={config.variant} size={size}>
                {config.text}
            </SAPBadge>
        </div>
    );
}

// Export utility functions for use in other components
export const getSimplifiedStatusText = (status: string): string => {
    switch (status.toLowerCase()) {
        case 'approved':
            return 'Approved';
        case 'rejected':
            return 'Rejected';
        case 'pending':
            return 'Pending Admin Approval';
        default:
            return 'Unknown';
    }
};

export const getStatusIcon = (status: string, size: number = 16) => {
    switch (status.toLowerCase()) {
        case 'approved':
            return <CheckCircle size={size} style={{ color: '#10B981' }} />;
        case 'rejected':
            return <XCircle size={size} style={{ color: '#EF4444' }} />;
        case 'pending':
            return <Clock size={size} style={{ color: '#F59E0B' }} />;
        default:
            return <AlertTriangle size={size} style={{ color: '#6B7280' }} />;
    }
};

export const getStatusVariant = (status: string): 'success' | 'error' | 'warning' | 'neutral' => {
    switch (status.toLowerCase()) {
        case 'approved':
            return 'success';
        case 'rejected':
            return 'error';
        case 'pending':
            return 'warning';
        default:
            return 'neutral';
    }
};