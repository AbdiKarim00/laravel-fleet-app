# Service Provider Management System Enhancements - Design Document

## Overview

This design document outlines the technical architecture and implementation approach for enhancing the Service Provider Management System. The enhancements will be built upon the existing Laravel/React/Inertia.js stack while maintaining consistency with the established SAP design system and patterns.

## Architecture

### System Architecture Principles

1. **Modular Design**: Each enhancement module (documents, reporting, audit) will be self-contained
2. **Consistent Patterns**: Follow existing controller, model, and component patterns
3. **Performance First**: Optimize for large datasets and concurrent users
4. **Security by Design**: Implement proper access controls and data validation
5. **Audit Compliance**: Ensure all operations are trackable and auditable

### Technology Stack

- **Backend**: Laravel 12.x with existing authentication and authorization
- **Frontend**: React 18+ with Inertia.js and TypeScript
- **UI Components**: SAP Design System components (existing)
- **File Storage**: Laravel Storage with configurable drivers (local/S3)
- **Database**: PostgreSQL with optimized indexing
- **Notifications**: Laravel Notifications with toast integration
- **Exports**: Laravel Excel for spreadsheet generation
- **PDF Generation**: DomPDF or Puppeteer for report generation

## Components and Interfaces

### 1. Document Management Module

#### Database Schema Extensions

```sql
-- Enhance existing service_provider_documents table
ALTER TABLE service_provider_documents ADD COLUMN IF NOT EXISTS expiry_date DATE;
ALTER TABLE service_provider_documents ADD COLUMN IF NOT EXISTS is_expired BOOLEAN DEFAULT FALSE;
ALTER TABLE service_provider_documents ADD COLUMN IF NOT EXISTS notification_sent BOOLEAN DEFAULT FALSE;

-- Add indexes for performance
CREATE INDEX idx_documents_expiry ON service_provider_documents(expiry_date, is_expired);
CREATE INDEX idx_documents_type ON service_provider_documents(document_type);
```

#### Core Components

**DocumentManager Service**
```php
class DocumentManager
{
    public function upload(UploadedFile $file, array $metadata): ServiceProviderDocument
    public function download(ServiceProviderDocument $document): StreamedResponse
    public function preview(ServiceProviderDocument $document): Response
    public function validateFile(UploadedFile $file): ValidationResult
    public function checkExpiry(): Collection
    public function sendExpiryNotifications(): void
}
```

**Frontend Components**
- `DocumentUploadModal`: Drag-and-drop file upload with progress
- `DocumentViewer`: Preview and download interface
- `DocumentList`: Sortable, filterable document listing
- `ExpiryNotifications`: Alert component for expiring documents

### 2. Work Order Status Management

#### Enhanced Work Order Model

```php
class ServiceProviderWorkOrder extends Model
{
    // Status transition validation
    public function canTransitionTo(string $newStatus): bool
    public function transitionTo(string $newStatus, User $user, array $data = []): void
    
    // Quality rating and completion
    public function complete(User $user, CompletionData $data): void
    public function addCompletionDocument(UploadedFile $file): ServiceProviderDocument
    
    // Notification triggers
    public function notifyStakeholders(string $event): void
    public function checkOverdue(): bool
}
```

#### Status Workflow Engine

```php
class WorkOrderStatusWorkflow
{
    protected array $transitions = [
        'assigned' => ['in_progress', 'cancelled'],
        'in_progress' => ['completed', 'cancelled'],
        'completed' => [], // Terminal state
        'cancelled' => ['assigned'] // Can be reassigned
    ];
    
    public function getAvailableTransitions(string $currentStatus): array
    public function validateTransition(string $from, string $to): bool
}
```

#### Frontend Components
- `StatusUpdateModal`: Status transition with validation
- `CompletionForm`: Quality rating and document upload
- `WorkOrderTimeline`: Visual status history
- `OverdueIndicator`: Alert component for overdue orders

### 3. Advanced Filtering and Search

#### Search Service Architecture

```php
class ServiceProviderSearchService
{
    public function searchProviders(SearchCriteria $criteria): LengthAwarePaginator
    public function searchWorkOrders(SearchCriteria $criteria): LengthAwarePaginator
    public function buildQuery(SearchCriteria $criteria): Builder
    public function applySorting(Builder $query, array $sort): Builder
    public function exportResults(SearchCriteria $criteria, string $format): Response
}
```

#### Search Criteria Object

```php
class SearchCriteria
{
    public ?string $search = null;
    public ?array $dateRange = null;
    public ?array $statuses = null;
    public ?array $providers = null;
    public ?array $performanceRange = null;
    public ?array $spendingRange = null;
    public array $sort = ['created_at' => 'desc'];
    public int $perPage = 15;
}
```

#### Frontend Components
- `AdvancedSearchModal`: Multi-criteria search interface
- `FilterBar`: Quick filter toggles and chips
- `SavedSearches`: Manage and reuse search configurations
- `ExportButton`: Export results in multiple formats

### 4. Reporting and Analytics Module

#### Report Generation Service

```php
class ReportService
{
    public function generateProviderPerformance(ReportCriteria $criteria): Report
    public function generateCostAnalysis(ReportCriteria $criteria): Report
    public function generateMonthlySummary(Carbon $month): Report
    public function scheduleReport(ReportSchedule $schedule): void
    public function exportReport(Report $report, string $format): Response
}
```

#### Analytics Engine

```php
class AnalyticsEngine
{
    public function getProviderMetrics(array $providerIds, Carbon $from, Carbon $to): array
    public function getSpendingTrends(Carbon $from, Carbon $to): array
    public function getPerformanceTrends(Carbon $from, Carbon $to): array
    public function getWorkOrderStatistics(Carbon $from, Carbon $to): array
}
```

#### Frontend Components
- `ReportDashboard`: Main analytics interface with charts
- `ReportBuilder`: Interactive report configuration
- `ChartComponents`: Reusable chart components (Line, Bar, Pie)
- `ScheduledReports`: Manage automated report generation

### 5. Bulk Operations Module

#### Bulk Operation Service

```php
class BulkOperationService
{
    public function bulkUpdateProviders(array $providerIds, array $updates, User $user): BulkResult
    public function bulkAssignWorkOrders(array $workOrderIds, int $providerId, User $user): BulkResult
    public function bulkUploadDocuments(array $files, array $metadata, User $user): BulkResult
    public function validateBulkOperation(string $operation, array $data): ValidationResult
}
```

#### Bulk Result Object

```php
class BulkResult
{
    public int $totalItems;
    public int $successCount;
    public int $failureCount;
    public array $errors;
    public array $successItems;
    public float $processingTime;
}
```

#### Frontend Components
- `BulkActionBar`: Multi-select interface with action buttons
- `BulkProgressModal`: Progress tracking for long operations
- `BulkResultSummary`: Success/failure summary display
- `BulkUploadZone`: Drag-and-drop multiple file upload

### 6. Audit Trail System

#### Audit Service

```php
class AuditService
{
    public function log(string $action, Model $model, User $user, array $changes = []): AuditLog
    public function getEntityHistory(Model $model): Collection
    public function searchLogs(AuditSearchCriteria $criteria): LengthAwarePaginator
    public function exportAuditReport(AuditSearchCriteria $criteria): Response
    public function archiveOldLogs(Carbon $before): int
}
```

#### Audit Log Model

```php
class AuditLog extends Model
{
    protected $fillable = [
        'user_id', 'action', 'auditable_type', 'auditable_id',
        'old_values', 'new_values', 'ip_address', 'user_agent'
    ];
    
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array'
    ];
}
```

#### Frontend Components
- `AuditLogViewer`: Searchable audit log interface
- `EntityHistory`: Timeline view of entity changes
- `AuditReports`: Generate compliance reports
- `ChangeComparison`: Side-by-side change visualization

## Data Models

### Enhanced ServiceProviderDocument Model

```php
class ServiceProviderDocument extends Model
{
    const DOCUMENT_TYPES = [
        'certificate' => 'Business Certificate',
        'insurance' => 'Insurance Policy',
        'tax_compliance' => 'Tax Compliance Certificate',
        'invoice' => 'Invoice',
        'receipt' => 'Receipt',
        'contract' => 'Service Contract',
        'completion_photo' => 'Work Completion Photo',
        'quality_report' => 'Quality Assessment Report'
    ];
    
    const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10MB
    const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
    
    public function isExpired(): bool
    public function isExpiringSoon(int $days = 30): bool
    public function getFileUrl(): string
    public function getPreviewUrl(): ?string
}
```

### Work Order Enhancement

```php
class ServiceProviderWorkOrder extends Model
{
    // Add completion tracking
    protected $fillable = [
        // ... existing fields
        'completion_documents',
        'quality_notes',
        'completion_photos',
        'customer_satisfaction_rating'
    ];
    
    protected $casts = [
        'completion_documents' => 'array',
        'completion_photos' => 'array'
    ];
}
```

## Error Handling

### Comprehensive Error Management

1. **File Upload Errors**
   - File size validation with user-friendly messages
   - File type validation with suggested alternatives
   - Storage failure handling with retry mechanisms

2. **Bulk Operation Errors**
   - Partial failure handling with detailed error reporting
   - Transaction rollback for critical operations
   - Progress tracking with cancellation support

3. **Report Generation Errors**
   - Timeout handling for large datasets
   - Memory optimization for complex reports
   - Fallback mechanisms for failed exports

4. **Search and Filter Errors**
   - Invalid criteria handling with suggestions
   - Performance optimization for complex queries
   - Graceful degradation for slow operations

## Testing Strategy

### Unit Testing
- Model methods and relationships
- Service class functionality
- Validation logic and business rules
- File handling and storage operations

### Integration Testing
- API endpoints with authentication
- Database operations and transactions
- File upload and download workflows
- Report generation and export processes

### Frontend Testing
- Component rendering and interaction
- Form validation and submission
- Modal and dialog functionality
- Responsive design across devices

### Performance Testing
- Large dataset handling
- Concurrent user operations
- File upload performance
- Report generation speed

### Security Testing
- File upload security validation
- Access control verification
- SQL injection prevention
- XSS protection in user inputs

## Performance Considerations

### Database Optimization
- Proper indexing for search operations
- Query optimization for large datasets
- Connection pooling for concurrent users
- Caching strategies for frequently accessed data

### File Storage Optimization
- Efficient file organization and naming
- CDN integration for file delivery
- Image optimization and compression
- Cleanup of orphaned files

### Frontend Performance
- Component lazy loading
- Virtual scrolling for large lists
- Debounced search inputs
- Optimized bundle sizes

### Caching Strategy
- Redis caching for search results
- Browser caching for static assets
- Database query result caching
- API response caching where appropriate