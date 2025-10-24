# Design Document

## Overview

The Enterprise Export System is designed as a modular, scalable, and robust solution that replaces the existing export functionality with production-grade capabilities. The system follows enterprise patterns including queue-based processing, event-driven architecture, comprehensive error handling, and real-time progress tracking.

The architecture emphasizes separation of concerns, with distinct layers for API handling, business logic, data processing, format generation, and delivery. The system is designed to handle high-volume exports, provide excellent user experience, and maintain data security and integrity.

## Architecture

### High-Level Architecture

```mermaid
graph TB
    UI[Export UI Components] --> API[Export API Layer]
    API --> Validation[Request Validation]
    Validation --> Queue[Export Queue System]
    Queue --> Processor[Export Processor]
    Processor --> Engine[Export Engine]
    Engine --> Formatters[Format Generators]
    Formatters --> Storage[File Storage]
    Storage --> Delivery[Delivery System]
    
    Processor --> Progress[Progress Tracker]
    Progress --> Notifications[Real-time Notifications]
    
    Engine --> Cache[Export Cache]
    Engine --> Security[Security Layer]
    
    Monitoring[Monitoring & Analytics] --> API
    Monitoring --> Queue
    Monitoring --> Processor
    
    Templates[Template Engine] --> Engine
    Scheduler[Export Scheduler] --> Queue
```

### System Components

#### 1. Export API Layer
- **ExportController**: Handles HTTP requests and responses
- **ExportRequestValidator**: Validates export parameters and user permissions
- **ExportResponseFormatter**: Formats API responses consistently
- **RateLimitMiddleware**: Prevents abuse and manages system load

#### 2. Queue System
- **ExportJobDispatcher**: Dispatches export jobs to appropriate queues
- **PriorityQueueManager**: Manages job priorities and resource allocation
- **JobRetryHandler**: Handles failed job retries with exponential backoff
- **QueueMonitor**: Monitors queue health and performance

#### 3. Export Processing Engine
- **ExportOrchestrator**: Coordinates the entire export process
- **DataExtractor**: Extracts data from various sources with optimization
- **ChunkProcessor**: Processes large datasets in manageable chunks
- **MemoryManager**: Monitors and manages memory usage during processing

#### 4. Format Generation System
- **FormatFactory**: Creates appropriate format generators
- **ExcelGenerator**: Advanced Excel export with styling and formulas using system branding
- **PDFGenerator**: Professional PDF reports with system letterhead, watermarks, charts, and branding
- **CSVGenerator**: Optimized CSV export with proper encoding
- **JSONGenerator**: Structured JSON export with schema validation
- **SystemBrandingService**: Manages system letterheads, logos, and watermark application

#### 5. Progress Tracking System
- **ProgressTracker**: Tracks and broadcasts export progress
- **WebSocketManager**: Manages real-time connections
- **ProgressCalculator**: Calculates completion percentages and time estimates
- **NotificationDispatcher**: Sends progress updates to users

#### 6. Template System
- **TemplateManager**: Manages export templates and configurations
- **TemplateValidator**: Validates template configurations
- **TemplateVersionControl**: Handles template versioning and history
- **TemplateRenderer**: Applies templates to export data

#### 7. Security and Access Control
- **PermissionValidator**: Validates user access to data
- **DataMasker**: Applies data masking rules for sensitive information
- **EncryptionService**: Handles file encryption and secure URLs
- **AuditLogger**: Logs all export activities for compliance

#### 8. Caching and Optimization
- **ExportCache**: Caches frequently requested exports
- **QueryOptimizer**: Optimizes database queries for large datasets
- **ResourceManager**: Manages system resources and prevents overload
- **CacheInvalidator**: Handles intelligent cache invalidation

## Components and Interfaces

### Core Interfaces

```php
interface ExportEngineInterface
{
    public function export(ExportRequest $request): ExportResult;
    public function getProgress(string $exportId): ProgressStatus;
    public function cancel(string $exportId): bool;
}

interface FormatGeneratorInterface
{
    public function generate(array $data, ExportOptions $options): string;
    public function supports(string $format): bool;
    public function getMetadata(): array;
    public function applyBranding(BrandingOptions $branding): void;
}

interface BrandingServiceInterface
{
    public function getLetterhead(): LetterheadConfig;
    public function getWatermark(): WatermarkConfig;
    public function applyToDocument(string $filePath, BrandingOptions $options): void;
    public function getBrandingOptions(): BrandingOptions;
}

interface ProgressTrackerInterface
{
    public function start(string $exportId, array $metadata): void;
    public function update(string $exportId, int $percentage, string $message): void;
    public function complete(string $exportId, ExportResult $result): void;
    public function fail(string $exportId, string $error): void;
}

interface TemplateInterface
{
    public function apply(array $data, array $options): array;
    public function validate(): ValidationResult;
    public function getConfiguration(): array;
}
```

### Data Models

```php
class ExportRequest
{
    public string $id;
    public string $userId;
    public string $reportType;
    public string $format;
    public array $sections;
    public array $filters;
    public array $options;
    public ?string $templateId;
    public Carbon $requestedAt;
    public int $priority;
}

class ExportResult
{
    public string $id;
    public bool $success;
    public string $filePath;
    public string $downloadUrl;
    public int $fileSize;
    public int $recordCount;
    public Carbon $completedAt;
    public ?string $error;
    public array $metadata;
}

class ProgressStatus
{
    public string $exportId;
    public string $stage;
    public int $percentage;
    public string $message;
    public ?string $estimatedCompletion;
    public array $statistics;
}

class ExportTemplate
{
    public string $id;
    public string $name;
    public string $description;
    public array $configuration;
    public string $version;
    public Carbon $createdAt;
    public Carbon $updatedAt;
}

class BrandingOptions
{
    public bool $includeLetterhead;
    public bool $includeWatermark;
    public string $logoPosition;
    public float $watermarkOpacity;
    public string $headerText;
    public string $footerText;
    public array $colors;
    public array $fonts;
    public array $customStyling;
}

class LetterheadConfig
{
    public string $logoPath;
    public string $companyName;
    public string $address;
    public string $phone;
    public string $email;
    public string $website;
    public array $styling;
}

class WatermarkConfig
{
    public string $text;
    public string $logoPath;
    public float $opacity;
    public string $position;
    public int $rotation;
    public array $styling;
}
```

### Service Layer Architecture

#### ExportService (Main Orchestrator)
```php
class ExportService
{
    public function __construct(
        private ExportEngineInterface $engine,
        private TemplateManager $templateManager,
        private SecurityValidator $security,
        private AuditLogger $auditLogger
    ) {}

    public function requestExport(ExportRequest $request): string
    {
        // Validate permissions and request
        // Apply template if specified
        // Queue export job
        // Return export ID
    }

    public function getExportStatus(string $exportId): ExportStatus
    {
        // Return current status and progress
    }
}
```

#### ExportEngine (Core Processing)
```php
class ExportEngine implements ExportEngineInterface
{
    public function __construct(
        private DataExtractor $dataExtractor,
        private FormatFactory $formatFactory,
        private ProgressTracker $progressTracker,
        private CacheManager $cache,
        private SystemBrandingService $brandingService
    ) {}

    public function export(ExportRequest $request): ExportResult
    {
        // Check cache first
        // Extract and process data
        // Apply system branding (letterhead, watermarks)
        // Generate format with professional styling
        // Store and create download URL
        // Update progress throughout
    }
}
```

#### PDFGenerator (Enhanced for Professional Documents)
```php
class PDFGenerator implements FormatGeneratorInterface
{
    public function __construct(
        private SystemBrandingService $brandingService,
        private TemplateRenderer $templateRenderer
    ) {}

    public function generate(array $data, ExportOptions $options): string
    {
        // Apply system letterhead with logo and information
        // Add system watermark in background
        // Generate professional headers and footers
        // Apply system color scheme and fonts
        // Include charts and formatted tables
        // Add page numbering and document metadata
    }

    public function applyBranding(BrandingOptions $branding): void
    {
        // Configure system letterhead placement and styling
        // Set watermark opacity from system configuration
        // Apply system fonts and colors
        // Position logo and company information from system branding
    }
}
```

## Data Models

### Database Schema

#### exports table
```sql
CREATE TABLE exports (
    id VARCHAR(36) PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    report_type VARCHAR(100) NOT NULL,
    format VARCHAR(20) NOT NULL,
    status ENUM('pending', 'processing', 'completed', 'failed', 'cancelled') NOT NULL,
    progress_percentage TINYINT UNSIGNED DEFAULT 0,
    progress_message TEXT,
    file_path VARCHAR(500),
    download_url VARCHAR(500),
    file_size BIGINT UNSIGNED,
    record_count INT UNSIGNED,
    options JSON,
    template_id VARCHAR(36),
    error_message TEXT,
    retry_count TINYINT UNSIGNED DEFAULT 0,
    priority TINYINT UNSIGNED DEFAULT 5,
    requested_at TIMESTAMP NOT NULL,
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_user_status (user_id, status),
    INDEX idx_status_priority (status, priority),
    INDEX idx_expires_at (expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### export_templates table
```sql
CREATE TABLE export_templates (
    id VARCHAR(36) PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    report_type VARCHAR(100) NOT NULL,
    configuration JSON NOT NULL,
    branding_options JSON,
    version VARCHAR(20) NOT NULL DEFAULT '1.0',
    is_public BOOLEAN DEFAULT FALSE,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_report_type (report_type),
    INDEX idx_created_by (created_by),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);
```

#### system_branding table
```sql
CREATE TABLE system_branding (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    primary_logo VARCHAR(500),
    secondary_logo VARCHAR(500),
    favicon VARCHAR(500),
    login_background VARCHAR(500),
    primary_color VARCHAR(7),
    secondary_color VARCHAR(7),
    accent_color VARCHAR(7),
    success_color VARCHAR(7),
    warning_color VARCHAR(7),
    error_color VARCHAR(7),
    neutral_color VARCHAR(7),
    primary_font VARCHAR(100),
    heading_font VARCHAR(100),
    font_scale DECIMAL(3,2) DEFAULT 1.00,
    default_theme ENUM('light', 'dark', 'auto') DEFAULT 'light',
    allow_theme_switching BOOLEAN DEFAULT TRUE,
    custom_css TEXT,
    custom_js TEXT,
    export_logo_path VARCHAR(500),
    export_watermark_path VARCHAR(500),
    letterhead_config JSON,
    watermark_config JSON,
    export_font_settings JSON,
    metadata JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

#### export_schedules table
```sql
CREATE TABLE export_schedules (
    id VARCHAR(36) PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    template_id VARCHAR(36) NOT NULL,
    cron_expression VARCHAR(100) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    delivery_method ENUM('download', 'email', 'ftp', 's3') NOT NULL,
    delivery_config JSON,
    last_run_at TIMESTAMP NULL,
    next_run_at TIMESTAMP NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_next_run (next_run_at, is_active),
    FOREIGN KEY (template_id) REFERENCES export_templates(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);
```

#### export_audit_logs table
```sql
CREATE TABLE export_audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    export_id VARCHAR(36) NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(50) NOT NULL,
    details JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_export_id (export_id),
    INDEX idx_user_action (user_id, action),
    INDEX idx_created_at (created_at)
);
```

## Error Handling

### Error Classification System

#### Error Types
1. **ValidationError**: Invalid request parameters or permissions
2. **DataExtractionError**: Issues retrieving data from sources
3. **ProcessingError**: Errors during data processing or transformation
4. **FormatGenerationError**: Issues creating the output format
5. **StorageError**: File system or storage-related errors
6. **DeliveryError**: Issues with file delivery or download URL generation
7. **SystemError**: Infrastructure or resource-related errors

#### Error Handling Strategy

```php
class ExportErrorHandler
{
    public function handle(Exception $exception, ExportRequest $request): ErrorResponse
    {
        $errorType = $this->classifyError($exception);
        $isRetryable = $this->isRetryable($errorType, $exception);
        
        // Log error with context
        $this->logError($exception, $request, $errorType);
        
        // Determine retry strategy
        if ($isRetryable && $request->retryCount < 3) {
            return $this->scheduleRetry($request, $exception);
        }
        
        // Send user notification
        $this->notifyUser($request, $exception, $errorType);
        
        // Alert administrators if critical
        if ($this->isCritical($errorType)) {
            $this->alertAdministrators($exception, $request);
        }
        
        return new ErrorResponse($errorType, $exception->getMessage());
    }
}
```

### Recovery Mechanisms

1. **Automatic Retry**: Exponential backoff for transient errors
2. **Graceful Degradation**: Fallback to simpler formats when advanced features fail
3. **Partial Recovery**: Save progress and resume from last successful point
4. **Resource Management**: Clean up resources and retry with different allocation
5. **Alternative Processing**: Switch to streaming mode for memory issues

## Testing Strategy

### Unit Testing
- **Service Layer**: Test all business logic with mocked dependencies
- **Format Generators**: Test each format generator with various data scenarios
- **Error Handlers**: Test error classification and recovery mechanisms
- **Template System**: Test template application and validation

### Integration Testing
- **Queue Processing**: Test job dispatch and processing workflows
- **Database Operations**: Test data extraction and storage operations
- **File Generation**: Test complete export workflows for each format
- **Progress Tracking**: Test real-time progress updates

### Performance Testing
- **Load Testing**: Test system behavior under high export volume
- **Memory Testing**: Test large dataset processing without memory leaks
- **Concurrency Testing**: Test multiple simultaneous exports
- **Stress Testing**: Test system limits and graceful degradation

### Security Testing
- **Permission Testing**: Verify access controls work correctly
- **Data Masking**: Test sensitive data protection
- **URL Security**: Test download URL security and expiration
- **Audit Trail**: Verify all activities are properly logged

### End-to-End Testing
- **User Workflows**: Test complete user export journeys
- **Template Usage**: Test template creation and application
- **Scheduled Exports**: Test automated export scheduling
- **Error Scenarios**: Test user experience during various error conditions

## Performance Considerations

### Optimization Strategies

1. **Database Optimization**
   - Query optimization with proper indexing
   - Connection pooling and query caching
   - Read replicas for data extraction
   - Chunked data processing for large datasets

2. **Memory Management**
   - Streaming data processing for large exports
   - Memory usage monitoring and limits
   - Garbage collection optimization
   - Resource cleanup after processing

3. **Caching Strategy**
   - Redis-based export result caching
   - Query result caching for repeated data requests
   - Template configuration caching
   - Intelligent cache invalidation

4. **Asynchronous Processing**
   - Queue-based job processing
   - Background job workers with auto-scaling
   - Priority-based job scheduling
   - Resource-aware job distribution

5. **File Storage Optimization**
   - Cloud storage integration (S3, Azure Blob)
   - CDN integration for download acceleration
   - Automatic file cleanup and archiving
   - Compression for large files

### Scalability Design

1. **Horizontal Scaling**
   - Stateless service design
   - Load balancer compatibility
   - Database sharding support
   - Distributed caching

2. **Resource Management**
   - Dynamic worker scaling based on queue size
   - Resource allocation per export type
   - Circuit breaker pattern for external dependencies
   - Rate limiting and throttling

3. **Monitoring and Alerting**
   - Real-time performance metrics
   - Resource usage monitoring
   - Error rate tracking
   - Capacity planning alerts
###
 PDF Branding and Professional Document Features

#### Letterhead Implementation
- **Header Section**: Company logo, name, address, and contact information
- **Professional Layout**: Consistent margins, typography, and spacing
- **Corporate Colors**: Brand-compliant color scheme throughout the document
- **Dynamic Content**: Tenant-specific branding loaded from database configuration

#### Watermark System
- **Background Watermark**: Deeply faded logo or text (10-15% opacity) positioned behind content
- **Subtle Integration**: Watermark visible but doesn't interfere with document readability
- **Flexible Positioning**: Center, diagonal, or corner placement options
- **Multi-layer Support**: Combine text and image watermarks

#### Document Styling
- **Professional Headers/Footers**: Page numbers, generation date, document title
- **Corporate Fonts**: Brand-compliant typography with fallback fonts
- **Consistent Formatting**: Standardized table styles, chart colors, and spacing
- **Quality Assurance**: High-resolution logos and crisp text rendering

#### System Branding Configuration
```php
class SystemBrandingConfig
{
    public string $logoPath;
    public string $watermarkPath;
    public float $watermarkOpacity;
    public string $watermarkPosition;
    public array $headerConfig;
    public array $colorScheme;
    public array $fonts;
    
    public static function fromSystemBranding(SystemBranding $branding): self
    {
        return new self(
            logoPath: $branding->export_logo_path,
            watermarkPath: $branding->export_watermark_path,
            watermarkOpacity: $branding->watermark_config['opacity'] ?? 0.12,
            watermarkPosition: $branding->watermark_config['position'] ?? 'center',
            headerConfig: $branding->letterhead_config ?? [],
            colorScheme: $branding->getColorSchemeWithDefaults(),
            fonts: $branding->getFontSettingsWithDefaults()
        );
    }
}
```

This ensures all PDF exports have a professional, official document appearance with consistent system branding integration.