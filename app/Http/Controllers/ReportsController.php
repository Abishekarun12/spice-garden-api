<?php

namespace App\Http\Controllers;

use App\Exports\ProfitLossExport;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Franchise;
use App\Models\InventoryItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

// app/Http/Controllers/Api/ReportsController.php
class ReportsController extends Controller
{
    public function profitLoss(Request $request)
    {
        [$month, $year, $franchises] = $this->buildProfitLossReport($request);

        return response()->json(['period' => "$month/$year", 'franchises' => $franchises]);
    }

    public function inventoryReport(Request $request)
    {
        $user  = auth()->user();
        $query = InventoryItem::with('franchise');

        if (!$user->isSuperAdmin()) {
            $query->where('franchise_id', $user->franchise_id);
        }
        if ($request->filled('franchise_id')) {
            $query->where('franchise_id', $request->franchise_id);
        }
        if ($request->boolean('low_stock')) {
            $query->whereRaw('current_stock < min_stock_level');
        }

        $items = $query->get()->map(fn ($item) => [
            ...$item->toArray(),
            'is_low_stock'  => $item->current_stock < $item->min_stock_level,
            'total_value'   => round($item->current_stock * $item->unit_cost, 2),
        ]);

        return response()->json([
            'items'           => $items,
            'total_items'     => $items->count(),
            'low_stock_count' => $items->where('is_low_stock', true)->count(),
            'total_value'     => round($items->sum('total_value'), 2),
        ]);
    }

    public function attendanceReport(Request $request)
    {
        $user  = auth()->user();
        $month = $request->month ?? now()->month;
        $year  = $request->year ?? now()->year;

        $employees = Employee::with('user')
            ->when(!$user->isSuperAdmin(), fn ($q) => $q->where('franchise_id', $user->franchise_id))
            ->when($request->filled('franchise_id'), fn ($q) => $q->where('franchise_id', $request->franchise_id))
            ->get();

        $report = $employees->map(function ($employee) use ($month, $year) {
            $records = Attendance::where('employee_id', $employee->id)
                ->whereMonth('date', $month)->whereYear('date', $year)->get();

            return [
                'employee_id' => $employee->id,
                'employee'    => $employee->user->name,
                'present'     => $records->where('status', 'present')->count(),
                'absent'      => $records->where('status', 'absent')->count(),
                'half_days'   => $records->where('status', 'half_day')->count(),
                'on_leave'    => $records->where('status', 'on_leave')->count(),
                'total_days'  => $records->count(),
            ];
        });

        return response()->json(['period' => "$month/$year", 'employees' => $report]);
    }

    public function salaryReport($month, $year)
    {
        $user = auth()->user();
        $query = Employee::with(['user', 'franchise'])
            ->with(['salaryDisbursements' => fn($q) => $q->where('month', $month)->where('year', $year)]);

        if (!$user->isSuperAdmin()) {
            $query->where('franchise_id', $user->franchise_id);
        }

        return response()->json($query->get()->map(function ($emp) {
            $disb = $emp->salaryDisbursements->first();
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

    public function exportExcel(Request $request)
    {
        [$month, $year, $franchises] = $this->buildProfitLossReport($request);

        return Excel::download(
            new ProfitLossExport($franchises),
            "profit-loss-{$month}-{$year}.xlsx"
        );
    }

    public function exportPdf(Request $request)
    {
        [$month, $year, $franchises] = $this->buildProfitLossReport($request);

        $pdf = Pdf::loadView('reports.profit-loss-pdf', [
            'period'     => "$month/$year",
            'franchises' => $franchises,
        ]);

        return $pdf->download("profit-loss-{$month}-{$year}.pdf");
    }

    /**
     * Build the profit & loss dataset shared by the JSON endpoint and both
     * export formats, scoped to the authenticated user's franchise access.
     *
     * @return array{0: int|string, 1: int|string, 2: Collection}
     */
    protected function buildProfitLossReport(Request $request): array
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
            $salaries = $f->employees()->with(['salaryDisbursements' => fn($q) => $q->where('month', $month)->where('year', $year)])->get()->sum(fn($e) => $e->salaryDisbursements->sum('net_salary'));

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

        return [$month, $year, $franchises];
    }
}
