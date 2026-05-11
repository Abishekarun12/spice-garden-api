<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Franchise;
use Illuminate\Http\Request;

// app/Http/Controllers/Api/ReportsController.php
class ReportsController extends Controller
{
    public function profitLoss(Request $request)
    {
        $franchiseId = $request->franchise_id;
        $month       = $request->month ?? now()->month;
        $year        = $request->year ?? now()->year;

        $query = Franchise::query();
        if ($franchiseId) $query->where('id', $franchiseId);
        if (!auth()->user()->isSuperAdmin()) {
            $query->where('id', auth()->user()->franchise_id);
        }

        $franchises = $query->get()->map(function ($f) use ($month, $year) {
            $revenue  = $f->dailySales()->whereMonth('sale_date', $month)->whereYear('sale_date', $year)->sum('total_sales');
            $expenses = $f->expenses()->whereMonth('expense_date', $month)->whereYear('expense_date', $year)->where('status', 'approved')->sum('amount');
            $salaries = $f->employees()->with(['disbursements' => fn($q) => $q->where('month', $month)->where('year', $year)])->get()->sum(fn($e) => $e->disbursements->sum('net_salary'));

            return [
                'franchise'    => $f->name,
                'revenue'      => $revenue,
                'expenses'     => $expenses,
                'salaries'     => $salaries,
                'total_costs'  => $expenses + $salaries,
                'gross_profit' => $revenue - $expenses - $salaries,
                'margin_pct'   => $revenue > 0 ? round((($revenue - $expenses - $salaries) / $revenue) * 100, 2) : 0,
            ];
        });

        return response()->json(['period' => "$month/$year", 'franchises' => $franchises]);
    }

    public function salaryReport($month, $year)
    {
        $user = auth()->user();
        $query = Employee::with(['user', 'franchise'])
            ->with(['disbursements' => fn($q) => $q->where('month', $month)->where('year', $year)]);

        if (!$user->isSuperAdmin()) {
            $query->where('franchise_id', $user->franchise_id);
        }

        return response()->json($query->get()->map(function ($emp) {
            $disb = $emp->disbursements->first();
            return [
                'employee'      => $emp->user->name,
                'designation'   => $emp->designation,
                'franchise'     => $emp->franchise->name,
                'base_salary'   => $emp->salary,
                'net_salary'    => $disb?->net_salary ?? $emp->salary,
                'status'        => $disb?->status ?? 'pending',
                'paid_on'       => $disb?->paid_on,
            ];
        }));
    }
}
