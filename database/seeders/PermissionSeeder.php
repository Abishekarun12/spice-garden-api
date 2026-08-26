<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Every permission the API enforces, grouped by module. Keep this in
     * sync with the `permission:...` middleware used in routes/api.php.
     */
    public const PERMISSIONS = [
        'franchises.view', 'franchises.create', 'franchises.update', 'franchises.delete',
        'employees.view', 'employees.create', 'employees.update', 'employees.delete',
        'inventory.view', 'inventory.create', 'inventory.update', 'inventory.delete',
        'expenses.view', 'expenses.create', 'expenses.update', 'expenses.delete', 'expenses.approve',
        'attendance.view', 'attendance.mark',
        'reports.view', 'reports.export',
    ];

    public function run(): void
    {
        // Spatie caches permission lookups; without resetting it here a
        // seeder re-run in the same request/process can miss permissions
        // created moments earlier.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
    }
}
