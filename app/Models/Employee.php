<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'franchise_id',
        'designation',
        'salary',
        'joined_date',
        'aadhar_number',
        'bank_account',
        'ifsc_code',
        'status',
        'emergency_contact',
        'address',
    ];

    protected $casts = [
        'salary'      => 'decimal:2',
        'joined_date' => 'date',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function franchise()
    {
        return $this->belongsTo(Franchise::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function salaryDisbursements()
    {
        return $this->hasMany(SalaryDisbursement::class);
    }

    // ── Computed Attributes ───────────────────────────────────────────────────
    public function getMonthAttendancePercentAttribute(): float
    {
        $total   = now()->daysInMonth;
        $present = $this->attendances()
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->whereIn('status', ['present', 'half_day'])
            ->count();

        return $total > 0 ? round(($present / $total) * 100, 1) : 0;
    }

    public function getNameAttribute(): string
    {
        return $this->user?->name ?? '';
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
