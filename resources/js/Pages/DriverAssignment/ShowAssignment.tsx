import { Head, router } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { PageHeader } from '@/components/ui/page-header';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { SAPButton } from '@/components/sap';
import { ArrowLeft, User, Car, SquareArrowOutUpRight } from 'lucide-react';
import { PageProps } from '@/types';

interface Props extends PageProps {
  assignment: {
    id: number;
    start_date: string;
    expected_end_date?: string | null;
    priority?: string;
    purpose?: string;
    driver: { id: number; name: string; personal_number?: string };
    vehicle: { id: number; registration_number: string; make?: string; model?: string };
  };
}

export default function ShowAssignment({ assignment }: Props) {
  return (
    <DashboardLayout title='Assignment Details'>
      <Head title='Assignment Details' />

      <div className='space-y-6'>
        <PageHeader
          title={`Assignment #${assignment.id}`}
          description={`${assignment.driver.name} • ${assignment.vehicle.registration_number}`}
        >
          <div className='flex gap-2'>
            <SAPButton
              variant='secondary'
              icon={<ArrowLeft className='h-4 w-4' />}
              onClick={() => router.get('/driver-assignments/current')}
            >
              Back to Current
            </SAPButton>
            <SAPButton
              variant='secondary'
              icon={<User className='h-4 w-4' />}
              onClick={() => router.get(`/drivers/${assignment.driver.id}`)}
            >
              Back to Driver
            </SAPButton>
            <SAPButton
              variant='primary'
              icon={<SquareArrowOutUpRight className='h-4 w-4' />}
              onClick={() => router.get(`/driver-assignments/${assignment.id}/end`)}
            >
              End Assignment
            </SAPButton>
          </div>
        </PageHeader>

        <Card>
          <CardHeader>
            <CardTitle>Summary</CardTitle>
            <CardDescription>Assignment core details</CardDescription>
          </CardHeader>
          <CardContent>
            <div className='grid grid-cols-1 md:grid-cols-2 gap-3 text-sm'>
              <div>
                <div className='text-muted-foreground'>Driver</div>
                <div className='font-medium'>{assignment.driver.name}</div>
              </div>
              <div>
                <div className='text-muted-foreground'>Vehicle</div>
                <div className='font-medium'>{assignment.vehicle.registration_number}</div>
              </div>
              <div>
                <div className='text-muted-foreground'>Start Date</div>
                <div className='font-medium'>{new Date(assignment.start_date).toLocaleDateString()}</div>
              </div>
              <div>
                <div className='text-muted-foreground'>Expected End</div>
                <div className='font-medium'>{assignment.expected_end_date ? new Date(assignment.expected_end_date).toLocaleDateString() : '—'}</div>
              </div>
              <div>
                <div className='text-muted-foreground'>Priority</div>
                <div className='font-medium'>{assignment.priority ?? 'Normal'}</div>
              </div>
              <div>
                <div className='text-muted-foreground'>Purpose</div>
                <div className='font-medium'>{assignment.purpose ?? '—'}</div>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </DashboardLayout>
  );
}
