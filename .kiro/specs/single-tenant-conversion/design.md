# Design Document

## Overview

This design outlines the systematic conversion of the Fleet Management System from a multi-tenant architecture to a single-tenant architecture. The conversion will be executed through a series of database migrations, code refactoring, and architectural simplifications that eliminate tenant-based isolation while preserving all existing business functionality and data.

The conversion strategy prioritizes data preservation, minimal downtime, and maintaining system functionality throughout the process. The design follows a phased approach that allows for validation at each step and provides rollback capabilities.

## Architecture

### Current Multi-Tenant Architecture

```mermaid
graph TB
    A[HTTP Request] --> B[TenantMiddleware]
    B --> C[Tenant Resolution]
    C --> D[Domain/Subdomain Parsing]
    D --> E[Tenant Context Injection]
    E --> F[TenantScope Application]
    F --> G[Filtered Database Queries]
    G --> H[Tenant-Specific Branding]
    H --> I[Response with Tenant Context]
```

### Target Single-Tenant Architecture

```mermaid
graph TB
    A[HTTP Request] --> B[Standard Middleware]
    B --> C[Direct Database Access]
    C --> D[Global Branding Application]
    D --> E[Simplified Response]
```

### Migration Strategy

The conversion will follow a **Blue-Green Migration** approach:
1. **Preparation Phase**: Create new simplified structures alongside existing ones
2. **Migration Phase**: Move data from tenant-specific to global structures
3. **Cleanup Phase**: Remove old tenant-specific structures
4. **Validation Phase**: Verify system functionality and performance

## Components and Interfaces

### Database Schema Changes

#### Tables to Remove
- `tenants` - Main tenant configuration table
- `tenant_branding` - Tenant-specific branding configurations
- `tenant_assets` - Tenant-specific file assets
- `tenant_features` - Tenant-specific feature toggles
- `tenant_notification_templates` - Tenant-specific email templates

#### Columns to Remove
- `users.tenant_id` - User-tenant association
- `system_configurations.tenant_id` - Configuration-tenant association
- `exports.tenant_id` - Export-tenant association (if exists)

#### New Global Structures

**system_branding table:**
```sql
CREATE TABLE system_branding (
    id BIGINT PRIMARY KEY,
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
    font_scale DECIMAL(3,2),
    default_theme VARCHAR(20),
    allow_theme_switching BOOLEAN,
    custom_css TEXT,
    custom_js TEXT,
    export_logo_path VARCHAR(500),
    export_watermark_path VARCHAR(500),
    letterhead_config JSON,
    watermark_config JSON,
    export_font_settings JSON,
    metadata JSON,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Model Refactoring

#### Models to Remove
- `App\Models\Tenant`
- `App\Models\TenantBranding`
- `App\Models\TenantAsset`
- `App\Models\TenantFeature`
- `App\Models\TenantNotificationTemplate`

#### Models to Create
- `App\Models\SystemBranding` - Global branding configuration

#### Models to Update
- `App\Models\User` - Remove tenant relationship and scoping
- `App\Models\SystemConfiguration` - Remove tenant scoping
- All models using `TenantScope` - Remove global scope

### Middleware and Service Changes

#### Components to Remove
- `App\Http\Middleware\TenantMiddleware`
- `App\Models\Scopes\TenantScope`
- `App\Services\TenantBrandingService`
- `App\Console\Commands\TestTenantDetection`

#### Components to Update
- HTTP Kernel - Remove TenantMiddleware registration
- Service Providers - Remove tenant-related bindings
- Route definitions - Remove domain-based routing

### Branding System Redesign

#### Current Tenant-Specific Branding Flow
```mermaid
sequenceDiagram
    participant R as Request
    participant TM as TenantMiddleware
    participant T as Tenant
    participant TB as TenantBranding
    participant V as View
    
    R->>TM: HTTP Request
    TM->>T: Resolve Tenant
    T->>TB: Get Branding
    TB->>V: Inject Branding Variables
    V->>R: Branded Response
```

#### New Global Branding Flow
```mermaid
sequenceDiagram
    participant R as Request
    participant M as Middleware
    participant SB as SystemBranding
    participant V as View
    
    R->>M: HTTP Request
    M->>SB: Get Global Branding
    SB->>V: Inject Branding Variables
    V->>R: Branded Response
```

## Data Models

### SystemBranding Model

```php
class SystemBranding extends Model
{
    protected $table = 'system_branding';
    
    protected $fillable = [
        'primary_logo', 'secondary_logo', 'favicon', 'login_background',
        'primary_color', 'secondary_color', 'accent_color', 'success_color',
        'warning_color', 'error_color', 'neutral_color', 'primary_font',
        'heading_font', 'font_scale', 'default_theme', 'allow_theme_switching',
        'custom_css', 'custom_js', 'export_logo_path', 'export_watermark_path',
        'letterhead_config', 'watermark_config', 'export_font_settings', 'metadata'
    ];
    
    protected $casts = [
        'letterhead_config' => 'array',
        'watermark_config' => 'array',
        'export_font_settings' => 'array',
        'metadata' => 'array',
        'font_scale' => 'decimal:2',
        'allow_theme_switching' => 'boolean',
    ];
    
    public static function current(): ?self
    {
        return static::first();
    }
    
    public function getColorSchemeWithDefaults(): array
    {
        return [
            'primary' => $this->primary_color ?? '#0066cc',
            'secondary' => $this->secondary_color ?? '#666666',
            'accent' => $this->accent_color ?? '#0099ff',
            'success' => $this->success_color ?? '#28a745',
            'warning' => $this->warning_color ?? '#ffc107',
            'error' => $this->error_color ?? '#dc3545',
            'neutral' => $this->neutral_color ?? '#6c757d',
        ];
    }
}
```

### Updated User Model

```php
class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;
    
    protected $fillable = [
        'name', 'email', 'password', 'phone', 'department', 'is_active',
        'personal_number', 'role_id', 'permissions', 'last_login_ip',
        'last_login_at', 'dashboard_preferences', 'session_timeout_minutes',
        'login_notifications_enabled', 'remember_token', 'avatar',
        'location', 'bio', 'preferences'
    ];
    
    // Remove tenant relationship
    // Remove tenant scoping
    
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
```

## Error Handling

### Migration Error Handling

1. **Pre-migration Validation**
   - Verify data integrity before starting
   - Check for orphaned records
   - Validate foreign key constraints

2. **Migration Rollback Strategy**
   - Create backup of tenant-specific data
   - Implement reverse migrations for each step
   - Provide data restoration procedures

3. **Error Recovery**
   - Log all migration steps with timestamps
   - Implement checkpoint system for partial rollbacks
   - Provide manual data recovery procedures

### Runtime Error Handling

1. **Missing Branding Configuration**
   - Provide default branding values
   - Create system branding record if missing
   - Graceful degradation for branding features

2. **Legacy Code References**
   - Implement temporary compatibility layer
   - Log deprecated method usage
   - Provide migration guides for custom code

## Testing Strategy

### Unit Testing

1. **Model Tests**
   - Test SystemBranding model functionality
   - Verify User model without tenant relationships
   - Test configuration retrieval without tenant scoping

2. **Service Tests**
   - Test branding service with global configuration
   - Verify export system with global branding
   - Test authentication without tenant context

### Integration Testing

1. **Migration Tests**
   - Test data preservation during migration
   - Verify foreign key constraint updates
   - Test rollback procedures

2. **System Tests**
   - Test complete user workflows without tenant context
   - Verify branding application across all pages
   - Test export functionality with global branding

### Performance Testing

1. **Query Performance**
   - Measure query performance without tenant scoping
   - Compare before/after migration performance
   - Verify removal of tenant-related joins

2. **Memory Usage**
   - Measure memory usage without tenant middleware
   - Verify reduced object instantiation
   - Test application startup time

### Acceptance Testing

1. **User Experience**
   - Verify all existing functionality works
   - Test branding customization features
   - Validate export document formatting

2. **Administrative Functions**
   - Test user management without tenant context
   - Verify system configuration management
   - Test backup and restore procedures

## Implementation Phases

### Phase 1: Preparation (Non-Breaking Changes)
- Create SystemBranding model and migration
- Create data migration scripts
- Add compatibility layers for existing code

### Phase 2: Data Migration
- Migrate tenant branding to system branding
- Convert tenant-specific configurations to global
- Preserve all business data

### Phase 3: Code Refactoring
- Remove tenant-related models and services
- Update User model and remove tenant scoping
- Remove TenantMiddleware and update HTTP kernel

### Phase 4: Cleanup and Optimization
- Remove tenant-related database tables
- Clean up unused imports and references
- Optimize queries without tenant filtering

### Phase 5: Validation and Testing
- Run comprehensive test suite
- Perform performance benchmarking
- Validate all user workflows