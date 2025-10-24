# Implementation Plan

- [x] 1. Create SystemBranding model and migration infrastructure
  - Create SystemBranding model with global branding capabilities using inheritance from base BrandingModel
  - Write migration to create system_branding table with proper constraints and validation
  - Implement default branding configuration seeder with error handling
  - Create comprehensive unit tests for SystemBranding model functionality
  - Implement proactive validation for branding configuration integrity
  - _Requirements: 3.1, 3.2_

- [x] 2. Implement data preservation and migration scripts with comprehensive error handling
  - [x] 2.1 Create tenant data backup migration with validation
    - Write migration to backup existing tenant and tenant_branding data with integrity checks
    - Create reusable DataBackupService class following SRP principle
    - Implement comprehensive data validation checks before migration with detailed error reporting
    - Create automated rollback procedures with transaction safety
    - Write integration tests to verify backup data integrity and rollback functionality
    - _Requirements: 7.1, 7.2, 7.3_

  - [x] 2.2 Create branding data migration with conflict resolution
    - Write migration to copy tenant_branding data to system_branding using Strategy pattern for conflict resolution
    - Implement BrandingMigrationService class with error handling and logging
    - Handle multiple tenant branding configurations with configurable selection strategy
    - Preserve all branding settings including export configurations with validation
    - Create comprehensive tests for branding data migration and edge cases
    - _Requirements: 3.3, 6.1_

  - [x] 2.3 Create configuration data migration with validation
    - Write migration to convert tenant-specific system_configurations to global using Repository pattern
    - Implement ConfigurationMigrationService with duplicate detection and resolution
    - Remove tenant_id from system_configurations table with foreign key constraint handling
    - Preserve all existing configuration values with type validation and sanitization
    - Create unit and integration tests for configuration migration scenarios
    - _Requirements: 5.2, 5.3_

- [x] 3. Update User model and remove tenant relationships
  - [x] 3.1 Remove tenant_id from users table
    - Write migration to drop tenant_id foreign key and column from users table
    - Update User model to remove tenant relationship methods
    - Remove tenant-related fillable fields and casts
    - _Requirements: 1.2, 2.5, 4.4_

  - [x] 3.2 Remove TenantScope from User model
    - Remove TenantScope global scope from User model
    - Update User model queries to not filter by tenant
    - Test User model functionality without tenant scoping
    - _Requirements: 2.2, 8.1_

- [x] 4. Remove tenant-related models and services with dependency analysis
  - [x] 4.1 Remove Tenant model and related models with impact analysis
    - Create ModelDependencyAnalyzer service to identify all tenant model dependencies
    - Delete Tenant, TenantBranding, TenantAsset, TenantFeature, TenantNotificationTemplate models safely
    - Remove corresponding factory classes and update factory dependencies
    - Update any imports or references using automated code analysis tools
    - Create comprehensive tests to verify no broken references remain
    - _Requirements: 2.1, 2.6_

  - [x] 4.2 Remove TenantScope global scope with query validation
    - Create ScopeRemovalService to safely remove TenantScope from all models
    - Delete TenantScope class after verifying no active usage
    - Remove TenantScope from any models that use it with automated verification
    - Update database queries to not include tenant filtering with performance testing
    - Create query performance tests to validate removal of tenant filtering overhead
    - _Requirements: 2.2, 8.1_

  - [x] 4.3 Remove tenant-related services with service registry cleanup
    - Create ServiceCleanupManager to handle service removal systematically
    - Delete TenantBrandingService and other tenant-related services with dependency injection cleanup
    - Remove tenant-related command classes and update console kernel
    - Update service provider bindings using DI container analysis
    - Create integration tests to verify service container integrity after cleanup
    - _Requirements: 2.4_

- [x] 5. Remove TenantMiddleware and update HTTP kernel
  - Remove TenantMiddleware from HTTP kernel middleware stack
  - Delete TenantMiddleware class file
  - Remove domain-based and subdomain-based routing logic
  - Update authentication routes to not require tenant context
  - _Requirements: 2.3, 4.1, 4.2, 4.3_

- [x] 6. Update branding system to use global configuration with interface consistency
  - [x] 6.1 Create SystemBrandingService implementing BrandingServiceInterface
    - Implement SystemBrandingService class extending AbstractBrandingService for code reuse
    - Create methods to retrieve and update system branding with caching and validation
    - Implement branding CSS generation using Template Method pattern
    - Create comprehensive unit tests for all branding service methods
    - Implement error handling for missing or invalid branding configurations
    - _Requirements: 3.1, 3.4_

  - [x] 6.2 Update views and components for global branding with consistency checks
    - Create BrandingViewComposer to centralize branding variable injection
    - Update all Blade templates to use global branding variables with fallback defaults
    - Remove tenant-specific branding injection from middleware with cleanup verification
    - Update frontend components to use global branding API with error boundaries
    - Create automated tests to verify branding consistency across all views
    - _Requirements: 3.4, 3.5_

  - [x] 6.3 Update export system branding integration with interface compliance
    - Update export services to use SystemBranding instead of TenantBranding through adapter pattern
    - Modify branding service interfaces to work with global branding maintaining backward compatibility
    - Test export document generation with global branding configuration including edge cases
    - Create integration tests for export system with various branding configurations
    - Implement fallback mechanisms for missing branding assets
    - _Requirements: 6.1, 6.4, 6.5_

- [x] 7. Remove tenant-related database tables and constraints
  - [x] 7.1 Drop tenant-related tables
    - Write migration to drop tenants, tenant_branding, tenant_assets, tenant_features, tenant_notification_templates tables
    - Remove any remaining foreign key constraints to tenant tables
    - Clean up database indexes related to tenant filtering
    - _Requirements: 1.1, 1.4, 1.5_

  - [x] 7.2 Update remaining table constraints
    - Remove tenant_id foreign keys from any remaining tables
    - Update database indexes to remove tenant-related filtering
    - Verify data integrity after constraint removal
    - _Requirements: 1.2, 1.4_

- [x] 8. Update seeders and remove tenant dependencies
  - [x] 8.1 Update SystemAdminSeeder
    - Remove tenant_id assignment from system admin user creation
    - Update seeder to work without tenant context
    - Test admin user creation and authentication
    - _Requirements: 4.4, 7.4_

  - [x] 8.2 Create SystemBrandingSeeder
    - Create seeder for default system branding configuration
    - Include default colors, fonts, and export settings
    - Test branding application with seeded configuration
    - _Requirements: 3.2, 5.4_

  - [x] 8.3 Update other seeders to remove tenant references
    - Remove tenant_id assignments from all existing seeders
    - Update test data seeders to work without tenant context
    - Verify all seeders run successfully without tenant dependencies
    - _Requirements: 5.4, 7.4_

- [x] 9. Update configuration management system
  - Remove tenant filtering from SystemConfiguration model
  - Update configuration retrieval methods to work globally
  - Test system configuration management without tenant scoping
  - Update configuration caching to work without tenant context
  - _Requirements: 5.1, 5.3, 5.4, 5.5_

- [ ] 10. Clean up imports and references
  - [x] 10.1 Remove unused imports and references
    - Search and remove all imports of deleted tenant-related classes
    - Clean up any remaining references to tenant methods or properties
    - Update documentation and comments that reference tenant functionality
    - _Requirements: 2.1, 2.4_

  - [x] 10.2 Update route definitions
    - Remove domain-based routing configurations
    - Simplify route definitions to not include tenant parameters
    - Update route model binding to not include tenant context
    - _Requirements: 4.2, 4.3_

- [x] 11. Implement comprehensive testing with proactive error detection
  - [x] 11.1 Create migration tests with automated validation
    - Write comprehensive tests to verify data preservation during migration with checksums
    - Test rollback procedures for each migration step with automated verification
    - Verify foreign key constraint updates work correctly with constraint validation
    - Create TestDataValidator service to ensure data integrity throughout migration
    - Implement automated smoke tests to run after each migration step
    - _Requirements: 7.1, 7.2, 7.3, 7.5_

  - [x] 11.2 Create system functionality tests with edge case coverage
    - Test user authentication without tenant context including error scenarios
    - Verify branding system works with global configuration including missing assets
    - Test export functionality with global branding including malformed configurations
    - Test all major user workflows without tenant dependencies with error injection
    - Create SystemHealthChecker service to validate system state after conversion
    - _Requirements: 4.4, 6.3, 8.2, 8.3, 8.4_

  - [x] 11.3 Create performance validation tests with benchmarking
    - Measure query performance without tenant scoping using automated benchmarks
    - Verify removal of tenant-related database joins with query analysis
    - Test application startup time without tenant middleware with multiple iterations
    - Benchmark memory usage improvements with profiling tools
    - Create PerformanceMonitor service to track improvements and detect regressions
    - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5_

- [x] 12. Final validation and cleanup with comprehensive verification
  - Create ConversionValidator service to run complete system validation
  - Run complete test suite with automated reporting and failure analysis
  - Perform final cleanup using CodeAnalyzer service to detect remaining tenant references
  - Update application documentation to reflect single-tenant architecture with architectural diagrams
  - Verify system performance improvements using automated benchmarking suite
  - Create post-conversion monitoring dashboard to track system health
  - Implement rollback procedures documentation and emergency recovery plans
  - _Requirements: 8.1, 8.2, 8.3, 8.4, 8.5_