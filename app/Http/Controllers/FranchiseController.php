<?php

namespace App\Http\Controllers;

use App\Models\Franchise;
use Illuminate\Http\Request;

// app/Http/Controllers/Api/FranchiseController.php
class FranchiseController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $query = Franchise::with(['manager', 'employees']);

        // Franchise managers only see their own franchise
        if ($user->isFranchiseManager() || $user->isManager()) {
            $query->where('id', $user->franchise_id);
        }

        return response()->json($query->get()->map(function ($f) {
            return [
                'id'               => $f->id,
                'name'             => $f->name,
                'city'             => $f->city,
                'manager'          => $f->manager?->name,
                'status'           => $f->status,
                'monthly_revenue'  => $f->monthly_revenue,
                'monthly_expenses' => $f->monthly_expenses,
                'net_profit'       => $f->monthly_revenue - $f->monthly_expenses,
                'employee_count'   => $f->employees->count(),
            ];
        }));
    }

    public function store(Request $request)
    {
        $this->authorize('super_admin');

        $data = $request->validate([
            'name'       => 'required|string|max:255',
            'city'       => 'required|string',
            'address'    => 'nullable|string',
            'phone'      => 'nullable|string',
            'manager_id' => 'nullable|exists:users,id',
        ]);

        $franchise = Franchise::create($data);
        return response()->json($franchise, 201);
    }

    public function dashboard($id)
    {
        $franchise = Franchise::findOrFail($id);

        return response()->json([
            'franchise'        => $franchise,
            'monthly_revenue'  => $franchise->monthly_revenue,
            'monthly_expenses' => $franchise->monthly_expenses,
            'net_profit'       => $franchise->monthly_revenue - $franchise->monthly_expenses,
            'low_stock_items'  => $franchise->inventory()
                ->whereRaw('current_stock < min_stock_level')->get(),
            'pending_expenses' => $franchise->expenses()
                ->where('status', 'pending')->count(),
            'staff_count'      => $franchise->employees()->where('status', 'active')->count(),
            'today_attendance' => $franchise->attendance()
                ->where('date', today())
                ->where('status', 'present')->count(),
        ]);
    }
}
