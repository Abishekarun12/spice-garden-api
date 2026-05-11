<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'franchise_id',
        'name',
        'category',
        'current_stock',
        'min_stock_level',
        'unit',
        'unit_cost',
        'last_updated',
    ];

    protected $casts = [
        'current_stock'  => 'decimal:3',
        'min_stock_level' => 'decimal:3',
        'unit_cost'      => 'decimal:2',
        'last_updated'   => 'date',
    ];

    const CATEGORIES = [
        'Protein',
        'Vegetable',
        'Grain',
        'Spice',
        'Dairy',
        'Oil',
        'Beverage',
        'Packaging',
        'Other',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────
    public function franchise()
    {
        return $this->belongsTo(Franchise::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    // ── Computed ──────────────────────────────────────────────────────────────
    public function getIsLowStockAttribute(): bool
    {
        return $this->current_stock < $this->min_stock_level;
    }

    public function getTotalValueAttribute(): float
    {
        return round($this->current_stock * $this->unit_cost, 2);
    }

    public function getStockPercentAttribute(): int
    {
        $max = $this->min_stock_level * 3;
        if ($max <= 0) return 100;
        return min(100, (int) round(($this->current_stock / $max) * 100));
    }

    // ── Scopes ────────────────────────────────────────────────────────────────
    public function scopeLowStock($query)
    {
        return $query->whereRaw('current_stock < min_stock_level');
    }

    public function scopeByFranchise($query, $franchiseId)
    {
        return $query->where('franchise_id', $franchiseId);
    }
}
