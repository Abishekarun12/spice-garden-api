<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Franchise;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seeds one demo login per role (all password: "password") plus the
     * three franchises, each headed by an Admin. Run after RoleSeeder so
     * assignRole() below has roles to attach.
     */
    public function run(): void
    {
        // ── Super Admin ──────────────────────────────────────────────────────
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@spicegarden.com'],
            [
                'name'     => 'Super Admin',
                'password' => Hash::make('password'),
                'role'     => User::ROLE_SUPER_ADMIN,
                'status'   => 'active',
            ]
        );
        $superAdmin->syncRoles(User::ROLE_SUPER_ADMIN);

        // ── Franchises, each headed by an Admin ─────────────────────────────
        $franchiseSeeds = [
            ['name' => 'Spice Garden - Anna Nagar', 'city' => 'Chennai',    'admin_email' => 'admin@spicegarden.com',            'admin_name' => 'Anna Nagar Admin'],
            ['name' => 'Spice Garden - Adyar',      'city' => 'Chennai',    'admin_email' => 'adyar.admin@spicegarden.com',      'admin_name' => 'Adyar Admin'],
            ['name' => 'Spice Garden - Coimbatore', 'city' => 'Coimbatore', 'admin_email' => 'coimbatore.admin@spicegarden.com', 'admin_name' => 'Coimbatore Admin'],
        ];

        $primaryFranchise = null;

        foreach ($franchiseSeeds as $seed) {
            $admin = User::updateOrCreate(
                ['email' => $seed['admin_email']],
                [
                    'name'     => $seed['admin_name'],
                    'password' => Hash::make('password'),
                    'role'     => User::ROLE_ADMIN,
                    'status'   => 'active',
                ]
            );
            $admin->syncRoles(User::ROLE_ADMIN);

            $franchise = Franchise::updateOrCreate(
                ['name' => $seed['name']],
                ['city' => $seed['city'], 'manager_id' => $admin->id, 'status' => 'active']
            );
            $admin->update(['franchise_id' => $franchise->id]);

            $primaryFranchise ??= $franchise;
        }

        // ── Manager (Anna Nagar) ─────────────────────────────────────────────
        $manager = User::updateOrCreate(
            ['email' => 'manager@spicegarden.com'],
            [
                'name'         => 'Branch Manager',
                'password'     => Hash::make('password'),
                'role'         => User::ROLE_MANAGER,
                'franchise_id' => $primaryFranchise->id,
                'status'       => 'active',
            ]
        );
        $manager->syncRoles(User::ROLE_MANAGER);

        // ── Employee (Anna Nagar), with a matching Employee profile ─────────
        $employeeUser = User::updateOrCreate(
            ['email' => 'employee@spicegarden.com'],
            [
                'name'         => 'Staff Employee',
                'password'     => Hash::make('password'),
                'role'         => User::ROLE_EMPLOYEE,
                'franchise_id' => $primaryFranchise->id,
                'status'       => 'active',
            ]
        );
        $employeeUser->syncRoles(User::ROLE_EMPLOYEE);

        Employee::updateOrCreate(
            ['user_id' => $employeeUser->id],
            [
                'franchise_id' => $primaryFranchise->id,
                'designation'  => 'Staff',
                'salary'       => 15000,
                'joined_date'  => now()->toDateString(),
                'status'       => 'active',
            ]
        );
    }
}
