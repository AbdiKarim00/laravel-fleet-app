import React, { useState } from 'react';
import DashboardLayout from '@/layouts/DashboardLayout';
import { Head, router } from '@inertiajs/react';
import { PageProps } from '@/types';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Settings, CheckCircle, Clock, AlertTriangle, Database, RefreshCw } from 'lucide-react';

interface MigrationStatusProps extends PageProps {
  migrationStatus: any;
  lastUpdated: string;
  error?: string;
}

export default function MigrationStatus({ auth, migrationStatus, lastUpdated, error }: MigrationStatusProps) {
  const [isRefreshing, setIsRefreshing] = useState(false);

  const handleRefresh = () => {
    setIsRefreshing(true);
    router.reload({
      onFinish: () => setIsRefreshing(false),
    });
  };

  return (
    <DashboardLayout
      title="Migration Status"
      subtitle="Monitor database schema migrations and version control"
      breadcrumbs={[
        { label: 'Admin', href: '/admin' },
        { label: 'Database', href: '/admin/database' },
        { label: 'Migration Status' }
      ]}
      actions={
        <Button 
          onClick={handleRefresh} 
          disabled={isRefreshing}
          variant="outline"
          size="sm"
          className="gap-2"
        >
          <RefreshCw className={`h-4 w-4 ${isRefreshing ? 'animate-spin' : ''}`} />
          {isRefreshing ? 'Refreshing...' : 'Refresh'}
        </Button>
      }
    >
      <Head title="Migration Status - Admin" />
      
      <div className="space-y-6">
        {error && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2 text-red-600">
                <AlertTriangle className="h-5 w-5" />
                <span>Error Loading Migration Status</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-red-600">{error}</p>
            </CardContent>
          </Card>
        )}

        {migrationStatus && (
          <>
            {/* Schema Version */}
            {migrationStatus.schema_version && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <Database className="h-5 w-5" />
                    <span>Schema Version</span>
                  </CardTitle>
                  <CardDescription>
                    Current database schema version and status
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-blue-600">
                        {migrationStatus.schema_version.current_batch}
                      </div>
                      <div className="text-sm text-muted-foreground">Current Batch</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-2xl font-bold text-green-600">
                        {migrationStatus.schema_version.total_migrations}
                      </div>
                      <div className="text-sm text-muted-foreground">Total Migrations</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-lg font-bold text-purple-600">
                        {migrationStatus.schema_version.executed_at !== 'Unknown' 
                          ? new Date(migrationStatus.schema_version.executed_at).toLocaleDateString()
                          : 'Unknown'
                        }
                      </div>
                      <div className="text-sm text-muted-foreground">Last Migration</div>
                    </div>
                    <div className="p-4 border rounded-lg text-center">
                      <div className="text-sm font-bold text-gray-600 break-all">
                        {migrationStatus.schema_version.last_migration.length > 20 
                          ? migrationStatus.schema_version.last_migration.substring(0, 20) + '...'
                          : migrationStatus.schema_version.last_migration
                        }
                      </div>
                      <div className="text-sm text-muted-foreground">Latest Migration</div>
                    </div>
                  </div>
                </CardContent>
              </Card>
            )}

            {/* Pending Migrations */}
            {migrationStatus.pending_migrations && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <Clock className="h-5 w-5" />
                    <span>Pending Migrations</span>
                  </CardTitle>
                  <CardDescription>
                    Migrations that are ready to be executed
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  {migrationStatus.pending_migrations.length === 0 ? (
                    <div className="text-center py-8">
                      <CheckCircle className="h-12 w-12 mx-auto text-green-600 mb-4" />
                      <p className="text-green-600 font-medium">All migrations are up to date</p>
                      <p className="text-muted-foreground">No pending migrations found</p>
                    </div>
                  ) : (
                    <div className="space-y-4">
                      {migrationStatus.pending_migrations.map((migration: any, index: number) => (
                        <div key={index} className="p-4 border rounded-lg">
                          <div className="flex justify-between items-center">
                            <code className="text-sm bg-gray-100 px-2 py-1 rounded">
                              {migration.name}
                            </code>
                            <Badge variant="outline" className="text-orange-600">
                              Pending
                            </Badge>
                          </div>
                        </div>
                      ))}
                    </div>
                  )}
                </CardContent>
              </Card>
            )}

            {/* Recent Migrations */}
            {migrationStatus.migration_status && migrationStatus.migration_status.length > 0 && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <Settings className="h-5 w-5" />
                    <span>Recent Migrations</span>
                  </CardTitle>
                  <CardDescription>
                    Recently executed database migrations
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="space-y-4">
                    {migrationStatus.migration_status.map((migration: any, index: number) => (
                      <div key={index} className="p-4 border rounded-lg">
                        <div className="flex justify-between items-start mb-2">
                          <code className="text-sm bg-gray-100 px-2 py-1 rounded flex-1 mr-4">
                            {migration.migration}
                          </code>
                          <Badge variant="outline" className="text-green-600">
                            Batch {migration.batch}
                          </Badge>
                        </div>
                        <div className="text-sm text-muted-foreground">
                          Executed: {migration.executed_at !== 'Unknown' 
                            ? new Date(migration.executed_at).toLocaleString()
                            : 'Unknown'
                          }
                        </div>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            )}

            {/* Migration History */}
            {migrationStatus.migration_history && migrationStatus.migration_history.length > 0 && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center space-x-2">
                    <CheckCircle className="h-5 w-5" />
                    <span>Migration History</span>
                  </CardTitle>
                  <CardDescription>
                    Historical migration batches and execution summary
                  </CardDescription>
                </CardHeader>
                <CardContent>
                  <div className="space-y-4">
                    {migrationStatus.migration_history.map((batch: any, index: number) => (
                      <div key={index} className="p-4 border rounded-lg">
                        <div className="flex justify-between items-center mb-2">
                          <div className="flex items-center space-x-2">
                            <CheckCircle className="h-4 w-4 text-green-600" />
                            <span className="font-medium">Batch {batch.batch}</span>
                          </div>
                          <Badge variant="outline">
                            {batch.migrations_count} migrations
                          </Badge>
                        </div>
                        <div className="text-sm text-muted-foreground">
                          Executed: {batch.executed_at !== 'Unknown' 
                            ? new Date(batch.executed_at).toLocaleString()
                            : 'Unknown'
                          }
                        </div>
                      </div>
                    ))}
                  </div>
                </CardContent>
              </Card>
            )}
          </>
        )}

        {!migrationStatus && !error && (
          <Card>
            <CardHeader>
              <CardTitle className="flex items-center space-x-2">
                <Settings className="h-5 w-5" />
                <span>Migration Status</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div className="text-center py-8">
                <Settings className="h-12 w-12 mx-auto text-muted-foreground mb-4" />
                <p className="text-muted-foreground">Migration status not available</p>
              </div>
            </CardContent>
          </Card>
        )}

        <div className="text-sm text-muted-foreground text-center">
          Last updated: {new Date(lastUpdated).toLocaleString()}
        </div>
      </div>
    </DashboardLayout>
  );
}