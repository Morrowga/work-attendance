<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Interfaces\RoleRepositoryInterface;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleRepository implements RoleRepositoryInterface
{
    public function index()
    {
        try {
             $roles = Role::with(['permissions', 'users'])
            ->withCount('users')
            ->orderBy('name')
            ->get()
            ->map(function ($role) {
                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'guard_name' => $role->guard_name,
                    'permissions' => $role->permissions,
                    'users_count' => $role->users_count,
                    'created_at' => $role->created_at,
                    'updated_at' => $role->updated_at,
                ];
            });

            return [
                'success' => true,
                'data' => $roles,
                'message' => 'Roles retrieved successfully'
            ];

        } catch (\Exception $e) {

            return $e->getMessage();

        }
    }

    public function store(Request $request)
    {
        DB::beginTransaction();

        try {
            // Create the role
            $role = Role::create([
                'name' => $request->name,
                'guard_name' => $request->guard_name ?? 'web'
            ]);

            // Assign permissions if provided
            if ($request->has('permissions') && is_array($request->permissions)) {
                $permissions = Permission::whereIn('id', $request->permissions)->get();
                $role->syncPermissions($permissions);
            }

            DB::commit();

            return [];

        } catch (\Exception $e) {
            DB::rollback();

            return $e->getMessage();

        }
    }

    public function update(Request $request, Role $role)
    {
        DB::beginTransaction();

        try {
            if($role)
            {
                // Update role details
                $role->update([
                    'name' => $request->name ?? $role->name,
                    'guard_name' => $request->guard_name ?? $role->guard_name
                ]);

                // Update permissions if provided
                if ($request->has('permissions')) {
                    if (is_array($request->permissions)) {
                        $permissions = Permission::whereIn('id', $request->permissions)->get();
                        $role->syncPermissions($permissions);
                    } else {
                        // If empty array or null, remove all permissions
                        $role->syncPermissions([]);
                    }
                }

                DB::commit();

                return [];
            }

            return [];

        } catch (\Exception $e) {
            DB::rollback();

            return $e->getMessage();
        }
    }

    public function delete(Role $role)
    {
        DB::beginTransaction();

        try {
            if($role)
            {
                // Check if role is assigned to any users
                $usersCount = $role->users()->count();

                if ($usersCount > 0) {
                    return;
                }

                // Prevent deletion of super admin role
                if ($role->name === 'admin') {
                   return;
                }

                // Remove all permissions from role before deleting
                $role->revokePermissionTo($role->permissions);

                // Delete the role
                $role->delete();

                DB::commit();

                return [];
            }

            return [];

        } catch (\Exception $e) {
            DB::rollback();

            return $e->getMessage();
        }
    }
}
