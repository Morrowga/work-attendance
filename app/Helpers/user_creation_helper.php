<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

if (!function_exists('createStaffUser')) {
    /**
     * Create a new user with staff role from query string parameters
     *
     * @param array|null $queryParams
     * @return array
     * @throws ValidationException
     */
    function createStaffUser(?array $queryParams = null): array
    {
        // Get query parameters from request if not provided
        $params = $queryParams ?? request()->query();

        try {
            // Create the user
            $user = User::create([
                'name' => $params['name'],
                'email' => $params['email'],
                'password' => Hash::make($params['password']),
                'email_verified_at' => now(), // Auto verify email
            ]);

            // Check if staff role exists, create if it doesn't
            $staffRole = Role::firstOrCreate(['name' => 'staff']);

            // Assign staff role to user
            $user->assignRole($staffRole);

            return [
                'success' => true,
                'message' => 'Staff user created successfully',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->getRoleNames()->toArray(),
                ],
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to create user: ' . $e->getMessage(),
                'user' => null,
            ];
        }
    }
}

if (!function_exists('createStaffUserFromRequest')) {
    /**
     * Create a staff user directly from current request query parameters
     *
     * @return array
     */
    function createStaffUserFromRequest(): array
    {
        return createStaffUser();
    }
}

if (!function_exists('createUserWithRole')) {
    /**
     * Create a user with a specific role from query parameters
     *
     * @param string $roleName
     * @param array|null $queryParams
     * @return array
     * @throws ValidationException
     */
    function createUserWithRole(string $roleName, ?array $queryParams = null): array
    {
        // Get query parameters from request if not provided
        $params = $queryParams ?? request()->query();

        // Validate the input parameters
        $validator = Validator::make($params, [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        try {
            // Create the user
            $user = User::create([
                'name' => $params['name'],
                'email' => $params['email'],
                'password' => Hash::make($params['password']),
                'email_verified_at' => now(),
            ]);

            // Check if role exists, create if it doesn't
            $role = Role::firstOrCreate(['name' => $roleName]);

            // Assign role to user
            $user->assignRole($role);

            return [
                'success' => true,
                'message' => "User with {$roleName} role created successfully",
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->getRoleNames()->toArray(),
                ],
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to create user: ' . $e->getMessage(),
                'user' => null,
            ];
        }
    }
}

if (!function_exists('bulkCreateStaffUsers')) {
    /**
     * Create multiple staff users from an array of user data
     *
     * @param array $usersData
     * @return array
     */
    function bulkCreateStaffUsers(array $usersData): array
    {
        $results = [
            'success' => [],
            'failed' => [],
            'total_processed' => count($usersData),
        ];

        foreach ($usersData as $index => $userData) {
            try {
                $result = createStaffUser($userData);

                if ($result['success']) {
                    $results['success'][] = $result;
                } else {
                    $results['failed'][] = [
                        'index' => $index,
                        'data' => $userData,
                        'error' => $result['message'],
                    ];
                }
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'index' => $index,
                    'data' => $userData,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }
}
