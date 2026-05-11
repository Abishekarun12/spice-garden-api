<?php

namespace Database\Seeders;

use App\Models\Franchise;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    // database/seeders/DatabaseSeeder.php
    public function run()
    {
        // Create Super Admin
        $admin = User::create([
            'name'     => 'Admin User',
            'email'    => 'admin@spicegarden.com',
            'password' => Hash::make('password'),
            'role'     => 'super_admin',
            'status'   => 'active',
        ]);

        // Create Franchises
        $franchises = [
            ['name' => 'Spice Garden - Anna Nagar', 'city' => 'Chennai'],
            ['name' => 'Spice Garden - Adyar',      'city' => 'Chennai'],
            ['name' => 'Spice Garden - Coimbatore', 'city' => 'Coimbatore'],
        ];

        foreach ($franchises as $f) {
            $manager = User::create([
                'name'     => 'Manager ' . $f['city'],
                'email'    => strtolower(str_replace(' ', '.', $f['name'])) . '@spicegarden.com',
                'password' => Hash::make('password'),
                'role'     => 'franchise_manager',
                'status'   => 'active',
            ]);

            $franchise = Franchise::create([...$f, 'manager_id' => $manager->id, 'status' => 'active']);
            $manager->update(['franchise_id' => $franchise->id]);
        }
    }
}
