import React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

interface SAPSectionProps {
  title: string;
  icon?: React.ReactNode;
  description?: string;
  children: React.ReactNode;
}

export default function SAPSection({ title, icon, description, children }: SAPSectionProps) {
  return (
    <Card className="bg-white text-black">
      <CardHeader className="bg-white text-black">
        <CardTitle className="flex items-center space-x-2 text-black">
          {icon && <span className="text-black">{icon}</span>}
          <span>{title}</span>
        </CardTitle>
        {description && <p className="text-muted-foreground text-black">{description}</p>}
      </CardHeader>
      <CardContent className="bg-white text-black">
        {children}
      </CardContent>
    </Card>
  );
} 