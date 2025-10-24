# Role Assignment Guide

## Quick Role Assignment Commands

### Using Artisan Tinker

```bash
php artisan tinker
```

Then run these commands to assign roles:

```php
// Find user by email
$user = App\Models\User::where('email', 'user@example.com')->first();

// Assign role using string method (legacy)
$user->role = 'transport_officer';
$user->save();

// OR assign role using relationship method (preferred)
$role = App\Models\Role::where('name', 'transport_officer')->first();
$user->role_id = $role->id;
$user->save();

// Verify role assignment
echo "User role: " . $user->role;
echo "User role ID: " . $user->role_id;
echo "Has transport officer role: " . ($user->hasRole('transport_officer') ? 'Yes' : 'No');
```

### Available Roles

1. **system_admin** - Full system access and configuration management
2. **transport_officer** - Fleet management and transportation oversight  
3. **operational_admin** - Daily operations and administrative tasks
4. **driver** - Vehicle operation and trip management
5. **employee** - Basic system access for employees

### Bulk Role Assignment

```php
// Assign all users without roles to 'employee'
App\Models\User::whereNull('role')->update(['role' => 'employee']);

// Assign specific users to transport officer role
$transportRole = App\Models\Role::where('name', 'transport_officer')->first();
App\Models\User::whereIn('email', [
    'transport1@company.com',
    'transport2@company.com'
])->update(['role_id' => $transportRole->id]);
```

### Create Test Users with Roles

```php
// Create transport officer
$transportRole = App\Models\Role::where('name', 'transport_officer')->first();
App\Models\User::create([
    'name' => 'Transport Officer',
    'email' => 'transport@test.com',
    'password' => bcrypt('password'),
    'role_id' => $transportRole->id,
    'personal_number' => 'TO001',
    'is_active' => true
]);

// Create operational admin
$operationalRole = App\Models\Role::where('name', 'operational_admin')->first();
App\Models\User::create([
    'name' => 'Operations Admin',
    'email' => 'operations@test.com', 
    'password' => bcrypt('password'),
    'role_id' => $operationalRole->id,
    'personal_number' => 'OA001',
    'is_active' => true
]);

// Create driver
$driverRole = App\Models\Role::where('name', 'driver')->first();
App\Models\User::create([
    'name' => 'Test Driver',
    'email' => 'driver@test.com',
    'password' => bcrypt('password'),
    'role_id' => $driverRole->id,
    'personal_number' => 'DR001',
    'is_active' => true
]);

// Create employee
$employeeRole = App\Models\Role::where('name', 'employee')->first();
App\Models\User::create([
    'name' => 'Test Employee',
    'email' => 'employee@test.com',
    'password' => bcrypt('password'),
    'role_id' => $employeeRole->id,
    'personal_number' => 'EM001',
    'is_active' => true
]);
```

## Testing the Dashboard

1. **Login as different users** to test each dashboard type
2. **Check role detection** by looking at the user info in top-right corner
3. **Verify dashboard content** matches the user's role and permissions
4. **Test responsive design** on different screen sizes

### Test Credentials (if created above)
- Transport Officer: `transport@test.com` / `password`
- Operations Admin: `operations@test.com` / `password`  
- Driver: `driver@test.com` / `password`
- Employee: `employee@test.com` / `password`
- System Admin: `admin@system.local` / `admin123` (from seeder)

## Troubleshooting

### Issue: All users see "Basic Dashboard - Coming Soon"

**Possible Causes:**
1. Users don't have roles assigned
2. Role detection logic is failing
3. Frontend role switching is not working

**Solutions:**
```php
// Check user roles
App\Models\User::select('id', 'name', 'email', 'role', 'role_id')->get();

// Fix users without roles
App\Models\User::whereNull('role')->whereNull('role_id')->update(['role' => 'employee']);

// Verify role relationships
App\Models\Role::with('users')->get();
```

### Issue: Role detection inconsistency

**Solution:** Standardize on relationship-based roles:
```php
// Migrate string roles to relationship roles
$users = App\Models\User::whereNotNull('role')->whereNull('role_id')->get();
foreach ($users as $user) {
    $role = App\Models\Role::where('name', $user->role)->first();
    if ($role) {
        $user->role_id = $role->id;
        $user->save();
    }
}
```

### Issue: Dashboard data is empty

**Check:**
1. Database has sample data (vehicles, drivers, requests)
2. Dashboard service methods are returning data
3. User permissions allow data access

```php
// Test dashboard service
$user = App\Models\User::first();
$service = app(App\Services\DashboardService::class);
$data = $service->getDashboardData($user);
dd($data);
```

## Production Deployment Notes

1. **Backup database** before role migrations
2. **Test role assignments** in staging environment first
3. **Communicate changes** to users about new dashboard features
4. **Monitor performance** after deployment for any issues
5. **Provide user training** on new dashboard features

## Security Considerations

1. **Role-based access control** is enforced at controller level
2. **Middleware protection** prevents unauthorized access
3. **Data filtering** ensures users only see appropriate information
4. **Audit logging** tracks role changes and access patterns

The dashboard implementation provides a solid foundation for role-based access while maintaining security and performance standards.