<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Permissions granted to each of the app's four roles. Super Admin gets
     * every permission in PermissionSeeder::PERMISSIONS; the others get an
     * explicit subset matching what their controllers already scope them to.
     */
    public const ROLE_PERMISSIONS = [
        User::ROLE_SUPER_ADMIN => ['*'],

        // Runs one franchise: full control over its people, stock, spend,
        // attendance and reporting, but can't create/edit/delete franchises
        // themselves — that stays a Super Admin capability.
        User::ROLE_ADMIN => [
            'franchises.view',
            'employees.view', 'employees.create', 'employees.update', 'employees.delete',
            'inventory.view', 'inventory.create', 'inventory.update', 'inventory.delete',
            'expenses.view', 'expenses.create', 'expenses.update', 'expenses.delete', 'expenses.approve',
            'attendance.view', 'attendance.mark',
            'reports.view', 'reports.export',
        ],

        // Day-to-day floor operations: can see staff and stock, log
        // expenses and attendance, but not approve spend or edit records.
        User::ROLE_MANAGER => [
            'franchises.view',
            'employees.view',
            'inventory.view', 'inventory.update',
            'expenses.view', 'expenses.create',
            'attendance.view', 'attendance.mark',
            'reports.view',
        ],

        // Self-service only: can mark and view their own attendance.
        User::ROLE_EMPLOYEE => [
            'attendance.view', 'attendance.mark',
        ],
    ];

    public function run(): void
    {
        $this->call(PermissionSeeder::class);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLE_PERMISSIONS as $roleName => $permissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

            $role->syncPermissions(
                $permissions === ['*'] ? PermissionSeeder::PERMISSIONS : $permissions
            );
        }
    }
}
