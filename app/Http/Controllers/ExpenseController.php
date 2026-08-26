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

    public function show($id)
    {
        $user     = auth()->user();
        $expense  = Expense::with(['franchise', 'createdBy', 'approvedBy'])->findOrFail($id);

        if (!$user->isSuperAdmin() && $expense->franchise_id != $user->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($expense);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'franchise_id'  => 'required|exists:franchises,id',
            'category'      => 'required|string',
            'description'   => 'required|string',
            'amount'        => 'required|numeric|min:0',
            'expense_date'  => 'required|date',
            'receipt'       => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        // Non-super-admins can only log expenses against their own franchise.
        if (!$user->isSuperAdmin()) {
            $data['franchise_id'] = $user->franchise_id;
        }

        if ($request->hasFile('receipt')) {
            $data['receipt_path'] = $request->file('receipt')->store('receipts', 'public');
        }

        $data['created_by'] = auth()->id();
        $data['status']     = 'pending';

        $expense = Expense::create($data);
        return response()->json($expense, 201);
    }

    public function update(Request $request, $id)
    {
        $user    = auth()->user();
        $expense = Expense::findOrFail($id);

        if (!$user->isSuperAdmin() && $expense->franchise_id != $user->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'category'      => 'sometimes|required|string',
            'description'   => 'sometimes|required|string',
            'amount'        => 'sometimes|required|numeric|min:0',
            'expense_date'  => 'sometimes|required|date',
            'receipt'       => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($request->hasFile('receipt')) {
            $data['receipt_path'] = $request->file('receipt')->store('receipts', 'public');
        }

        $expense->update($data);

        return response()->json(['message' => 'Expense updated successfully', 'expense' => $expense->fresh()]);
    }

    public function destroy($id)
    {
        $user    = auth()->user();
        $expense = Expense::findOrFail($id);

        if (!$user->isSuperAdmin() && $expense->franchise_id != $user->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $expense->delete();

        return response()->json(['message' => 'Expense deleted successfully']);
    }

    public function approve($id)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin() && !$user->isAdmin()) {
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
