<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailySale extends Model
{
    use HasFactory;

    protected $fillable = [
        'franchise_id',
        'sale_date',
        'cash_sales',
        'upi_sales',
        'card_sales',
        'total_sales',
        'covers_count',
        'recorded_by',
        'notes',
    ];

    protected $casts = [
        'sale_date'   => 'date',
        'cash_sales'  => 'decimal:2',
        'upi_sales'   => 'decimal:2',
        'card_sales'  => 'decimal:2',
        'total_sales' => 'decimal:2',
    ];

    public function franchise()
    {
        return $this->belongsTo(Franchise::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeForMonth($query, $month, $year)
    {
        return $query->whereMonth('sale_date', $month)->whereYear('sale_date', $year);
    }

    public function scopeByFranchise($query, $franchiseId)
    {
        return $query->where('franchise_id', $franchiseId);
    }
}
