import { Head } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { PageHeader } from '@/components/ui/page-header';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Construction } from 'lucide-react';
import { PageProps } from '@/types';

interface Props extends PageProps {
  // Add specific props here
}

export default function Dashboard({ }: Props) {
  return (
    <DashboardLayout>
      <Head title="Driver Qualification Dashboard" />
      
      <div className="space-y-6">
        <PageHeader
          title="Driver Qualification Dashboard"
          description="This page is under development"
        />
        
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Construction className="h-5 w-5" />
              Under Development
            </CardTitle>
            <CardDescription>
              This page is being developed and will be available soon.
            </CardDescription>
          </CardHeader>
          <CardContent className="text-center py-12">
            <div className="max-w-md mx-auto space-y-4">
              <Construction className="h-16 w-16 mx-auto text-muted-foreground" />
              <div>
                <h3 className="text-lg font-semibold">Driver Qualification Dashboard</h3>
                <p className="text-muted-foreground">
                  This feature is currently under development. Please check back later.
                </p>
              </div>
              <Button variant="outline" onClick={() => window.history.back()}>
                Go Back
              </Button>
            </div>
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  );
}