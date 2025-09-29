<?php

use Illuminate\Support\Facades\Auth;

if (!function_exists('hasPermission')) {
    /**
     * Check if the current user has the specified permission via their roles
     *
     * @param string $permission
     * @return bool
     */
    function hasPermission(string $permission): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        try {
            // Get all permissions via roles
            $allPermissions = $user->getPermissionsViaRoles()->pluck('name')->toArray();
            
            return in_array($permission, $allPermissions);
        } catch (\Exception $e) {
            \Log::error("Permission check failed for: {$permission}", [
                'error' => $e->getMessage(),
                'user_id' => $user->id
            ]);
            return false;
        }
    }
}

if (!function_exists('hasAnyPermission')) {
    /**
     * Check if the current user has any of the specified permissions
     *
     * @param array $permissions
     * @return bool
     */
    function hasAnyPermission(array $permissions): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        return $user->hasAnyPermission($permissions);
    }
}

if (!function_exists('hasAllPermissions')) {
    /**
     * Check if the current user has all of the specified permissions
     *
     * @param array $permissions
     * @return bool
     */
    function hasAllPermissions(array $permissions): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        return $user->hasAllPermissions($permissions);
    }
}

if (!function_exists('hasRole')) {
    /**
     * Check if the current user has the specified role
     *
     * @param string $role
     * @return bool
     */
    function hasRole(string $role): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        return $user->hasRole($role);
    }
}

if (!function_exists('hasAnyRole')) {
    /**
     * Check if the current user has any of the specified roles
     *
     * @param array $roles
     * @return bool
     */
    function hasAnyRole(array $roles): bool
    {
        $user = Auth::user();

        if (!$user) {
            return false;
        }

        return $user->hasAnyRole($roles);
    }
}

if (!function_exists('authorizePermission')) {
    /**
     * Authorize permission or throw exception
     *
     * @param string $permission
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    function authorizePermission(string $permission): void
    {
        if (!hasPermission($permission)) {
            abort(403, "You don't have permission: {$permission}");
        }
    }
}

if (!function_exists('debugUserPermissions')) {
    /**
     * Debug function to see all user permissions and roles
     *
     * @return array
     */
    function debugUserPermissions(): array
    {
        $user = Auth::user();

        if (!$user) {
            return ['error' => 'No authenticated user'];
        }

        $rolePermissions = [];
        foreach ($user->roles as $role) {
            $rolePermissions[$role->name] = $role->permissions->pluck('name')->toArray();
        }

        return [
            'user_id' => $user->id,
            'user_email' => $user->email ?? 'N/A',
            'roles' => $user->roles->pluck('name')->toArray(),
            'role_permissions' => $rolePermissions,
            'all_permissions_via_roles' => $user->getPermissionsViaRoles()->pluck('name')->toArray(),
        ];
    }
}
