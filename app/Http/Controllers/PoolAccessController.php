<?php

namespace App\Http\Controllers;

use App\Models\Pool;
use App\Models\VehicleBooking;
use App\Models\User;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class PoolAccessController extends Controller
{
    /**
     * Display pool access management dashboard.
     */
    public function index(): Response
    {
        $pools = Pool::bookingEnabled()
            ->with(['vehicles', 'bookings' => function ($query) {
                $query->where('status', VehicleBooking::STATUS_PENDING);
            }])
            ->withCount(['vehicles', 'activeBookings', 'pendingBookings'])
            ->get();

        $departments = Department::all();
        $users = User::with('department')->get();

        return Inertia::render('PoolAccess/Index', [
            'pools' => $pools,
            'departments' => $departments,
            'users' => $users,
            'currentUser' => Auth::user(),
        ]);
    }

    /**
     * Check if user can access a specific pool.
     */
    public function checkPoolAccess(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'required|exists:pools,id',
            'user_id' => 'nullable|exists:users,id',
        ]);

        $pool = Pool::findOrFail($validated['pool_id']);
        $user = isset($validated['user_id'])
            ? User::findOrFail($validated['user_id'])
            : Auth::user();

        $accessResult = $this->checkUserPoolAccess($user, $pool);

        return response()->json([
            'can_access' => $accessResult['can_access'],
            'reason' => $accessResult['reason'],
            'access_level' => $accessResult['access_level'],
            'restrictions' => $accessResult['restrictions'],
        ]);
    }

    /**
     * Grant pool access to a user or department.
     */
    public function grantAccess(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'required|exists:pools,id',
            'user_id' => 'nullable|exists:users,id',
            'department_id' => 'nullable|exists:departments,id',
            'access_level' => 'required|in:view,book,manage',
            'restrictions' => 'nullable|array',
        ]);

        if (!$validated['user_id'] && !$validated['department_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Either user_id or department_id must be provided'
            ], 422);
        }

        try {
            $pool = Pool::findOrFail($validated['pool_id']);

            // Check if current user can manage access
            if (!$this->canManagePoolAccess($pool)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to manage pool access'
                ], 403);
            }

            if ($validated['user_id']) {
                $this->grantUserPoolAccess($validated['user_id'], $pool, $validated['access_level'], $validated['restrictions'] ?? []);
            }

            if ($validated['department_id']) {
                $this->grantDepartmentPoolAccess($validated['department_id'], $pool, $validated['access_level'], $validated['restrictions'] ?? []);
            }

            return response()->json([
                'success' => true,
                'message' => 'Pool access granted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to grant pool access: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Revoke pool access from a user or department.
     */
    public function revokeAccess(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'required|exists:pools,id',
            'user_id' => 'nullable|exists:users,id',
            'department_id' => 'nullable|exists:departments,id',
        ]);

        if (!$validated['user_id'] && !$validated['department_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Either user_id or department_id must be provided'
            ], 422);
        }

        try {
            $pool = Pool::findOrFail($validated['pool_id']);

            // Check if current user can manage access
            if (!$this->canManagePoolAccess($pool)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to manage pool access'
                ], 403);
            }

            if ($validated['user_id']) {
                $this->revokeUserPoolAccess($validated['user_id'], $pool);
            }

            if ($validated['department_id']) {
                $this->revokeDepartmentPoolAccess($validated['department_id'], $pool);
            }

            return response()->json([
                'success' => true,
                'message' => 'Pool access revoked successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to revoke pool access: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Get users with access to a specific pool.
     */
    public function getPoolUsers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'required|exists:pools,id',
        ]);

        $pool = Pool::findOrFail($validated['pool_id']);

        // Check if current user can view access
        if (!$this->canViewPoolAccess($pool)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to view pool access'
            ], 403);
        }

        $usersWithAccess = $this->getUsersWithPoolAccess($pool);

        return response()->json([
            'users' => $usersWithAccess
        ]);
    }

    /**
     * Get departments with access to a specific pool.
     */
    public function getPoolDepartments(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'required|exists:pools,id',
        ]);

        $pool = Pool::findOrFail($validated['pool_id']);

        // Check if current user can view access
        if (!$this->canViewPoolAccess($pool)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to view pool access'
            ], 403);
        }

        $departmentsWithAccess = $this->getDepartmentsWithPoolAccess($pool);

        return response()->json([
            'departments' => $departmentsWithAccess
        ]);
    }

    /**
     * Update pool access restrictions.
     */
    public function updateAccessRestrictions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'required|exists:pools,id',
            'user_id' => 'nullable|exists:users,id',
            'department_id' => 'nullable|exists:departments,id',
            'restrictions' => 'required|array',
        ]);

        if (!$validated['user_id'] && !$validated['department_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Either user_id or department_id must be provided'
            ], 422);
        }

        try {
            $pool = Pool::findOrFail($validated['pool_id']);

            // Check if current user can manage access
            if (!$this->canManagePoolAccess($pool)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to manage pool access'
                ], 403);
            }

            if ($validated['user_id']) {
                $this->updateUserPoolRestrictions($validated['user_id'], $pool, $validated['restrictions']);
            }

            if ($validated['department_id']) {
                $this->updateDepartmentPoolRestrictions($validated['department_id'], $pool, $validated['restrictions']);
            }

            return response()->json([
                'success' => true,
                'message' => 'Access restrictions updated successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update access restrictions: ' . $e->getMessage()
            ], 422);
        }
    }

    /**
     * Check user access to pool.
     */
    private function checkUserPoolAccess(User $user, Pool $pool): array
    {
        // Transport officers have full access
        if ($user->hasRole(['transport_officer', 'admin'])) {
            return [
                'can_access' => true,
                'reason' => 'Transport officer access',
                'access_level' => 'manage',
                'restrictions' => [],
            ];
        }

        // Check user-specific pool access
        $userAccess = $this->getUserPoolAccessLevel($user, $pool);

        if ($userAccess) {
            return [
                'can_access' => true,
                'reason' => 'User-specific access granted',
                'access_level' => $userAccess['level'],
                'restrictions' => $userAccess['restrictions'] ?? [],
            ];
        }

        // Check department access if user belongs to a department
        if ($user->department_id) {
            $departmentAccess = $this->getDepartmentPoolAccessLevel($user->department, $pool);

            if ($departmentAccess) {
                return [
                    'can_access' => true,
                    'reason' => 'Department access granted',
                    'access_level' => $departmentAccess['level'],
                    'restrictions' => $departmentAccess['restrictions'] ?? [],
                ];
            }
        }

        // Check default pool access policies
        if ($pool->isBookingAvailable()) {
            return [
                'can_access' => true,
                'reason' => 'Default pool access',
                'access_level' => 'book',
                'restrictions' => $this->getDefaultPoolRestrictions($pool),
            ];
        }

        return [
            'can_access' => false,
            'reason' => 'No access policy found',
            'access_level' => null,
            'restrictions' => [],
        ];
    }

    /**
     * Grant user access to pool.
     */
    private function grantUserPoolAccess(int $userId, Pool $pool, string $accessLevel, array $restrictions = []): void
    {
        $user = User::findOrFail($userId);

        // Store access permissions in user metadata or create a dedicated access table
        $poolAccess = $user->pool_access ?? [];
        $poolAccess[$pool->id] = [
            'level' => $accessLevel,
            'restrictions' => $restrictions,
            'granted_at' => now()->toISOString(),
            'granted_by' => Auth::id(),
        ];

        $user->update(['pool_access' => $poolAccess]);
    }

    /**
     * Grant department access to pool.
     */
    private function grantDepartmentPoolAccess(int $departmentId, Pool $pool, string $accessLevel, array $restrictions = []): void
    {
        $department = Department::findOrFail($departmentId);

        // Store access permissions in department metadata
        $poolAccess = $department->pool_access ?? [];
        $poolAccess[$pool->id] = [
            'level' => $accessLevel,
            'restrictions' => $restrictions,
            'granted_at' => now()->toISOString(),
            'granted_by' => Auth::id(),
        ];

        $department->update(['pool_access' => $poolAccess]);
    }

    /**
     * Revoke user access to pool.
     */
    private function revokeUserPoolAccess(int $userId, Pool $pool): void
    {
        $user = User::findOrFail($userId);

        $poolAccess = $user->pool_access ?? [];
        unset($poolAccess[$pool->id]);

        $user->update(['pool_access' => $poolAccess]);
    }

    /**
     * Revoke department access to pool.
     */
    private function revokeDepartmentPoolAccess(int $departmentId, Pool $pool): void
    {
        $department = Department::findOrFail($departmentId);

        $poolAccess = $department->pool_access ?? [];
        unset($poolAccess[$pool->id]);

        $department->update(['pool_access' => $poolAccess]);
    }

    /**
     * Get user pool access level.
     */
    private function getUserPoolAccessLevel(User $user, Pool $pool): ?array
    {
        $poolAccess = $user->pool_access ?? [];

        return $poolAccess[$pool->id] ?? null;
    }

    /**
     * Get department pool access level.
     */
    private function getDepartmentPoolAccessLevel(Department $department, Pool $pool): ?array
    {
        $poolAccess = $department->pool_access ?? [];

        return $poolAccess[$pool->id] ?? null;
    }

    /**
     * Get users with access to a pool.
     */
    private function getUsersWithPoolAccess(Pool $pool): array
    {
        $users = [];

        // Get users with specific pool access
        $allUsers = User::with('department')->get();

        foreach ($allUsers as $user) {
            $access = $this->checkUserPoolAccess($user, $pool);

            if ($access['can_access']) {
                $users[] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'department' => $user->department?->name,
                    'access_level' => $access['access_level'],
                    'access_reason' => $access['reason'],
                ];
            }
        }

        return $users;
    }

    /**
     * Get departments with access to a pool.
     */
    private function getDepartmentsWithPoolAccess(Pool $pool): array
    {
        $departments = [];

        foreach (Department::all() as $department) {
            $access = $this->getDepartmentPoolAccessLevel($department, $pool);

            if ($access) {
                $departments[] = [
                    'id' => $department->id,
                    'name' => $department->name,
                    'access_level' => $access['level'],
                    'restrictions' => $access['restrictions'] ?? [],
                ];
            }
        }

        return $departments;
    }

    /**
     * Update user pool access restrictions.
     */
    private function updateUserPoolRestrictions(int $userId, Pool $pool, array $restrictions): void
    {
        $user = User::findOrFail($userId);

        $poolAccess = $user->pool_access ?? [];
        if (isset($poolAccess[$pool->id])) {
            $poolAccess[$pool->id]['restrictions'] = $restrictions;
            $user->update(['pool_access' => $poolAccess]);
        }
    }

    /**
     * Update department pool access restrictions.
     */
    private function updateDepartmentPoolRestrictions(int $departmentId, Pool $pool, array $restrictions): void
    {
        $department = Department::findOrFail($departmentId);

        $poolAccess = $department->pool_access ?? [];
        if (isset($poolAccess[$pool->id])) {
            $poolAccess[$pool->id]['restrictions'] = $restrictions;
            $department->update(['pool_access' => $poolAccess]);
        }
    }

    /**
     * Get default pool access restrictions.
     */
    private function getDefaultPoolRestrictions(Pool $pool): array
    {
        return [
            'max_booking_duration_hours' => $pool->max_booking_duration_hours,
            'min_booking_notice_hours' => $pool->min_booking_notice_hours,
            'max_advance_booking_days' => $pool->max_advance_booking_days,
            'booking_quota_per_user' => $pool->booking_quota_per_user,
            'weekend_bookings_allowed' => $pool->weekend_bookings_allowed,
            'holiday_bookings_allowed' => $pool->holiday_bookings_allowed,
        ];
    }

    /**
     * Check if current user can manage pool access.
     */
    private function canManagePoolAccess(Pool $pool): bool
    {
        $user = Auth::user();

        return $user->hasRole(['transport_officer', 'admin']);
    }

    /**
     * Check if current user can view pool access.
     */
    private function canViewPoolAccess(Pool $pool): bool
    {
        $user = Auth::user();

        return $user->hasRole(['transport_officer', 'admin']) ||
               $user->hasPermissionTo('pools.manage');
    }

    /**
     * Get booking quota for a user in a pool.
     */
    public function getBookingQuota(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pool_id' => 'required|exists:pools,id',
            'user_id' => 'nullable|exists:users,id',
        ]);

        $pool = Pool::findOrFail($validated['pool_id']);
        $user = isset($validated['user_id'])
            ? User::findOrFail($validated['user_id'])
            : Auth::user();

        $access = $this->checkUserPoolAccess($user, $pool);

        if (!$access['can_access']) {
            return response()->json([
                'quota' => 0,
                'used' => 0,
                'remaining' => 0,
            ]);
        }

        $quota = $this->getUserBookingQuota($user, $pool);
        $used = $this->getUserBookingsInPeriod($user, $pool);

        return response()->json([
            'quota' => $quota,
            'used' => $used,
            'remaining' => max(0, $quota - $used),
        ]);
    }

    /**
     * Get user booking quota for a pool.
     */
    private function getUserBookingQuota(User $user, Pool $pool): int
    {
        // Check user-specific quota first
        $userAccess = $this->getUserPoolAccessLevel($user, $pool);
        if ($userAccess && isset($userAccess['restrictions']['booking_quota_per_user'])) {
            return $userAccess['restrictions']['booking_quota_per_user'];
        }

        // Check department quota
        if ($user->department_id) {
            $departmentAccess = $this->getDepartmentPoolAccessLevel($user->department, $pool);
            if ($departmentAccess && isset($departmentAccess['restrictions']['booking_quota_per_department'])) {
                return $departmentAccess['restrictions']['booking_quota_per_department'];
            }
        }

        // Return pool default quota
        return $pool->booking_quota_per_user ?? 10;
    }

    /**
     * Get user bookings in current period for a pool.
     */
    private function getUserBookingsInPeriod(User $user, Pool $pool): int
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        return VehicleBooking::where('user_id', $user->id)
            ->where('pool_id', $pool->id)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->whereIn('status', ['approved', 'dispatched', 'in_progress', 'completed'])
            ->count();
    }
}
