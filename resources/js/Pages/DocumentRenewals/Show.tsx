import { Head, Link, router, useForm } from '@inertiajs/react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { PageHeader } from '@/components/ui/page-header';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Textarea } from '@/components/ui/textarea';
import { Label } from '@/components/ui/label';
import { 
  ArrowLeft, 
  Calendar, 
  FileText, 
  User, 
  Car, 
  CheckCircle, 
  XCircle, 
  Clock,
  Download,
  MessageSquare
} from 'lucide-react';
import { PageProps } from '@/types';
import { DocumentRenewal } from '@/types/document-renewal';
import { format } from 'date-fns';
import { useState } from 'react';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/components/ui/dialog';

interface Props extends PageProps {
  renewal: DocumentRenewal;
}

export default function ShowDocumentRenewal({ renewal }: Props) {
  const [showApprovalDialog, setShowApprovalDialog] = useState(false);
  const [showRejectionDialog, setShowRejectionDialog] = useState(false);

  const { data: approvalData, setData: setApprovalData, post: postApproval, processing: processingApproval } = useForm({
    notes: '',
  });

  const { data: rejectionData, setData: setRejectionData, post: postRejection, processing: processingRejection } = useForm({
    notes: '',
  });

  const handleApprove = (e: React.FormEvent) => {
    e.preventDefault();
    postApproval(`/document-renewals/${renewal.id}/approve`, {
      onSuccess: () => {
        setShowApprovalDialog(false);
        setApprovalData('notes', '');
      },
    });
  };

  const handleReject = (e: React.FormEvent) => {
    e.preventDefault();
    postRejection(`/document-renewals/${renewal.id}/reject`, {
      onSuccess: () => {
        setShowRejectionDialog(false);
        setRejectionData('notes', '');
      },
    });
  };

  const getStatusBadge = (status: DocumentRenewal['status']) => {
    const variants = {
      'pending': { variant: 'maintenance', label: 'Pending', icon: Clock },
      'approved': { variant: 'available', label: 'Approved', icon: CheckCircle },
      'rejected': { variant: 'damaged', label: 'Rejected', icon: XCircle },
    } as const;

    const { variant, label, icon: Icon } = variants[status];
    return (
      <Badge variant={variant} className="flex items-center gap-1">
        <Icon className="h-3 w-3" />
        {label}
      </Badge>
    );
  };

  const getDocumentTypeBadge = (type: DocumentRenewal['document_type']) => {
    const variants = {
      'license': { variant: 'secondary', label: 'Driver License' },
      'insurance': { variant: 'outline', label: 'Vehicle Insurance' },
    } as const;

    const { variant, label } = variants[type];
    return <Badge variant={variant}>{label}</Badge>;
  };

  const getRenewableTypeIcon = (type: string) => {
    return type === 'Driver' ? <User className="h-5 w-5" /> : <Car className="h-5 w-5" />;
  };

  const formatDate = (dateString: string) => {
    return format(new Date(dateString), 'MMMM dd, yyyy');
  };

  const formatDateTime = (dateString: string) => {
    return format(new Date(dateString), 'MMMM dd, yyyy \'at\' h:mm a');
  };

  return (
    <DashboardLayout title="Document Renewal Details">
      <Head title={`Document Renewal #${renewal.id}`} />
      
      <div className="space-y-6">
        <PageHeader
          title={`Document Renewal #${renewal.id}`}
          description="View and manage document renewal request details"
        >
          <div className="flex gap-2">
            <Button variant="outline" asChild>
              <Link href="/document-renewals">
                <ArrowLeft className="h-4 w-4 mr-2" />
                Back to Renewals
              </Link>
            </Button>
            {renewal.status === 'pending' && (
              <>
                <Dialog open={showApprovalDialog} onOpenChange={setShowApprovalDialog}>
                  <DialogTrigger asChild>
                    <Button>
                      <CheckCircle className="h-4 w-4 mr-2" />
                      Approve
                    </Button>
                  </DialogTrigger>
                  <DialogContent>
                    <DialogHeader>
                      <DialogTitle>Approve Document Renewal</DialogTitle>
                      <DialogDescription>
                        Are you sure you want to approve this document renewal request? This will update the expiry date.
                      </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleApprove}>
                      <div className="space-y-4 py-4">
                        <div className="space-y-2">
                          <Label htmlFor="approval-notes">Notes (Optional)</Label>
                          <Textarea
                            id="approval-notes"
                            placeholder="Add any notes about this approval..."
                            value={approvalData.notes}
                            onChange={(e) => setApprovalData('notes', e.target.value)}
                            rows={3}
                          />
                        </div>
                      </div>
                      <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setShowApprovalDialog(false)}>
                          Cancel
                        </Button>
                        <Button type="submit" disabled={processingApproval}>
                          {processingApproval ? 'Approving...' : 'Approve Renewal'}
                        </Button>
                      </DialogFooter>
                    </form>
                  </DialogContent>
                </Dialog>

                <Dialog open={showRejectionDialog} onOpenChange={setShowRejectionDialog}>
                  <DialogTrigger asChild>
                    <Button variant="destructive">
                      <XCircle className="h-4 w-4 mr-2" />
                      Reject
                    </Button>
                  </DialogTrigger>
                  <DialogContent>
                    <DialogHeader>
                      <DialogTitle>Reject Document Renewal</DialogTitle>
                      <DialogDescription>
                        Are you sure you want to reject this document renewal request? Please provide a reason.
                      </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleReject}>
                      <div className="space-y-4 py-4">
                        <div className="space-y-2">
                          <Label htmlFor="rejection-notes">Reason for Rejection *</Label>
                          <Textarea
                            id="rejection-notes"
                            placeholder="Please provide a reason for rejecting this renewal..."
                            value={rejectionData.notes}
                            onChange={(e) => setRejectionData('notes', e.target.value)}
                            rows={3}
                            required
                          />
                        </div>
                      </div>
                      <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setShowRejectionDialog(false)}>
                          Cancel
                        </Button>
                        <Button type="submit" variant="destructive" disabled={processingRejection || !rejectionData.notes.trim()}>
                          {processingRejection ? 'Rejecting...' : 'Reject Renewal'}
                        </Button>
                      </DialogFooter>
                    </form>
                  </DialogContent>
                </Dialog>
              </>
            )}
          </div>
        </PageHeader>

        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          {/* Main Details */}
          <div className="lg:col-span-2 space-y-6">
            {/* Renewal Overview */}
            <Card>
              <CardHeader>
                <CardTitle className="flex items-center gap-2">
                  {getRenewableTypeIcon(renewal.renewable.type)}
                  Renewal Overview
                </CardTitle>
              </CardHeader>
              <CardContent className="space-y-4">
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <Label className="text-sm font-medium text-muted-foreground">Subject</Label>
                    <div className="mt-1">
                      <div className="font-medium">{renewal.renewable.name}</div>
                      <div className="text-sm text-muted-foreground">
                        {renewal.renewable.type} #{renewal.renewable.id}
                      </div>
                    </div>
                  </div>
                  <div>
                    <Label className="text-sm font-medium text-muted-foreground">Document Type</Label>
                    <div className="mt-1">
                      {getDocumentTypeBadge(renewal.document_type)}
                    </div>
                  </div>
                </div>

                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <Label className="text-sm font-medium text-muted-foreground">Previous Expiry</Label>
                    <div className="mt-1 flex items-center gap-2">
                      <Calendar className="h-4 w-4 text-muted-foreground" />
                      <span className="font-medium">{formatDate(renewal.previous_expiry)}</span>
                    </div>
                  </div>
                  <div>
                    <Label className="text-sm font-medium text-muted-foreground">New Expiry</Label>
                    <div className="mt-1 flex items-center gap-2">
                      <Calendar className="h-4 w-4 text-muted-foreground" />
                      <span className="font-medium text-green-600">{formatDate(renewal.new_expiry)}</span>
                    </div>
                  </div>
                </div>

                <div>
                  <Label className="text-sm font-medium text-muted-foreground">Status</Label>
                  <div className="mt-1">
                    {getStatusBadge(renewal.status)}
                  </div>
                </div>
              </CardContent>
            </Card>

            {/* Document */}
            {renewal.document_url && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center gap-2">
                    <FileText className="h-5 w-5" />
                    Uploaded Document
                  </CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="flex items-center justify-between p-4 border rounded-lg">
                    <div className="flex items-center gap-3">
                      <FileText className="h-8 w-8 text-blue-500" />
                      <div>
                        <div className="font-medium">Renewal Document</div>
                        <div className="text-sm text-muted-foreground">
                          Uploaded on {formatDate(renewal.created_at)}
                        </div>
                      </div>
                    </div>
                    <Button variant="outline" size="sm" asChild>
                      <a href={renewal.document_url} target="_blank" rel="noopener noreferrer">
                        <Download className="h-4 w-4 mr-2" />
                        View Document
                      </a>
                    </Button>
                  </div>
                </CardContent>
              </Card>
            )}

            {/* Notes */}
            {renewal.notes && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center gap-2">
                    <MessageSquare className="h-5 w-5" />
                    Notes
                  </CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="p-4 bg-gray-50 rounded-lg">
                    <p className="text-sm whitespace-pre-wrap">{renewal.notes}</p>
                  </div>
                </CardContent>
              </Card>
            )}
          </div>

          {/* Sidebar */}
          <div className="space-y-6">
            {/* Submission Details */}
            <Card>
              <CardHeader>
                <CardTitle>Submission Details</CardTitle>
              </CardHeader>
              <CardContent className="space-y-4">
                <div>
                  <Label className="text-sm font-medium text-muted-foreground">Submitted By</Label>
                  <div className="mt-1">
                    <div className="font-medium">{renewal.submitted_by.name}</div>
                    <div className="text-sm text-muted-foreground">{renewal.submitted_by.email}</div>
                  </div>
                </div>
                <div>
                  <Label className="text-sm font-medium text-muted-foreground">Submitted Date</Label>
                  <div className="mt-1 text-sm">{formatDateTime(renewal.created_at)}</div>
                </div>
                {renewal.approved_by && (
                  <>
                    <div>
                      <Label className="text-sm font-medium text-muted-foreground">
                        {renewal.status === 'approved' ? 'Approved By' : 'Rejected By'}
                      </Label>
                      <div className="mt-1">
                        <div className="font-medium">{renewal.approved_by.name}</div>
                        <div className="text-sm text-muted-foreground">{renewal.approved_by.email}</div>
                      </div>
                    </div>
                    <div>
                      <Label className="text-sm font-medium text-muted-foreground">
                        {renewal.status === 'approved' ? 'Approved Date' : 'Rejected Date'}
                      </Label>
                      <div className="mt-1 text-sm">{formatDateTime(renewal.updated_at)}</div>
                    </div>
                  </>
                )}
              </CardContent>
            </Card>

            {/* Timeline */}
            <Card>
              <CardHeader>
                <CardTitle>Timeline</CardTitle>
              </CardHeader>
              <CardContent>
                <div className="space-y-4">
                  <div className="flex items-start gap-3">
                    <div className="w-2 h-2 bg-blue-500 rounded-full mt-2"></div>
                    <div className="flex-1">
                      <div className="text-sm font-medium">Renewal Submitted</div>
                      <div className="text-xs text-muted-foreground">
                        {formatDateTime(renewal.created_at)}
                      </div>
                      <div className="text-xs text-muted-foreground">
                        by {renewal.submitted_by.name}
                      </div>
                    </div>
                  </div>
                  {renewal.status !== 'pending' && (
                    <div className="flex items-start gap-3">
                      <div className={`w-2 h-2 rounded-full mt-2 ${
                        renewal.status === 'approved' ? 'bg-green-500' : 'bg-red-500'
                      }`}></div>
                      <div className="flex-1">
                        <div className="text-sm font-medium">
                          Renewal {renewal.status === 'approved' ? 'Approved' : 'Rejected'}
                        </div>
                        <div className="text-xs text-muted-foreground">
                          {formatDateTime(renewal.updated_at)}
                        </div>
                        {renewal.approved_by && (
                          <div className="text-xs text-muted-foreground">
                            by {renewal.approved_by.name}
                          </div>
                        )}
                      </div>
                    </div>
                  )}
                </div>
              </CardContent>
            </Card>
          </div>
        </div>
      </div>
    </DashboardLayout>
  );
}
