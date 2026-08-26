<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Employee::query()
            ->with(['user', 'franchise'])
            ->when(
                !$user->isSuperAdmin(),
                fn($q) => $q->where('franchise_id', $user->franchise_id)
            );

        if ($request->filled('franchise_id')) {
            $query->where('franchise_id', $request->franchise_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('designation', 'like', "%{$search}%")
                    ->orWhere('aadhar_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('franchise', function ($fq) use ($search) {
                        $fq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $employees = $query
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        $employees->getCollection()->transform(function ($employee) {
            return [
                'id' => $employee->id,
                'user_id' => $employee->user_id,
                'franchise_id' => $employee->franchise_id,
                'franchise_name' => $employee->franchise?->name,
                'name' => $employee->user?->name,
                'email' => $employee->user?->email,
                'phone' => $employee->user?->phone,
                'designation' => $employee->designation,
                'salary' => (float) $employee->salary,
                'joined_date' => optional($employee->joined_date)->format('Y-m-d'),
                'aadhar_number' => $employee->aadhar_number,
                'bank_account' => $employee->bank_account,
                'ifsc_code' => $employee->ifsc_code,
                'status' => $employee->status,
                'attendance_pct' => $employee->month_attendance_percent,
                'created_at' => optional($employee->created_at)?->toDateTimeString(),
            ];
        });

        return response()->json($employees);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:20'],
            'franchise_id' => ['required', 'exists:franchises,id'],
            'designation' => ['required', 'string', 'max:100'],
            'salary' => ['required', 'numeric', 'min:0'],
            'joined_date' => ['required', 'date'],
            'aadhar_number' => ['nullable', 'string', 'max:20'],
            'bank_account' => ['nullable', 'string', 'max:50'],
            'ifsc_code' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', Rule::in(['active', 'on_leave', 'terminated'])],
            'emergency_contact' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
        ]);

        // Non-super-admins can only add employees to their own franchise.
        if (!$user->isSuperAdmin()) {
            $validated['franchise_id'] = $user->franchise_id;
        }

        $employee = DB::transaction(function () use ($validated) {
            $newUser = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'phone' => $validated['phone'] ?? null,
                'franchise_id' => $validated['franchise_id'],
                'role' => User::ROLE_EMPLOYEE,
                'status' => 'active',
            ]);
            $newUser->assignRole(User::ROLE_EMPLOYEE);

            return Employee::create([
                'user_id' => $newUser->id,
                'franchise_id' => $validated['franchise_id'],
                'designation' => $validated['designation'],
                'salary' => $validated['salary'],
                'joined_date' => $validated['joined_date'],
                'aadhar_number' => $validated['aadhar_number'] ?? null,
                'bank_account' => $validated['bank_account'] ?? null,
                'ifsc_code' => $validated['ifsc_code'] ?? null,
                'status' => $validated['status'] ?? 'active',
                'emergency_contact' => $validated['emergency_contact'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);
        });

        $employee->load(['user', 'franchise']);

        return response()->json([
            'message' => 'Employee created successfully',
            'data' => [
                'id' => $employee->id,
                'user_id' => $employee->user_id,
                'franchise_id' => $employee->franchise_id,
                'franchise_name' => $employee->franchise?->name,
                'name' => $employee->user?->name,
                'email' => $employee->user?->email,
                'phone' => $employee->user?->phone,
                'designation' => $employee->designation,
                'salary' => (float) $employee->salary,
                'joined_date' => optional($employee->joined_date)->format('Y-m-d'),
                'status' => $employee->status,
            ]
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $employee = Employee::with(['user', 'franchise', 'attendances', 'salaryDisbursements'])
            ->findOrFail($id);

        $actor = $request->user();
        if (!$actor->isSuperAdmin() && $employee->franchise_id != $actor->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'data' => [
                'id' => $employee->id,
                'user_id' => $employee->user_id,
                'franchise_id' => $employee->franchise_id,
                'franchise_name' => $employee->franchise?->name,
                'name' => $employee->user?->name,
                'email' => $employee->user?->email,
                'phone' => $employee->user?->phone,
                'designation' => $employee->designation,
                'salary' => (float) $employee->salary,
                'joined_date' => optional($employee->joined_date)->format('Y-m-d'),
                'aadhar_number' => $employee->aadhar_number,
                'bank_account' => $employee->bank_account,
                'ifsc_code' => $employee->ifsc_code,
                'status' => $employee->status,
                'attendance_pct' => $employee->month_attendance_percent,
                'emergency_contact' => $employee->emergency_contact,
                'address' => $employee->address,
                'created_at' => optional($employee->created_at)?->toDateTimeString(),
            ]
        ]);
    }

    public function update(Request $request, $id)
    {
        $actor    = $request->user();
        $employee = Employee::with('user')->findOrFail($id);

        if (!$actor->isSuperAdmin() && $employee->franchise_id != $actor->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($employee->user_id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8'],
            'franchise_id' => ['sometimes', 'required', 'exists:franchises,id'],
            'designation' => ['sometimes', 'required', 'string', 'max:100'],
            'salary' => ['sometimes', 'required', 'numeric', 'min:0'],
            'joined_date' => ['sometimes', 'required', 'date'],
            'aadhar_number' => ['nullable', 'string', 'max:20'],
            'bank_account' => ['nullable', 'string', 'max:50'],
            'ifsc_code' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', Rule::in(['active', 'on_leave', 'terminated'])],
            'emergency_contact' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
        ]);

        // Non-super-admins can't move an employee to a different franchise.
        if (!$actor->isSuperAdmin() && array_key_exists('franchise_id', $validated)) {
            $validated['franchise_id'] = $employee->franchise_id;
        }

        DB::transaction(function () use ($employee, $validated) {
            $userData = [];

            if (array_key_exists('name', $validated)) {
                $userData['name'] = $validated['name'];
            }

            if (array_key_exists('email', $validated)) {
                $userData['email'] = $validated['email'];
            }

            if (array_key_exists('phone', $validated)) {
                $userData['phone'] = $validated['phone'];
            }

            if (!empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            if (array_key_exists('franchise_id', $validated)) {
                $userData['franchise_id'] = $validated['franchise_id'];
            }

            if (!empty($userData)) {
                $employee->user->update($userData);
            }

            $employeeData = collect($validated)->only([
                'franchise_id',
                'designation',
                'salary',
                'joined_date',
                'aadhar_number',
                'bank_account',
                'ifsc_code',
                'status',
                'emergency_contact',
                'address',
            ])->toArray();

            if (!empty($employeeData)) {
                $employee->update($employeeData);
            }
        });

        $employee->refresh()->load(['user', 'franchise']);

        return response()->json([
            'message' => 'Employee updated successfully',
            'data' => [
                'id' => $employee->id,
                'user_id' => $employee->user_id,
                'franchise_id' => $employee->franchise_id,
                'franchise_name' => $employee->franchise?->name,
                'name' => $employee->user?->name,
                'email' => $employee->user?->email,
                'phone' => $employee->user?->phone,
                'designation' => $employee->designation,
                'salary' => (float) $employee->salary,
                'joined_date' => optional($employee->joined_date)->format('Y-m-d'),
                'status' => $employee->status,
            ]
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $employee = Employee::with('user')->findOrFail($id);

        $actor = $request->user();
        if (!$actor->isSuperAdmin() && $employee->franchise_id != $actor->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        DB::transaction(function () use ($employee) {
            $employee->delete();
        });

        return response()->json([
            'message' => 'Employee deleted successfully'
        ]);
    }

    public function activate(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);

        $actor = $request->user();
        if (!$actor->isSuperAdmin() && $employee->franchise_id != $actor->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $employee->update([
            'status' => 'active',
        ]);

        return response()->json([
            'message' => 'Employee activated successfully',
            'data' => $employee->fresh(['user', 'franchise']),
        ]);
    }

    public function deactivate(Request $request, $id)
    {
        $employee = Employee::findOrFail($id);

        $actor = $request->user();
        if (!$actor->isSuperAdmin() && $employee->franchise_id != $actor->franchise_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['on_leave', 'terminated'])],
        ]);

        $employee->update([
            'status' => $validated['status'] ?? 'terminated',
        ]);

        return response()->json([
            'message' => 'Employee status updated successfully',
            'data' => $employee->fresh(['user', 'franchise']),
        ]);
    }
}
