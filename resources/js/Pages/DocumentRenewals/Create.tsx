import { Head, Link, useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { PageHeader } from '@/components/ui/page-header';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ArrowLeft, Upload, Calendar, FileText, User, Car } from 'lucide-react';
import { PageProps } from '@/types';
import { useState, useRef } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';

interface Driver {
  id: number;
  name: string;
  license_number: string;
  license_expiry_date: string | null;
}

interface Vehicle {
  id: number;
  registration_number: string;
  make: string;
  model: string;
  insurance_expiry_date: string | null;
}

interface Props extends PageProps {
  drivers: Driver[];
  vehicles: Vehicle[];
  preselected?: {
    renewable_type: 'driver' | 'vehicle';
    renewable_id: number;
    document_type: 'license' | 'insurance';
  };
}

type FormState = {
  renewable_type: 'driver' | 'vehicle';
  renewable_id: string; // keep as string for form compatibility
  document_type: 'license' | 'insurance';
  new_expiry: string;
  document?: File | null;
  notes?: string;
};

export default function CreateDocumentRenewal({ drivers, vehicles, preselected }: Props) {
  const fileInputRef = useRef<HTMLInputElement>(null);
  const [selectedFile, setSelectedFile] = useState<File | null>(null);
  const [selectedRenewable, setSelectedRenewable] = useState<Driver | Vehicle | null>(null);

  const { data, setData, post, processing, errors, reset } = useForm<Record<string, any>>({
    renewable_type: preselected?.renewable_type || 'driver',
    renewable_id: preselected?.renewable_id ? String(preselected.renewable_id) : '',
    document_type: preselected?.document_type || 'license',
    new_expiry: '',
    document: null,
    notes: '',
  });

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    // Ensure the file is included in the form data managed by useForm
    if (selectedFile) {
      setData('document', selectedFile as any);
    }

    post('/document-renewals', {
      forceFormData: true,
      onSuccess: () => {
        reset();
        setSelectedFile(null);
        if (fileInputRef.current) {
          fileInputRef.current.value = '';
        }
      },
    });
  };

  const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (file) {
      setSelectedFile(file);
    }
  };

  const handleRenewableTypeChange = (value: 'driver' | 'vehicle') => {
    setData('renewable_type', value);
    setData('renewable_id', '');
    setData('document_type', value === 'driver' ? 'license' : 'insurance');
    setSelectedRenewable(null);
  };

  const handleRenewableIdChange = (value: string) => {
    setData('renewable_id', value);
    const id = parseInt(value);
    if (data.renewable_type === 'driver') {
      const driver = drivers.find(d => d.id === id);
      setSelectedRenewable(driver || null);
    } else {
      const vehicle = vehicles.find(v => v.id === id);
      setSelectedRenewable(vehicle || null);
    }
  };

  const getCurrentExpiryDate = () => {
    if (!selectedRenewable) return null;
    
    if (data.renewable_type === 'driver') {
      return (selectedRenewable as Driver).license_expiry_date;
    } else {
      return (selectedRenewable as Vehicle).insurance_expiry_date;
    }
  };

  const formatFileSize = (bytes: number): string => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  };

  const currentExpiry = getCurrentExpiryDate();

  return (
    <DashboardLayout title="Submit Document Renewal">
      <Head title="Submit Document Renewal" />
      
      <div className="space-y-6">
        <PageHeader
          title="Submit Document Renewal"
          description="Submit a new document renewal request"
        >
          <Button variant="outline" asChild>
            <Link href="/document-renewals">
              <ArrowLeft className="h-4 w-4 mr-2" />
              Back to Renewals
            </Link>
          </Button>
        </PageHeader>

        <div className="max-w-2xl">
          <Card>
            <CardHeader>
              <CardTitle>Document Renewal Request</CardTitle>
              <CardDescription>
                Fill out the form below to submit a document renewal request
              </CardDescription>
            </CardHeader>
            <CardContent>
              <form onSubmit={handleSubmit} className="space-y-6">
                {/* Renewable Type Selection */}
                <div className="space-y-2">
                  <Label htmlFor="renewable_type">Subject Type</Label>
                  <Select
                    value={data.renewable_type}
                    onValueChange={handleRenewableTypeChange}
                  >
                    <SelectTrigger>
                      <SelectValue placeholder="Select subject type" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="driver">
                        <div className="flex items-center gap-2">
                          <User className="h-4 w-4" />
                          Driver
                        </div>
                      </SelectItem>
                      <SelectItem value="vehicle">
                        <div className="flex items-center gap-2">
                          <Car className="h-4 w-4" />
                          Vehicle
                        </div>
                      </SelectItem>
                    </SelectContent>
                  </Select>
                  {errors.renewable_type && (
                    <p className="text-sm text-red-600">{errors.renewable_type}</p>
                  )}
                </div>

                {/* Renewable Selection */}
                <div className="space-y-2">
                  <Label htmlFor="renewable_id">
                    {data.renewable_type === 'driver' ? 'Driver' : 'Vehicle'}
                  </Label>
                  <Select
                    value={data.renewable_id}
                    onValueChange={handleRenewableIdChange}
                  >
                    <SelectTrigger>
                      <SelectValue placeholder={`Select ${data.renewable_type}`} />
                    </SelectTrigger>
                    <SelectContent>
                      {data.renewable_type === 'driver' ? (
                        drivers.map((driver) => (
                          <SelectItem key={driver.id} value={driver.id.toString()}>
                            <div>
                              <div className="font-medium">{driver.name}</div>
                              <div className="text-sm text-muted-foreground">
                                License: {driver.license_number}
                              </div>
                            </div>
                          </SelectItem>
                        ))
                      ) : (
                        vehicles.map((vehicle) => (
                          <SelectItem key={vehicle.id} value={vehicle.id.toString()}>
                            <div>
                              <div className="font-medium">{vehicle.registration_number}</div>
                              <div className="text-sm text-muted-foreground">
                                {vehicle.make} {vehicle.model}
                              </div>
                            </div>
                          </SelectItem>
                        ))
                      )}
                    </SelectContent>
                  </Select>
                  {errors.renewable_id && (
                    <p className="text-sm text-red-600">{errors.renewable_id}</p>
                  )}
                </div>

                {/* Document Type */}
                <div className="space-y-2">
                  <Label htmlFor="document_type">Document Type</Label>
                  <Select
                    value={data.document_type}
                    onValueChange={(value: 'license' | 'insurance') => setData('document_type', value)}
                  >
                    <SelectTrigger>
                      <SelectValue placeholder="Select document type" />
                    </SelectTrigger>
                    <SelectContent>
                      {data.renewable_type === 'driver' && (
                        <SelectItem value="license">Driver License</SelectItem>
                      )}
                      {data.renewable_type === 'vehicle' && (
                        <SelectItem value="insurance">Vehicle Insurance</SelectItem>
                      )}
                    </SelectContent>
                  </Select>
                  {errors.document_type && (
                    <p className="text-sm text-red-600">{errors.document_type}</p>
                  )}
                </div>

                {/* Current Expiry Date Display */}
                {currentExpiry && (
                  <Alert>
                    <Calendar className="h-4 w-4" />
                    <AlertDescription>
                      Current expiry date: <strong>{new Date(currentExpiry).toLocaleDateString()}</strong>
                    </AlertDescription>
                  </Alert>
                )}

                {/* New Expiry Date */}
                <div className="space-y-2">
                  <Label htmlFor="new_expiry">New Expiry Date</Label>
                  <Input
                    id="new_expiry"
                    type="date"
                    value={data.new_expiry}
                    onChange={(e) => setData('new_expiry', e.target.value)}
                    required
                  />
                  {errors.new_expiry && (
                    <p className="text-sm text-red-600">{errors.new_expiry}</p>
                  )}
                </div>

                {/* Document Upload */}
                <div className="space-y-2">
                  <Label htmlFor="document">Upload New Document (Optional)</Label>
                  <div className="border-2 border-dashed border-gray-300 rounded-lg p-6">
                    <div className="text-center">
                      <Upload className="mx-auto h-12 w-12 text-gray-400" />
                      <div className="mt-4">
                        <label htmlFor="document" className="cursor-pointer">
                          <span className="mt-2 block text-sm font-medium text-gray-900">
                            Click to upload or drag and drop
                          </span>
                          <span className="mt-1 block text-sm text-gray-500">
                            PDF, PNG, JPG up to 10MB
                          </span>
                        </label>
                        <input
                          ref={fileInputRef}
                          id="document"
                          name="document"
                          type="file"
                          className="sr-only"
                          accept=".pdf,.png,.jpg,.jpeg"
                          onChange={handleFileChange}
                        />
                      </div>
                    </div>
                  </div>
                  {selectedFile && (
                    <div className="flex items-center gap-2 p-3 bg-gray-50 rounded-lg">
                      <FileText className="h-5 w-5 text-gray-500" />
                      <div className="flex-1">
                        <div className="text-sm font-medium">{selectedFile.name}</div>
                        <div className="text-xs text-gray-500">{formatFileSize(selectedFile.size)}</div>
                      </div>
                      <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => {
                          setSelectedFile(null);
                          if (fileInputRef.current) {
                            fileInputRef.current.value = '';
                          }
                        }}
                      >
                        Remove
                      </Button>
                    </div>
                  )}
                  {errors.document && (
                    <p className="text-sm text-red-600">{errors.document}</p>
                  )}
                </div>

                {/* Notes */}
                <div className="space-y-2">
                  <Label htmlFor="notes">Notes (Optional)</Label>
                  <Textarea
                    id="notes"
                    placeholder="Add any additional notes about this renewal..."
                    value={data.notes}
                    onChange={(e) => setData('notes', e.target.value)}
                    rows={3}
                  />
                  {errors.notes && (
                    <p className="text-sm text-red-600">{errors.notes}</p>
                  )}
                </div>

                {/* Submit Button */}
                <div className="flex justify-end gap-3">
                  <Button type="button" variant="outline" asChild>
                    <Link href="/document-renewals">Cancel</Link>
                  </Button>
                  <Button type="submit" disabled={processing || !data.renewable_id || !data.new_expiry}>
                    {processing ? 'Submitting...' : 'Submit Renewal Request'}
                  </Button>
                </div>
              </form>
            </CardContent>
          </Card>
        </div>
      </div>
    </DashboardLayout>
  );
}
