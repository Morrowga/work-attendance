<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            'view-dashboard',
            'edit-settings',
            'view-attendances',
            'edit-attendances',
            'view-employee-attendances',
            'edit-employee-attendances',
            'view-projects',
            'create-projects',
            'edit-projects',
            'delete-projects',
            'view-employees',
            'create-employees',
            'edit-employees',
            'delete-employees',
            'view-schedule',
            'create-schedule',
            'edit-schedule',
            'delete-schedule',
            'view-comparison',
            'view-accountings',
            'create-accounting',
            'view-expenses',
            'edit-expenses',
            'create-expenses',
            'delete-expenses',
            'view-employee-expenses',
            'create-employee-expenses',
            'edit-employee-expenses',
            'view-leaverequests',
            'create-leaverequests',
            'edit-leaverequests',
            'delete-leaverequests',
            'view-overtimerequests',
            'create-overtimerequests',
            'edit-overtimerequests',
            'delete-overtimerequests',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $staffRole = Role::firstOrCreate(['name' => 'staff']);
        $employeeRole = Role::firstOrCreate(['name' => 'employee']);

        // Define permissions for each role
        $adminPermissions = [
            'view-dashboard',
            'edit-settings',
            'view-attendances',
            'edit-attendances',
            'view-projects',
            'create-projects',
            'edit-projects',
            'delete-projects',
            'view-employees',
            'create-employees',
            'edit-employees',
            'delete-employees',
            'view-schedule',
            'create-schedule',
            'edit-schedule',
            'delete-schedule',
            'view-comparison',
            'view-accountings',
            'create-accounting',
            'view-expenses',
            'edit-expenses',
            'create-expenses',
            'delete-expenses',
            'view-leaverequests',
            'create-leaverequests',
            'edit-leaverequests',
            'delete-leaverequests',
            'view-overtimerequests',
            'edit-overtimerequests',
            'delete-overtimerequests',
        ];

        $employeePermissions = [
            'view-employee-attendances',
            'edit-employee-attendances',
            'view-employee-expenses',
            'create-employee-expenses',
            'edit-employee-expenses',
            'view-accountings',
            'view-overtimerequests',
            'create-overtimerequests',
        ];

        // Staff permissions (none initially, but can be added here)
        $staffPermissions = [
            // Add staff-specific permissions here if needed
        ];

        // Assign permissions to roles
        $adminRole->givePermissionTo($adminPermissions);
        $employeeRole->givePermissionTo($employeePermissions);
        $staffRole->givePermissionTo($staffPermissions);

        // Create admin user
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@mail.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // Assign admin role to admin user
        $adminUser->assignRole('admin');

        $this->command->info('Admin user created with email: admin@mail.com and password: password');
        $this->command->info('Roles and permissions configured:');
        $this->command->info('- Admin: All permissions except employee attendance');
        $this->command->info('- Employee: Employee attendance permissions only');
        $this->command->info('- Staff: No permissions initially');
    }
}
