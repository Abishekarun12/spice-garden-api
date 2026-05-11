<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryDisbursement extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'franchise_id',
        'base_salary',
        'bonus',
        'deductions',
        'net_salary',
        'month',
        'year',
        'status',
        'paid_on',
        'payment_mode',
        'notes',
    ];

    protected $casts = [
        'base_salary' => 'decimal:2',
        'bonus'       => 'decimal:2',
        'deductions'  => 'decimal:2',
        'net_salary'  => 'decimal:2',
        'paid_on'     => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function franchise()
    {
        return $this->belongsTo(Franchise::class);
    }

    // Automatically calculate net salary
    public static function boot()
    {
        parent::boot();
        static::saving(function ($model) {
            $model->net_salary = $model->base_salary + $model->bonus - $model->deductions;
        });
    }

    public function scopeForPeriod($query, $month, $year)
    {
        return $query->where('month', $month)->where('year', $year);
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }
}
