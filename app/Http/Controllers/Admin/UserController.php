<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserService;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserController extends Controller
{
    public function __construct(
        private UserService $userService,
        private ReportExportService $exportService
    ) {
        // Middleware is applied in routes
    }

    public function index(Request $request)
    {
        $users = User::query()
            ->with('role')
            ->when($request->search, fn($query, $search) => 
                $query->where('name', 'ILIKE', "%{$search}%")
                     ->orWhere('email', 'ILIKE', "%{$search}%")
                     ->orWhere('personal_number', 'ILIKE', "%{$search}%")
            )
            ->when($request->role, fn($query, $role) => 
                $query->whereHas('role', fn($q) => $q->where('name', $role))
            )
            ->when($request->department, fn($query, $department) => 
                $query->where('department', $department)
            )
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        // Transform the users to include role name as string for frontend compatibility
        $users->getCollection()->transform(function ($user) {
            return $this->transformUserForFrontend($user);
        });

        $roles = \App\Models\Role::all()->pluck('display_name', 'id')->toArray();
        
        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => $request->only(['search', 'role', 'department']),
            'roles' => $roles,
        ]);
    }

    public function create()
    {
        $roles = \App\Models\Role::all()->pluck('display_name', 'id')->toArray();
        
        return Inertia::render('Admin/Users/Create', [
            'roles' => $roles,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'personal_number' => 'required|string|unique:users',
            'role_id' => 'required|exists:roles,id',
            'department' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'password' => 'required|string|min:8|confirmed',
            'is_active' => 'boolean',
        ]);

        try {
            $user = $this->userService->createUser($validated);
            
            return redirect()->route('admin.users.index')
                ->with('success', "User '{$user->name}' created successfully.");
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['error' => 'Failed to create user: ' . $e->getMessage()]);
        }
    }

    public function show(User $user)
    {
        try {
            // Load the role relationship
            $user->load('role');
            
            // Try to load the driver relationship, but handle gracefully if it fails
            $userData = $user->toArray();
            
            // Only load driver if the user is actually a driver
            if ($this->getRoleName($user) === 'driver') {
                try {
                    $user->load('driver');
                } catch (\Exception $e) {
                    // Log the error but don't fail the page load
                    \Log::warning('Failed to load driver relationship for user ' . $user->id . ': ' . $e->getMessage());
                }
            }
            
            // Transform role object to string for frontend compatibility
            $transformedUser = $this->transformUserForFrontend($user);
            
            return Inertia::render('Admin/Users/Show', [
                'user' => $transformedUser,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error loading user show page: ' . $e->getMessage());
            
            return redirect()->route('admin.users.index')
                ->withErrors(['error' => 'Failed to load user details.']);
        }
    }

    public function edit(User $user)
    {
        $roles = \App\Models\Role::all()->pluck('display_name', 'id')->toArray();
        
        return Inertia::render('Admin/Users/Edit', [
            'user' => $user,
            'roles' => $roles,
        ]);
    }

    public function update(Request $request, User $user)
    {
        // Load the role relationship
        $user->load('role');
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'personal_number' => 'required|string|unique:users,personal_number,' . $user->id,
            'role' => 'required|exists:roles,id',
            'department' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        try {
            $this->userService->updateUser($user->id, $validated);

            return redirect()->route('admin.users.show', $user)
                ->with('success', "User '{$user->name}' updated successfully.");
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['error' => 'Failed to update user: ' . $e->getMessage()]);
        }
    }

    public function destroy(User $user)
    {
        // Load the role relationship
        $user->load('role');
        
        // Prevent deleting the current user
        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        // Prevent deleting the last system admin
        if ($this->getRoleName($user) === 'system_admin') {
            $systemAdminCount = User::whereHas('role', function($qr) { 
                    $qr->where('name', 'system_admin'); 
                })
                ->where('is_active', true)
                ->count();
            if ($systemAdminCount <= 1) {
                return back()->withErrors(['error' => 'Cannot delete the last active system administrator.']);
            }
        }

        try {
            $userName = $user->name;
            $user->delete();

            return back()->with('success', "User '{$userName}' deleted successfully.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to delete user: ' . $e->getMessage()]);
        }
    }

    public function assignRole(Request $request, User $user)
    {
        // Authorization is handled by route middleware
        
        $request->validate([
            'role_id' => 'required|exists:roles,id',
        ]);

        $this->userService->updateUser($user->id, ['role' => $request->role]);

        return back()->with('success', 'Role assigned successfully.');
    }

    public function toggleStatus(Request $request, User $user)
    {
        $request->validate([
            'is_active' => 'required|boolean',
        ]);

        // Prevent deactivating the current user
        if ($user->id === auth()->id() && !$request->is_active) {
            return back()->withErrors(['error' => 'You cannot deactivate your own account.']);
        }

        // Prevent deactivating the last system admin
        if ($this->getRoleName($user) === 'system_admin' && !$request->is_active) {
            $activeSystemAdminCount = User::whereHas('role', function($qr) { 
                    $qr->where('name', 'system_admin'); 
                })
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();
            
            if ($activeSystemAdminCount < 1) {
                return back()->withErrors(['error' => 'Cannot deactivate the last active system administrator.']);
            }
        }

        try {
            $user->update(['is_active' => $request->is_active]);

            $status = $request->is_active ? 'activated' : 'deactivated';
            
            return back()->with('success', "User '{$user->name}' {$status} successfully.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to update user status: ' . $e->getMessage()]);
        }
    }

    public function export(Request $request)
    {
        $request->validate([
            'format' => 'required|string|in:excel,pdf,csv,json',
            'sections' => 'sometimes|array',
            'sections.*' => 'string|in:user_info,role_assignments,department_data,activity_status,login_history',
            'date_range' => 'sometimes|string|in:7d,30d,90d,1y',
            'search' => 'sometimes|string',
            'role' => 'sometimes|string',
            'department' => 'sometimes|string',
        ]);

        try {
            $query = User::query();

            // Apply filters
            if ($request->filled('search')) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%' . $request->search . '%')
                      ->orWhere('email', 'like', '%' . $request->search . '%')
                      ->orWhere('personal_number', 'like', '%' . $request->search . '%');
                });
            }

            if ($request->filled('role')) {
                $query->whereHas('role', fn($q) => $q->where('name', $request->role));
            }

            if ($request->filled('department')) {
                $query->where('department', 'like', '%' . $request->department . '%');
            }

            $users = $query->with('role')->orderBy('name')->get();

            // Check if there are users to export
            if ($users->isEmpty()) {
                return back()->withErrors([
                    'export' => 'No users found matching the selected criteria. Please adjust your filters and try again.',
                ]);
            }

            // Prepare export data
            $exportData = $this->prepareUserExportData($users, $request->get('sections', []));
            
            $format = $request->get('format');
            $exportOptions = [
                'sections' => $request->get('sections', []),
                'date_range' => $request->get('date_range', '30d'),
                'filters' => [
                    'search' => $request->get('search'),
                    'role' => $request->get('role'),
                    'department' => $request->get('department'),
                ],
            ];

            // Export based on format using ReportExportService
            $downloadUrl = match($format) {
                'excel' => $this->exportService->exportToExcel($exportData, 'users', $exportOptions),
                'pdf' => $this->exportService->exportToPdf($exportData, 'users', $exportOptions),
                'csv' => $this->exportService->exportToCsv($exportData, 'users', $exportOptions),
                'json' => $this->exportService->exportToJson($exportData, 'users', $exportOptions),
            };

            return back()->with([
                'success' => true,
                'download_url' => $downloadUrl,
                'format' => $format,
                'timestamp' => now()->toISOString(),
                'filename' => basename(parse_url($downloadUrl, PHP_URL_PATH)),
                'message' => 'Users report generated successfully.',
            ]);
        } catch (\Exception $e) {
            return back()->withErrors([
                'export' => 'Failed to export users report: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Prepare user data for export based on selected sections
     */
    private function prepareUserExportData($users, array $sections = []): array
    {
        $exportData = [];
        
        // If no sections specified, include all
        if (empty($sections)) {
            $sections = ['user_info', 'role_assignments', 'department_data', 'activity_status', 'login_history'];
        }
        
        foreach ($users as $user) {
            $userData = [];
            
            if (in_array('user_info', $sections)) {
                $userData['user_info'] = [
                    'name' => $user->name,
                    'email' => $user->email,
                    'personal_number' => $user->personal_number,
                    'phone' => $user->phone ?? 'N/A',
                ];
            }
            
            if (in_array('role_assignments', $sections)) {
                $userData['role_assignments'] = [
                    'role' => $this->getRoleName($user) ?? 'No Role',
                    'role_assigned_at' => $user->role_assigned_at ?? 'N/A',
                ];
            }
            
            if (in_array('department_data', $sections)) {
                $userData['department_data'] = [
                    'department' => $user->department ?? 'N/A',
                ];
            }
            
            if (in_array('activity_status', $sections)) {
                $userData['activity_status'] = [
                    'status' => $user->is_active ? 'Active' : 'Inactive',
                    'created_at' => $user->created_at->format('Y-m-d H:i:s'),
                ];
            }
            
            if (in_array('login_history', $sections)) {
                $userData['login_history'] = [
                    'last_login' => $user->last_login_at ? $user->last_login_at->format('Y-m-d H:i:s') : 'Never',
                    'login_count' => $user->login_count ?? 0,
                ];
            }
            
            $exportData[] = $userData;
        }
        
        return [
            'users' => $exportData,
            'summary' => [
                'total_users' => $users->count(),
                'active_users' => $users->where('is_active', true)->count(),
                'inactive_users' => $users->where('is_active', false)->count(),
                'export_date' => now()->toDateTimeString(),
            ],
        ];
    }

    /**
     * Transform user object for frontend compatibility
     */
    private function transformUserForFrontend($user)
    {
        // Create a clean array from the user data
        $userData = $user->toArray();
        
        // Convert role object to string for frontend compatibility
        if (isset($userData['role']) && is_array($userData['role'])) {
            $userData['role'] = $userData['role']['name'] ?? 'unknown';
        } elseif ($user->role && is_object($user->role)) {
            $userData['role'] = $user->role->name ?? 'unknown';
        } elseif (!isset($userData['role']) || is_null($userData['role'])) {
            $userData['role'] = 'unknown';
        }
        
        // Remove any nested role object to prevent it from being serialized
        unset($userData['role_id']); // Remove role_id as we're using role name
        
        // Handle permissions field - ensure it's properly formatted for frontend
        if (isset($userData['permissions'])) {
            if (is_array($userData['permissions'])) {
                $userData['permissions'] = array_values($userData['permissions']);
            } else {
                $userData['permissions'] = [];
            }
        }
        
        // Ensure all required fields are present and properly typed
        $userData['id'] = (int) $userData['id'];
        $userData['name'] = (string) ($userData['name'] ?? '');
        $userData['email'] = (string) ($userData['email'] ?? '');
        $userData['personal_number'] = (string) ($userData['personal_number'] ?? '');
        $userData['department'] = (string) ($userData['department'] ?? '');
        $userData['phone'] = (string) ($userData['phone'] ?? '');
        $userData['is_active'] = (bool) ($userData['is_active'] ?? true);
        
        // Handle date fields
        if (isset($userData['last_login_at']) && $userData['last_login_at']) {
            $userData['last_login_at'] = $userData['last_login_at'];
        }
        
        if (isset($userData['created_at']) && $userData['created_at']) {
            $userData['created_at'] = $userData['created_at'];
        }
        
        if (isset($userData['updated_at']) && $userData['updated_at']) {
            $userData['updated_at'] = $userData['updated_at'];
        }
        
        return (object) $userData;
    }

    /**
     * Safely get the user's role name whether `role` is a string column or a related model.
     */
    private function getRoleName($user): ?string
    {
        if (!$user) {
            return null;
        }
        if (is_string($user->role)) {
            return $user->role;
        }
        return $user->role->name ?? null;
    }
}
