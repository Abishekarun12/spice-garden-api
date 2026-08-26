<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The `role` column was a fixed enum('super_admin', 'franchise_manager',
     * 'manager', 'employee'). The application now uses exactly four roles
     * named 'Super Admin', 'Admin', 'Manager', 'Employee' (see
     * App\Models\User::ROLES), so the column is widened to a plain string —
     * doctrine/dbal isn't installed, so this uses a raw statement rather
     * than Schema::table()->change().
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY role VARCHAR(50) NOT NULL");

        // Carry forward any existing rows to the new role names.
        DB::table('users')->where('role', 'super_admin')->update(['role' => 'Super Admin']);
        DB::table('users')->where('role', 'franchise_manager')->update(['role' => 'Admin']);
        DB::table('users')->where('role', 'manager')->update(['role' => 'Manager']);
        DB::table('users')->where('role', 'employee')->update(['role' => 'Employee']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'Super Admin')->update(['role' => 'super_admin']);
        DB::table('users')->where('role', 'Admin')->update(['role' => 'franchise_manager']);
        DB::table('users')->where('role', 'Manager')->update(['role' => 'manager']);
        DB::table('users')->where('role', 'Employee')->update(['role' => 'employee']);

        DB::statement("ALTER TABLE users MODIFY role ENUM('super_admin', 'franchise_manager', 'manager', 'employee') NOT NULL");
    }
};
