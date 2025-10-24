# CLI Role Management Commands

This document describes the CLI commands available for managing users and roles using the relationship-based role system.

## Overview

All CLI commands have been updated to use the relationship-based role system (`role_id` foreign key) instead of the legacy string-based role system. This ensures consistency and data integrity across the application.

## Available Commands

### 1. Normalize User Roles

**Command:** `php artisan users:normalize-roles`

**Description:** Normalize user role_id values and optionally assign a role to specific accounts using relationship system.

**Options:**
- `--assign-to="PN001,PN002"` - Comma-separated personal_numbers or emails to assign to a role
- `--role=transport_officer` - Role to assign to the specified accounts (defaults to transport_officer)

**Examples:**
```bash
# Normalize all users to have valid role_id assignments
php artisan users:normalize-roles

# Assign transport_officer role to specific users
php artisan users:normalize-roles --assign-to="TRP001,transport@example.com" --role=transport_officer

# Assign system_admin role to an admin user
php artisan users:normalize-roles --assign-to="admin@system.local" --role=system_admin
```

### 2. Create User

**Command:** `php artisan users:create`

**Description:** Create a new user with role assignment using the relationship system.

**Arguments:**
- `name` - The user's full name
- `email` - The user's email address
- `personal_number` - The user's personal number

**Options:**
- `--role=employee` - The role to assign to the user (defaults to employee)
- `--password=` - The user's password (will be prompted if not provided)
- `--department=` - The user's department
- `--phone=` - The user's phone number
- `--inactive` - Create the user as inactive

**Examples:**
```bash
# Create a basic employee
php artisan users:create "John Doe" "john@example.com" "EMP001"

# Create a transport officer with all details
php artisan users:create "Jane Smith" "jane@example.com" "TRP002" \
  --role=transport_officer \
  --password=secure123 \
  --department="Transport" \
  --phone="+254700000001"

# Create an inactive user
php artisan users:create "Test User" "test@example.com" "TEST001" --inactive
```

### 3. List Users

**Command:** `php artisan users:list`

**Description:** List users with their roles and status.

**Options:**
- `--role=` - Filter by role name
- `--active` - Show only active users
- `--inactive` - Show only inactive users
- `--limit=50` - Limit number of results (default: 50)

**Examples:**
```bash
# List all users (limited to 50)
php artisan users:list

# List only transport officers
php artisan users:list --role=transport_officer

# List only active users
php artisan users:list --active

# List first 10 inactive users
php artisan users:list --inactive --limit=10
```

### 4. Manage User Status

**Command:** `php artisan users:status`

**Description:** Manage user status (activate/deactivate) or check current status.

**Arguments:**
- `action` - Action to perform (activate, deactivate, status)
- `identifier` - User identifier (personal_number or email)

**Examples:**
```bash
# Check user status
php artisan users:status status TRP001

# Activate a user
php artisan users:status activate john@example.com

# Deactivate a user
php artisan users:status deactivate EMP001
```

### 5. Assign User Role

**Command:** `php artisan users:assign-role`

**Description:** Assign a role to an existing user using the relationship system.

**Arguments:**
- `identifier` - User identifier (personal_number or email)
- `role` - Role name to assign

**Options:**
- `--force` - Skip confirmation prompts

**Examples:**
```bash
# Assign transport_officer role to a user
php artisan users:assign-role TRP001 transport_officer

# Assign system_admin role (will prompt for confirmation)
php artisan users:assign-role admin@example.com system_admin

# Force assignment without confirmation
php artisan users:assign-role EMP001 operational_admin --force
```

### 6. Validate User Roles

**Command:** `php artisan users:validate-roles`

**Description:** Validate that all users have proper role_id assignments and fix issues if requested.

**Options:**
- `--fix` - Automatically fix issues found

**Examples:**
```bash
# Check for role assignment issues
php artisan users:validate-roles

# Check and automatically fix issues
php artisan users:validate-roles --fix
```

## Available Roles

The system supports the following roles:

1. **system_admin** - Full system access and configuration management
2. **transport_officer** - Fleet management and transportation oversight
3. **operational_admin** - Daily operations and administrative tasks
4. **driver** - Vehicle operation and trip management
5. **employee** - Basic system access for employees (default role)

## Role Validation

All commands include validation to ensure:

- Role names exist in the roles table
- Users have valid role_id assignments
- No orphaned role references
- Proper confirmation for sensitive role changes (system_admin assignments)

## Security Features

- **Confirmation prompts** for system administrator role assignments
- **Validation** of role existence before assignment
- **Audit trails** through model events and logging
- **Error handling** for invalid inputs and edge cases

## Migration from Legacy System

These commands are designed to work with the new relationship-based role system. If you have users with legacy string-based roles, use the `users:normalize-roles` command to migrate them to the new system.

## Troubleshooting

### Common Issues

1. **"Role not found" error**
   - Ensure roles are seeded: `php artisan db:seed --class=RoleSeeder`
   - Check available roles: `php artisan users:validate-roles`

2. **Users without role assignments**
   - Run: `php artisan users:validate-roles --fix`

3. **Permission denied for role assignments**
   - Check if you're trying to assign system_admin role (requires confirmation)
   - Use `--force` flag if appropriate

### Useful Commands for Debugging

```bash
# Check role distribution
php artisan users:validate-roles

# List all system admins
php artisan users:list --role=system_admin

# Check specific user status
php artisan users:status status [identifier]

# Test user credentials
php artisan test:credentials [personal_number] [password]
```

## Best Practices

1. **Always validate** role assignments after bulk operations
2. **Use confirmation prompts** for sensitive role changes
3. **Regular audits** of user role assignments
4. **Backup data** before running bulk role changes
5. **Test commands** in development environment first

## Integration with Application

These CLI commands integrate seamlessly with the application's role-based authorization system:

- **Middleware** uses the same role relationships
- **Policies** check roles using the same methods
- **Frontend** receives role data through the same relationships
- **API responses** include consistent role information

All commands respect the application's security model and maintain audit trails for compliance and security monitoring.