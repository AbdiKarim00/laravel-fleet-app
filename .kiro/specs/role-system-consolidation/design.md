# Design Document - Role System Consolidation

## Overview

This design document outlines the technical approach for consolidating the conflicting role systems into a single, relationship-based architecture. The solution prioritizes data integrity, security, and maintainability while ensuring zero-downtime migration.

## Architecture

### Target Architecture

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│     Users       │    │     Roles       │    │   Permissions   │
├─────────────────┤    ├─────────────────┤    ├─────────────────┤
│ id              │    │ id              │    │ id              │
│ name            │    │ name            │    │ name            │
│ email           │    │ display_name    │    │ description     │
│ role_id (FK)    │◄──►│ description     │    │ guard_name      │
│ [role REMOVED]  │    │ permissions[]   │    └─────────────────┘
│ ...             │    │ created_at      │              ▲
└─────────────────┘    │ updated_at      │              │
                       └─────────────────┘              │
                                ▲                       │
                                │                       │
                                └───────────────────────┘
                           Role-Permission Relationship
```

### Data Flow Architecture

```
Authentication Request
        │
        ▼
┌─────────────────┐
│ User Login      │
└─────────────────┘
        │
        ▼
┌─────────────────┐    ┌─────────────────┐
│ Load User with  │───►│ Role Validation │
│ Role Relation   │    │ & Permissions   │
└─────────────────┘    └─────────────────┘
        │                       │
        ▼                       ▼
┌─────────────────┐    ┌─────────────────┐
│ Dashboard       │    │ Authorization   │
│ Redirection     │    │ Middleware      │
└─────────────────┘    └─────────────────┘
```

## Components and Interfaces

### 1. Migration System

#### RoleDataMigrationService
```php
class RoleDataMigrationService
{
    public function migrateStringRolesToRelationships(): MigrationResult
    public function validateRoleConsistency(): ValidationReport
    public function createRoleBackup(): BackupResult
    public function resolveRoleConflicts(array $conflicts): ResolutionResult
}
```

#### Migration Classes
- `MigrateStringRolesToRelationships` - Primary data migration
- `RemoveLegacyRoleColumn` - Schema cleanup
- `AddRoleValidationConstraints` - Data integrity enforcement

### 2. User Model Refactoring

#### Updated User Model
```php
class User extends Authenticatable
{
    // REMOVED: Legacy role constants and string field
    // REMOVED: public const ROLE_* constants
    // REMOVED: 'role' from fillable array
    
    // UPDATED: Relationship-only role checking
    public function hasRole(string $roleName): bool
    {
        return $this->role && $this->role->name === $roleName;
    }
    
    // NEW: Efficient role checking with caching
    public function hasAnyRole(array $roleNames): bool
    public function getRoleName(): ?string
    public function getRoleDisplayName(): ?string
}
```

### 3. Service Layer Updates

#### UserService Refactoring
```php
class UserService
{
    public function createUser(array $data): User
    {
        // Use role_id instead of role string
        if (isset($data['role_name'])) {
            $role = Role::where('name', $data['role_name'])->first();
            $data['role_id'] = $role?->id ?? $this->getDefaultRoleId();
            unset($data['role_name']);
        }
    }
    
    public function updateUserRole(User $user, string $roleName): bool
    public function getUsersByRole(string $roleName): Collection
}
```

#### DashboardService Simplification
```php
class DashboardService
{
    private function getUserRoleName(User $user): string
    {
        // Single source of truth - relationship only
        return $user->role?->name ?? 'employee';
    }
}
```

### 4. Authentication & Authorization

#### Middleware Updates
```php
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = Auth::user();
        
        // Load role relationship if not loaded
        if (!$user->relationLoaded('role')) {
            $user->load('role');
        }
        
        if (!$user->hasAnyRole($roles)) {
            abort(403, 'Unauthorized access.');
        }
        
        return $next($request);
    }
}
```

#### Policy Standardization
```php
abstract class BasePolicy
{
    protected function hasRole(User $user, string $roleName): bool
    {
        return $user->role && $user->role->name === $roleName;
    }
    
    protected function hasAnyRole(User $user, array $roleNames): bool
    {
        return $user->role && in_array($user->role->name, $roleNames);
    }
}
```

### 5. Frontend Integration

#### Inertia Middleware Update
```php
class HandleInertiaRequests extends Middleware
{
    public function share(Request $request): array
    {
        $user = $request->user();
        
        if ($user && !$user->relationLoaded('role')) {
            $user->load('role');
        }
        
        return [
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->name,
                    'role_display_name' => $user->role?->display_name,
                    'permissions' => $user->role?->permissions ?? [],
                ] : null,
            ],
        ];
    }
}
```

## Data Models

### Role Model Enhancement
```php
class Role extends Model
{
    protected $fillable = [
        'name',
        'display_name', 
        'description',
        'permissions'
    ];
    
    protected $casts = [
        'permissions' => 'array',
    ];
    
    // Relationships
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
    
    // Helper methods
    public function hasPermission(string $permission): bool
    public function grantPermission(string $permission): void
    public function revokePermission(string $permission): void
}
```

### Migration Data Mapping
```php
const ROLE_MAPPING = [
    'system_admin' => [
        'name' => 'system_admin',
        'display_name' => 'System Administrator',
        'permissions' => ['*']
    ],
    'transport_officer' => [
        'name' => 'transport_officer', 
        'display_name' => 'Transport Officer',
        'permissions' => ['vehicles.*', 'drivers.*', 'reports.view']
    ],
    'operational_admin' => [
        'name' => 'operational_admin',
        'display_name' => 'Operational Administrator', 
        'permissions' => ['operations.*', 'reports.view']
    ],
    'driver' => [
        'name' => 'driver',
        'display_name' => 'Driver',
        'permissions' => ['profile.edit', 'assignments.view']
    ],
    'employee' => [
        'name' => 'employee',
        'display_name' => 'Employee',
        'permissions' => ['profile.edit', 'requests.create']
    ]
];
```

## Error Handling

### Migration Error Recovery
```php
class RoleMigrationException extends Exception
{
    public function __construct(
        string $message,
        public readonly array $conflictData = [],
        public readonly ?string $recoveryAction = null
    ) {
        parent::__construct($message);
    }
}

class MigrationRecoveryService
{
    public function handleConflict(User $user, array $conflictData): ResolutionResult
    public function createRecoveryPlan(array $failures): RecoveryPlan
    public function executeRollback(): RollbackResult
}
```

### Validation and Integrity Checks
```php
class RoleIntegrityValidator
{
    public function validateUserRoleConsistency(): ValidationReport
    public function checkOrphanedRoleReferences(): array
    public function verifyPermissionIntegrity(): bool
    public function generateIntegrityReport(): IntegrityReport
}
```

## Testing Strategy

### Unit Tests
- User model role methods
- Role model functionality  
- Service layer role operations
- Policy authorization logic

### Integration Tests
- Authentication flow with roles
- Dashboard redirection logic
- Middleware role checking
- API role-based responses

### Migration Tests
- Data migration accuracy
- Conflict resolution
- Rollback functionality
- Performance under load

### End-to-End Tests
- Complete user journey by role
- Cross-browser role functionality
- Mobile role-based features
- API integration with roles

## Performance Considerations

### Database Optimization
```sql
-- Optimized indexes for role queries
CREATE INDEX idx_users_role_id ON users(role_id);
CREATE INDEX idx_users_role_active ON users(role_id, is_active);
CREATE INDEX idx_roles_name ON roles(name);

-- Composite indexes for common queries
CREATE INDEX idx_users_role_department ON users(role_id, department);
```

### Caching Strategy
```php
class RoleCacheService
{
    public function cacheUserRole(User $user): void
    {
        Cache::put("user_role_{$user->id}", $user->role, 3600);
    }
    
    public function getCachedUserRole(int $userId): ?Role
    {
        return Cache::get("user_role_{$userId}");
    }
    
    public function invalidateUserRoleCache(int $userId): void
    {
        Cache::forget("user_role_{$userId}");
    }
}
```

### Query Optimization
```php
// Eager loading for role-heavy operations
$users = User::with('role')->get();

// Efficient role-based queries
$transportOfficers = User::whereHas('role', function ($query) {
    $query->where('name', 'transport_officer');
})->get();
```

## Security Measures

### Role Assignment Validation
```php
class RoleSecurityService
{
    public function validateRoleAssignment(User $assigner, User $target, Role $role): bool
    {
        // Prevent privilege escalation
        if ($role->name === 'system_admin' && !$assigner->hasRole('system_admin')) {
            return false;
        }
        
        // Additional security checks
        return $this->checkRoleAssignmentPermissions($assigner, $target, $role);
    }
}
```

### Audit Trail Enhancement
```php
class RoleAuditService
{
    public function logRoleChange(User $user, ?Role $oldRole, Role $newRole, User $changedBy): void
    {
        AuditLog::create([
            'user_id' => $changedBy->id,
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'event' => 'role_changed',
            'old_values' => ['role' => $oldRole?->name],
            'new_values' => ['role' => $newRole->name],
            'metadata' => [
                'changed_by' => $changedBy->id,
                'timestamp' => now(),
                'ip_address' => request()->ip()
            ]
        ]);
    }
}
```

## Deployment Strategy

### Phase 1: Preparation (Zero Impact)
- Create new migration files
- Add role validation services
- Implement backup mechanisms
- Deploy code without running migrations

### Phase 2: Data Migration (Minimal Downtime)
- Run role data synchronization
- Validate data consistency
- Create rollback checkpoints
- Update application configuration

### Phase 3: Code Activation (Immediate)
- Switch to relationship-based role checking
- Update middleware and policies
- Activate new authentication flow
- Monitor for issues

### Phase 4: Cleanup (Scheduled Maintenance)
- Remove legacy role column
- Drop unused indexes
- Clean up deprecated code
- Update documentation

This design ensures a safe, efficient migration to a unified role system while maintaining system security and performance.