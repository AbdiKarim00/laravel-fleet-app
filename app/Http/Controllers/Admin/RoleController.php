<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role; // Import the new Role model
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Services\RoleService;

class RoleController extends Controller
{
    public function __construct(private RoleService $roleService)
    {
        // Middleware is applied in routes
    }
    /**
     * Display roles and permissions management page
     */
    public function index()
    {
        $roles = Role::all(); // Get all roles from the database

        // Get role statistics
        $roleStats = [];
        foreach ($roles as $role) {
            $roleStats[] = [
                'key' => $role->name,
                'name' => $role->name,
                'count' => User::whereHas('role', function ($query) use ($role) {
                    $query->where('id', $role->id);
                })->count(),
                'active_count' => User::whereHas('role', function ($query) use ($role) {
                    $query->where('id', $role->id);
                })->where('is_active', true)->count(),
            ];
        }

        // Get permission categories and build permission matrix
        $permissionCategories = config('permissions.categories', []);
        $permissionMatrix = $this->buildPermissionMatrix($roles, $permissionCategories);

        // Get recent role changes (you can implement this later with an audit log)
        $recentChanges = [];

        return Inertia::render('Admin/Roles/Index', [
            'roles' => $roles, // Pass full role objects
            'roleStats' => $roleStats,
            'recentChanges' => $recentChanges,
            'permissionCategories' => $permissionCategories,
            'permissionMatrix' => $permissionMatrix,
        ]);
    }

    /**
     * Build permission matrix for roles
     */
    private function buildPermissionMatrix($roles, $permissionCategories)
    {
        $matrix = [];
        
        foreach ($roles as $role) {
            // Ensure permissions is always an array
            $rolePermissions = $role->permissions ?? [];
            if (is_string($rolePermissions)) {
                $rolePermissions = json_decode($rolePermissions, true) ?? [];
            }
            if (!is_array($rolePermissions)) {
                $rolePermissions = [];
            }
            
            $matrix[$role->id] = [];
            
            foreach ($permissionCategories as $categoryKey => $category) {
                $categoryPermissions = array_keys($category['permissions']);
                $hasPermissions = array_intersect($rolePermissions, $categoryPermissions);
                
                if (count($hasPermissions) === count($categoryPermissions)) {
                    $matrix[$role->id][$categoryKey] = 'full';
                } elseif (count($hasPermissions) > 0) {
                    // Check if they only have read permissions
                    $readOnlyPermissions = array_filter($hasPermissions, function($perm) {
                        return str_contains($perm, '.view');
                    });
                    
                    if (count($readOnlyPermissions) === count($hasPermissions)) {
                        $matrix[$role->id][$categoryKey] = 'read';
                    } else {
                        $matrix[$role->id][$categoryKey] = 'partial';
                    }
                } else {
                    $matrix[$role->id][$categoryKey] = 'none';
                }
            }
        }
        
        return $matrix;
    }

    /**
     * Get users assigned to a specific role (API endpoint)
     */
    public function getRoleUsers(Request $request, Role $role)
    {
        $perPage = $request->get('per_page', 10);
        $page = $request->get('page', 1);
        $search = $request->get('search', '');
        $status = $request->get('status', 'all'); // all, active, inactive

        $query = User::whereHas('role', function ($query) use ($role) {
            $query->where('id', $role->id);
        })
            ->select(['id', 'name', 'email', 'personal_number', 'department', 'is_active', 'last_login_at']);

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%")
                  ->orWhere('email', 'ILIKE', "%{$search}%")
                  ->orWhere('personal_number', 'ILIKE', "%{$search}%")
                  ->orWhere('department', 'ILIKE', "%{$search}%");
            });
        }

        // Apply status filter
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $users = $query->orderBy('name')->paginate($perPage, ['*'], 'page', $page);

        // Get total counts for all users in this role (not just filtered)
        $totalQuery = User::whereHas('role', function ($query) use ($role) {
            $query->where('id', $role->id);
        });
        
        $totalUsers = $totalQuery->count();
        $activeUsers = $totalQuery->where('is_active', true)->count();
        $inactiveUsers = $totalQuery->where('is_active', false)->count();

        return response()->json([
            'users' => $users->items(),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'from' => $users->firstItem(),
                'to' => $users->lastItem(),
            ],
            'totals' => [
                'total' => $totalUsers,
                'active' => $activeUsers,
                'inactive' => $inactiveUsers,
            ],
            'filters' => [
                'search' => $search,
                'status' => $status,
                'per_page' => $perPage,
            ]
        ]);
    }

    /**
     * Show users by role (for backward compatibility)
     */
    public function show(Role $role)
    {
        $users = User::whereHas('role', function ($query) use ($role) {
            $query->where('id', $role->id);
        })
            ->orderBy('name')
            ->paginate(20);

        return Inertia::render('Admin/Roles/Show', [
            'role' => $role,
            'users' => $users,
            'totalUsers' => $users->total(),
            'activeUsers' => User::whereHas('role', function ($query) use ($role) {
                $query->where('id', $role->id);
            })->where('is_active', true)->count(),
        ]);
    }

    /**
     * Show the form for creating a new role.
     */
    public function create()
    {
        $permissions = config('permissions.permissions', []);
        $permissionGroups = config('permissions.groups', []);
        
        return Inertia::render('Admin/Roles/Create', [
            'availablePermissions' => $permissions,
            'permissionGroups' => $permissionGroups,
        ]);
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(Request $request)
    {
        \Log::info('Role creation request received', ['data' => $request->all()]);
        
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:roles,name',
            ],
            'description' => 'nullable|string',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
        ], [
            'name.unique' => 'The role has already been taken.',
        ]);

        // Ensure permissions is always an array, even if empty
        $validated['permissions'] = $validated['permissions'] ?? [];

        \Log::info('Validation passed', ['validated' => $validated]);

        try {
            // Create the role with the validated data
            $role = new Role();
            $role->name = $validated['name'];
            $role->description = $validated['description'] ?? null;
            $role->permissions = $validated['permissions'];
            $role->save();
            
            \Log::info('Role created successfully', ['role' => $role]);
            
            $successMessage = "Role '{$role->name}' created successfully.";
            \Log::debug('Setting success flash message', ['message' => $successMessage]);
            
            // Set both the individual flash message and the flash array
            return redirect()
                ->route('admin.roles.index')
                ->with('success', $successMessage);
                
        } catch (\Exception $e) {
            $errorMessage = 'Failed to create role: ' . $e->getMessage();
            \Log::error($errorMessage, ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            
            return back()
                ->withInput()
                ->withErrors(['error' => $errorMessage])
                ->with('flash', [
                    'type' => 'error',
                    'message' => $errorMessage
                ]);
        }
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role)
    {
        $permissionCategories = config('permissions.categories', []);
        
        return Inertia::render('Admin/Roles/Edit', [
            'role' => $role,
            'permissionCategories' => $permissionCategories,
        ]);
    }

    /**
     * Update the specified role in storage.
     */
    public function update(Request $request, Role $role)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:roles,name,' . $role->id,
            ],
            'description' => 'nullable|string',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string',
        ]);

        try {
            $role->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'permissions' => $validated['permissions'] ?? [],
            ]);

            return redirect()->route('admin.roles.index')
                ->with('success', "Role '{$role->name}' updated successfully.");
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['error' => 'Failed to update role: ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Role $role)
    {
        // Prevent deleting roles that have users assigned
        $userCount = User::whereHas('role', function ($query) use ($role) {
            $query->where('id', $role->id);
        })->count();

        if ($userCount > 0) {
            return back()->withErrors([
                'error' => "Cannot delete role '{$role->name}' because it has {$userCount} users assigned to it."
            ]);
        }

        try {
            $roleName = $role->name;
            $role->delete();

            return back()->with('success', "Role '{$roleName}' deleted successfully.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to delete role: ' . $e->getMessage()]);
        }
    }

    /**
     * Update permissions for a specific role
     */
    public function updatePermissions(Request $request, Role $role)
    {
        $request->validate([
            'permissions' => 'required|array',
            'permissions.*' => 'string',
        ]);

        try {
            $role->update([
                'permissions' => $request->permissions
            ]);

            return back()->with('success', "Permissions updated for role '{$role->name}'.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to update permissions: ' . $e->getMessage()]);
        }
    }

    /**
     * Bulk assign role to users
     */
    public function bulkAssign(Request $request)
    {
        $request->validate([
            'user_ids' => 'required|array',
            'user_ids.*' => 'exists:users,id',
            'role' => 'required|string|exists:roles,name',
        ]);

        try {
            $role = Role::where('name', $request->role)->firstOrFail();

            $updatedCount = User::whereIn('id', $request->user_ids)
                ->update(['role_id' => $role->id]);

            return back()->with('success', "Successfully updated role for {$updatedCount} users.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to update user roles: ' . $e->getMessage()]);
        }
    }
}