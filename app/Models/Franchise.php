<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Franchise extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'city',
        'address',
        'phone',
        'manager_id',
        'status',
        'opening_date',
        'notes',
    ];

    protected $casts = [
        'opening_date' => 'date',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────
    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function inventoryItems()
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    // public function dailySales()
    // {
    //     return $this->hasMany(DailySale::class);
    // }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function salaryDisbursements()
    {
        return $this->hasMany(SalaryDisbursement::class);
    }

    // ── Computed Attributes ───────────────────────────────────────────────────
    // public function getMonthlyRevenueAttribute(): float
    // {
    //     return $this->dailySales()
    //         ->whereMonth('sale_date', now()->month)
    //         ->whereYear('sale_date', now()->year)
    //         ->sum('total_sales');
    // }

    public function getMonthlyExpensesAttribute(): float
    {
        return $this->expenses()
            ->whereMonth('expense_date', now()->month)
            ->whereYear('expense_date', now()->year)
            ->where('status', 'approved')
            ->sum('amount');
    }

    public function getNetProfitAttribute(): float
    {
        return $this->monthly_revenue - $this->monthly_expenses;
    }

    public function getProfitMarginAttribute(): float
    {
        if ($this->monthly_revenue <= 0) return 0;
        return round(($this->net_profit / $this->monthly_revenue) * 100, 2);
    }

    public function getLowStockCountAttribute(): int
    {
        return $this->inventoryItems()
            ->whereRaw('current_stock < min_stock_level')
            ->count();
    }

    public function getPendingExpensesCountAttribute(): int
    {
        return $this->expenses()->where('status', 'pending')->count();
    }

    public function getActiveEmployeesCountAttribute(): int
    {
        return $this->employees()->where('status', 'active')->count();
    }

    // ── Scopes ────────────────────────────────────────────────────────────────
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
