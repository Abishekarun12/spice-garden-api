<?php
// ═══════════════════════════════════════════════════════════════
//  Attendance.php
// ═══════════════════════════════════════════════════════════════
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendance';

    protected $fillable = [
        'employee_id',
        'franchise_id',
        'date',
        'status',
        'check_in',
        'check_out',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function franchise()
    {
        return $this->belongsTo(Franchise::class);
    }

    public function scopeForMonth($query, $month, $year)
    {
        return $query->whereMonth('date', $month)->whereYear('date', $year);
    }

    public function scopePresent($query)
    {
        return $query->whereIn('status', ['present', 'half_day']);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('date', today());
    }
}
