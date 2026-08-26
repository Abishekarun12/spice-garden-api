<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * The four roles the application supports. This is the single source of
     * truth for the `role` column's allowed values and doubles as the list
     * of Spatie role names seeded by RoleSeeder.
     */
    public const ROLE_SUPER_ADMIN = 'Super Admin';
    public const ROLE_ADMIN       = 'Admin';
    public const ROLE_MANAGER     = 'Manager';
    public const ROLE_EMPLOYEE    = 'Employee';

    public const ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_ADMIN,
        self::ROLE_MANAGER,
        self::ROLE_EMPLOYEE,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'franchise_id',
        'role',
        'phone',
        'status',
        'profile_photo',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────
    public function franchise()
    {
        return $this->belongsTo(Franchise::class);
    }

    public function employee()
    {
        return $this->hasOne(Employee::class);
    }

    public function createdExpenses()
    {
        return $this->hasMany(Expense::class, 'created_by');
    }

    public function approvedExpenses()
    {
        return $this->hasMany(Expense::class, 'approved_by');
    }

    // ── Role Helpers ─────────────────────────────────────────────────────────
    // These read the plain `role` column (fast, no join) and are what the
    // rest of the app uses for franchise-scoping decisions. Fine-grained
    // capability checks (e.g. "can this user approve expenses?") should use
    // the Spatie permission system instead — see $user->can('expenses.approve').
    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function isEmployee(): bool
    {
        return $this->role === self::ROLE_EMPLOYEE;
    }

    public function canManageFranchise(int $franchiseId): bool
    {
        if ($this->isSuperAdmin()) return true;
        return $this->franchise_id === $franchiseId;
    }

    // ── Scopes ────────────────────────────────────────────────────────────────
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByFranchise($query, $franchiseId)
    {
        return $query->where('franchise_id', $franchiseId);
    }
}
