# Role System Conflicts Audit Report

## Executive Summary

The codebase contains two conflicting role management systems that are causing authentication and authorization failures. This dual-system architecture creates inconsistencies in user role assignment, dashboard redirection, and permission checking throughout the application.

## Conflicting Systems Identified

### System 1: Legacy String-Based Roles
- **Storage**: `users.role` column (VARCHAR)
- **Values**: String literals ('system_admin', 'transport_officer', 'operational_admin', 'driver', 'employee')
- **Implementation**: Direct string comparison in User model methods

### System 2: Relationship-Based Roles
- **Storage**: `users.role_id` column (Foreign Key)
- **Values**: References to `roles.id` 
- **Implementation**: Eloquent relationship through `belongsTo(Role::class)`

## Database Schema Conflicts

### Migration Timeline Analysis

1. **2014_10_12_000000_create_users_table.php**
   ```php
   $table->string('role', 50)->default('user');
   $table->index(['role']);
   ```

2. **2014_10_12_000001_create_roles_table.php**
   ```php
   Schema::create('roles', function (Blueprint $table) {
       $table->id();
       $table->string('name')->unique();
   ```

3. **2025_08_18_070523_add_role_id_to_users_table.php**
   ```php
   $table->foreignId('role_id')
       ->nullable()
       ->constrained('roles')
       ->onDelete('set null');
   ```

### Current Database State
- Users table contains BOTH `role` (string) and `role_id` (foreign key) columns
- No migration exists to consolidate or remove one system
- Default values conflict: `role` defaults to 'user', `role_id` defaults to NULL

## Code Implementation Conflicts

### User Model (app/Models/User.php)

#### Fillable Fields Conflict
```php
protected $fillable = [
    'role',      // String field
    'role_id',   // Foreign key field
];
```

#### Role Constants (Legacy System)
```php
public const ROLE_SYSTEM_ADMIN = 'system_admin';
public const ROLE_TRANSPORT_OFFICER = 'transport_officer';
public const ROLE_OPERATIONAL_ADMIN = 'operational_admin';
public const ROLE_DRIVER = 'driver';
public const ROLE_EMPLOYEE = 'employee';
```

#### Relationship Definition (New System)
```php
public function role(): BelongsTo
{
    return $this->belongsTo(Role::class);
}
```

#### Conflicting hasRole() Method
```php
public function hasRole(string $roleName): bool
{
    // Handle direct role field (string) - CHECKED FIRST
    if (is_string($this->role)) {
        return $this->role === $roleName;
    }
    
    // Handle role relationship (object) - CHECKED SECOND
    return $this->role && $this->role->name === $roleName;
}
```

**Critical Issue**: String field takes precedence over relationship, causing incorrect role detection.

### Service Layer Conflicts

#### UserService.php Default Role Assignment
```php
// Set default role if not provided
if (!isset($data['role'])) {
    $data['role'] = User::ROLE_EMPLOYEE;  // Sets STRING field
}
```

#### DashboardService.php Role Detection
```php
private function getUserRoleName(User $user): string
{
    // First try the role_id relationship (preferred method)
    if ($user->role_id) {
        // Load the role relationship if not already loaded
        if (!$user->relationLoaded('role')) {
            $user->load('role');
        }
        return $user->role->name ?? 'employee';
    }
    
    // Fallback to string role field
    return $user->role ?? 'employee';
}
```

### Controller Layer Conflicts

#### Dashboard Redirection Logic
```php
// app/Http/Controllers/DashboardController.php
if ($user->isTransportOfficer()) {
    return redirect()->route('transport.dashboard');
}
```

**Problem**: `isTransportOfficer()` calls `hasRole('transport_officer')` which checks string field first.

#### Middleware Conflicts
```php
// app/Http/Middleware/HandleInertiaRequests.php
// Handle role - it can be a string or a relationship
if (is_string($user->role)) {
    $roleName = $user->role;
} elseif (is_object($user->role) && isset($user->role->name)) {
    $roleName = $user->role->name;
}
```

### Factory and Seeder Conflicts

#### UserFactory.php Dual Assignment
```php
'role_id' => null, // Default to null, set by states or UserSeeder

// State methods use relationship
public function systemAdmin()
{
    return $this->afterCreating(function (\App\Models\User $user) {
        $role = \App\Models\Role::where('name', 'system_admin')->first();
        if ($role) {
            $user->role()->associate($role)->save();  // Sets role_id
        }
    });
}
```

#### UserSeeder.php Mixed Approach
```php
User::firstOrCreate(
    ['email' => 'admin@fleetmanagement.com'],
    [
        'role_id' => 1, // System Admin role - RELATIONSHIP
        // No 'role' string field set
    ]
);
```

**Result**: Users created with `role_id` but no corresponding `role` string value.

### Command Line Interface Conflicts

#### NormalizeUserRoles Command
```php
// Updates STRING field only
$normalized = User::where('role', 'user')->update(['role' => 'employee']);
$updated = User::whereIn('personal_number', $identifiers)
    ->update(['role' => $targetRole]);
```

**Problem**: Command only updates string field, ignoring relationship system.

## Frontend Integration Issues

### Inertia.js Data Passing
```php
// app/Http/Middleware/HandleInertiaRequests.php
'role' => $roleName,  // Passes string value to frontend
```

### React Component Usage
```tsx
// resources/js/Pages/Profile/Index.tsx
const formatRole = (role: string): string => {
    return role
        .split('_')
        .map(word => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
};

<p className="profile-role">{formatRole(auth.user.role)}</p>
```

## Policy and Authorization Conflicts

### Policy Classes Using hasRole()
```php
// app/Policies/AccessRequestPolicy.php
if ($user->hasRole('system_admin')) {
    return true;
}
```

**Impact**: All policy decisions depend on the conflicted `hasRole()` method.

## Database Query Conflicts

### Mixed Query Patterns
```php
// String-based queries
User::where('role', 'transport_officer')->get();

// Relationship-based queries  
User::whereHas('roles', function ($query) {
    $query->where('name', 'admin');
})->get();

// Join-based queries
DB::table('users')
    ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
    ->select('roles.name as role_name')
```

## Migration System Issues

### Missing Consolidation Migration
- No migration exists to migrate data from string system to relationship system
- No migration to remove deprecated `role` column
- Users created through different paths have inconsistent role data

### Access Request System Integration
```php
// database/migrations/2025_08_02_060100_enhance_access_requests_table.php
$table->string('current_role')->nullable();
$table->string('requested_role');
```

**Problem**: Access request system uses string roles, not relationship IDs.

## Specific User Data Inconsistencies

### Example: TRP001 User
```json
{
    "role_id": 2,           // Points to transport_officer role
    "role": "employee"      // String field contradicts relationship
}
```

### Role Table vs String Values
```sql
-- roles table
id | name              | display_name
1  | system_admin      | System Administrator  
2  | transport_officer | Transport Officer
3  | operational_admin | Operational Administrator
4  | driver           | Driver
5  | employee         | Employee

-- users table inconsistencies
role_id | role              | Conflict Status
2       | employee          | MISMATCH - should be transport_officer
1       | system_admin      | MATCH
NULL    | transport_officer | ORPHANED - no role_id set
```

## Performance Impact

### Redundant Database Columns
- `users.role` column (50 characters per user)
- Unnecessary indexes on deprecated column
- Storage overhead for duplicate role information

### Query Complexity
- Multiple code paths for role checking
- Conditional logic in every role-related operation
- Inconsistent caching strategies

## Security Implications

### Authorization Bypass Risks
- Users with mismatched role data may gain unauthorized access
- Dashboard redirection failures expose system architecture
- Policy enforcement inconsistencies

### Audit Trail Corruption
- Role changes not properly tracked across both systems
- Inconsistent logging of user permissions
- Compliance reporting inaccuracies

## Testing and Maintenance Issues

### Test Data Inconsistencies
- Factory states create users with relationship roles
- Seeders sometimes set string roles
- Test assertions may pass/fail based on which system is checked

### Code Maintenance Burden
- Developers must understand both systems
- Bug fixes require changes in multiple locations
- New features must account for both role systems

## Affected Components Summary

### Models
- `app/Models/User.php` - Core conflict in hasRole() method
- `app/Models/Role.php` - Relationship target

### Controllers  
- `app/Http/Controllers/DashboardController.php` - Redirection logic
- `app/Http/Controllers/Admin/UserController.php` - User management
- All controllers using role-based authorization

### Services
- `app/Services/UserService.php` - Default role assignment
- `app/Services/DashboardService.php` - Role detection logic
- `app/Services/SearchService.php` - User search by role

### Middleware
- `app/Http/Middleware/HandleInertiaRequests.php` - Frontend data
- `app/Http/Middleware/RoleMiddleware.php` - Route protection
- `app/Http/Middleware/AdminAccessControlMiddleware.php` - Admin access

### Policies
- All policy classes using `hasRole()` method
- Authorization decisions throughout application

### Database
- 15+ migrations referencing role systems
- Seeders and factories with mixed approaches
- Query inconsistencies across codebase

### Frontend
- React components expecting string role values
- Profile pages displaying role information
- Dashboard routing based on role detection

## Recommendations for Resolution

### Immediate Actions Required
1. **Data Migration**: Create migration to synchronize role_id and role fields
2. **Code Standardization**: Choose one system and update all references
3. **Testing**: Comprehensive test suite for role-based functionality
4. **Documentation**: Update all role-related documentation

### Long-term Architecture Decisions
1. **Relationship System**: Recommended for scalability and maintainability
2. **String System Deprecation**: Remove legacy role column after migration
3. **Policy Updates**: Standardize all authorization logic
4. **Frontend Refactoring**: Update components to use relationship data

This audit reveals a critical system architecture issue that requires immediate attention to ensure proper user authentication, authorization, and system security.