<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\Request;

// app/Http/Controllers/Api/AttendanceController.php
class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $query = Attendance::with([
            'employee.user',
            'franchise'
        ]);

        // Role-based filtering
        if ($user->isEmployee()) {
            $query->where('employee_id', $user->employee->id);
        } elseif (!$user->isSuperAdmin()) {
            $query->where('franchise_id', $user->franchise_id);
        }

        // Month / Year filter
        if ($request->filled('month') && $request->filled('year')) {
            $query->whereMonth('date', $request->month)
                ->whereYear('date', $request->year);
        }

        // Employee filter
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        $attendance = $query
            ->orderByDesc('date')
            ->get();

        return response()->json($attendance);
    }

    public function mark(Request $request)
    {
        $data = $request->validate([
            'employee_id'  => 'required|exists:employees,id',
            'date'         => 'required|date',
            'status'       => 'required|in:present,absent,half_day,on_leave',
            'check_in'     => 'nullable|date_format:H:i',
            'check_out'    => 'nullable|date_format:H:i',
        ]);

        $attendance = Attendance::updateOrCreate(
            ['employee_id' => $data['employee_id'], 'date' => $data['date']],
            [...$data, 'franchise_id' => Employee::find($data['employee_id'])->franchise_id]
        );

        return response()->json($attendance);
    }

    public function monthlySummary($employeeId, $month, $year)
    {
        $records = Attendance::where('employee_id', $employeeId)
            ->whereMonth('date', $month)->whereYear('date', $year)->get();

        return response()->json([
            'total_days'  => $records->count(),
            'present'     => $records->where('status', 'present')->count(),
            'absent'      => $records->where('status', 'absent')->count(),
            'half_days'   => $records->where('status', 'half_day')->count(),
            'on_leave'    => $records->where('status', 'on_leave')->count(),
            'records'     => $records,
        ]);
    }
}
