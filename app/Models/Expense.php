<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'franchise_id',
        'category',
        'description',
        'amount',
        'expense_date',
        'created_by',
        'approved_by',
        'status',
        'receipt_path',
        'rejection_reason',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'expense_date' => 'date',
    ];

    const CATEGORIES = [
        'Ingredients',
        'Salary',
        'Utilities',
        'Maintenance',
        'Marketing',
        'Rent',
        'Equipment',
        'Miscellaneous',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────
    public function franchise()
    {
        return $this->belongsTo(Franchise::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // ── Scopes ────────────────────────────────────────────────────────────────
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeForMonth($query, $month, $year)
    {
        return $query->whereMonth('expense_date', $month)
            ->whereYear('expense_date', $year);
    }

    public function scopeByFranchise($query, $franchiseId)
    {
        return $query->where('franchise_id', $franchiseId);
    }

    // ── Accessors ─────────────────────────────────────────────────────────────
    public function getReceiptUrlAttribute(): ?string
    {
        return $this->receipt_path
            ? asset('storage/' . $this->receipt_path)
            : null;
    }

    public function getIsPendingAttribute(): bool
    {
        return $this->status === 'pending';
    }
}
