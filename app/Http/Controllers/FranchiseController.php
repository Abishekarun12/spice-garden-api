<?php

namespace App\Http\Controllers;

use App\Http\Resources\FranchiseResource;
use App\Models\Franchise;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// app/Http/Controllers/Api/FranchiseController.php
class FranchiseController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $query = Franchise::with(['manager', 'employees']);

        if (!$user->isSuperAdmin()) {
            $query->where('id', $user->franchise_id);
        }

        return FranchiseResource::collection($query->get());
    }

    public function store(Request $request)
    {
        // Authorization: route middleware requires 'franchises.create' permission.

        $data = $request->validate([
            'name'       => 'required|string|max:255',
            'city'       => 'required|string',
            'address'    => 'nullable|string',
            'phone'      => 'nullable|string',
            'manager_id' => ['nullable', Rule::exists('users', 'id')->where('role', User::ROLE_ADMIN)],
        ]);

        $managerId = $data['manager_id'] ?? null;
        unset($data['manager_id']);

        $franchise = Franchise::create($data);

        if ($managerId) {
            $this->assignManager($franchise, $managerId);
        }

        return response()->json($franchise->fresh('manager'), 201);
    }

    public function show($id)
    {
        $user      = auth()->user();
        $franchise = Franchise::with('manager')->withCount('employees')->findOrFail($id);

        if (!$user->isSuperAdmin() && $franchise->id != $user->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Unlike index()'s FranchiseResource (a display-only summary), this
        // returns every raw column — the edit form needs address/phone/
        // manager_id/opening_date/notes, none of which the summary exposes.
        return response()->json($franchise);
    }

    public function update(Request $request, $id)
    {
        // Authorization: route middleware requires 'franchises.update' permission.

        $franchise = Franchise::findOrFail($id);

        $data = $request->validate([
            'name'         => 'sometimes|required|string|max:255',
            'city'         => 'sometimes|required|string',
            'address'      => 'nullable|string',
            'phone'        => 'nullable|string',
            'manager_id'   => ['sometimes', 'nullable', Rule::exists('users', 'id')->where('role', User::ROLE_ADMIN)],
            'status'       => 'sometimes|required|in:active,inactive',
            'opening_date' => 'nullable|date',
            'notes'        => 'nullable|string',
        ]);

        $managerProvided = array_key_exists('manager_id', $data);
        $managerId = $data['manager_id'] ?? null;
        unset($data['manager_id']);

        $franchise->update($data);

        if ($managerProvided) {
            $this->assignManager($franchise, $managerId);
        }

        return response()->json(['message' => 'Franchise updated successfully', 'franchise' => $franchise->fresh('manager')]);
    }

    /**
     * Point the franchise at a new manager (or unassign with null), keeping
     * two invariants: at most one franchise per Admin, and the manager's own
     * `franchise_id` always matches the franchise they're marked as running
     * (that's what actually scopes their access — see User::canManageFranchise).
     */
    private function assignManager(Franchise $franchise, ?int $managerId): void
    {
        $previousManagerId = $franchise->manager_id;

        if ($previousManagerId && $previousManagerId !== $managerId) {
            User::where('id', $previousManagerId)->update(['franchise_id' => null]);
        }

        $franchise->update(['manager_id' => $managerId]);

        if ($managerId) {
            // An Admin can only run one franchise — moving them here vacates
            // whatever franchise they used to manage.
            Franchise::where('manager_id', $managerId)->where('id', '!=', $franchise->id)->update(['manager_id' => null]);
            User::where('id', $managerId)->update(['franchise_id' => $franchise->id]);
        }
    }

    public function destroy($id)
    {
        // Authorization: route middleware requires 'franchises.delete' permission.

        $franchise = Franchise::findOrFail($id);
        $franchise->delete();

        return response()->json(['message' => 'Franchise deleted successfully']);
    }

    public function dashboard($id)
    {
        $user      = auth()->user();
        $franchise = Franchise::findOrFail($id);

        if (!$user->isSuperAdmin() && $franchise->id != $user->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'franchise'        => $franchise,
            'monthly_revenue'  => $franchise->monthly_revenue,
            'monthly_expenses' => $franchise->monthly_expenses,
            'net_profit'       => $franchise->monthly_revenue - $franchise->monthly_expenses,
            'low_stock_items'  => $franchise->inventoryItems()
                ->whereRaw('current_stock < min_stock_level')->get(),
            'pending_expenses' => $franchise->expenses()
                ->where('status', 'pending')->count(),
            'staff_count'      => $franchise->employees()->where('status', 'active')->count(),
            'today_attendance' => $franchise->attendances()
                ->where('date', today())
                ->where('status', 'present')->count(),
        ]);
    }
}
