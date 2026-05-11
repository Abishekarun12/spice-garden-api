<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\Request;

// app/Http/Controllers/Api/ExpenseController.php
class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $user  = auth()->user();
        $query = Expense::with(['franchise', 'createdBy', 'approvedBy']);

        if (!$user->isSuperAdmin()) {
            $query->where('franchise_id', $user->franchise_id);
        }

        if ($request->category) {
            $query->where('category', $request->category);
        }
        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->month) {
            $query->whereMonth('expense_date', $request->month);
        }

        return response()->json($query->orderByDesc('expense_date')->paginate(20));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'franchise_id'  => 'required|exists:franchises,id',
            'category'      => 'required|string',
            'description'   => 'required|string',
            'amount'        => 'required|numeric|min:0',
            'expense_date'  => 'required|date',
            'receipt'       => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($request->hasFile('receipt')) {
            $data['receipt_path'] = $request->file('receipt')->store('receipts', 'public');
        }

        $data['created_by'] = auth()->id();
        $data['status']     = 'pending';

        $expense = Expense::create($data);
        return response()->json($expense, 201);
    }

    public function approve($id)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && !$user->isFranchiseManager()) {
            abort(403, 'Unauthorized');
        }

        $expense = Expense::findOrFail($id);
        $expense->update(['status' => 'approved', 'approved_by' => $user->id]);

        return response()->json(['message' => 'Expense approved', 'expense' => $expense]);
    }

    public function reject(Request $request, $id)
    {
        $expense = Expense::findOrFail($id);
        $expense->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->reason,
        ]);
        return response()->json(['message' => 'Expense rejected']);
    }
}
