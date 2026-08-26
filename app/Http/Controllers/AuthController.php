<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // ── POST /api/login ───────────────────────────────────────────────────────
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string|min:6',
        ]);
        // dd($request->all());
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'message' => 'Your account has been deactivated. Contact admin.',
            ], 403);
        }

        // Revoke previous tokens for this device
        $user->tokens()->where('name', 'api_token')->delete();

        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json([
            'message'      => 'Login successful',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => $this->formatUser($user),
        ]);
    }

    // ── POST /api/logout ──────────────────────────────────────────────────────
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    // ── GET /api/me ───────────────────────────────────────────────────────────
    public function me(Request $request)
    {
        $user = $request->user()->load(['franchise', 'employee.franchise']);

        return response()->json([
            'user' => $this->formatUser($user),
        ]);
    }

    // ── GET /api/users (super admin only — e.g. picking a franchise manager) ──
    public function index(Request $request)
    {
        $data = $request->validate([
            'role' => ['nullable', Rule::in(User::ROLES)],
        ]);

        $users = User::query()
            ->when($data['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'franchise_id', 'status']);

        return response()->json($users);
    }

    // ── POST /api/register (super admin creates users) ─────────────────────
    public function register(Request $request)
    {
        // Only super admin can create users
        if (! $request->user()->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'password'     => 'required|string|min:8|confirmed',
            'role'         => ['required', Rule::in(User::ROLES)],
            'franchise_id' => 'nullable|exists:franchises,id',
            'phone'        => 'nullable|string|max:20',
        ]);

        $user = User::create([
            'name'         => $data['name'],
            'email'        => $data['email'],
            'password'     => Hash::make($data['password']),
            'role'         => $data['role'],
            'franchise_id' => $data['franchise_id'] ?? null,
            'phone'        => $data['phone'] ?? null,
            'status'       => 'active',
        ]);
        $user->syncRoles($data['role']);

        // If employee role, create employee profile
        if ($data['role'] === User::ROLE_EMPLOYEE && isset($data['franchise_id'])) {
            Employee::create([
                'user_id'      => $user->id,
                'franchise_id' => $data['franchise_id'],
                'designation'  => $request->designation ?? 'Staff',
                'salary'       => $request->salary ?? 0,
                'joined_date'  => now()->toDateString(),
                'status'       => 'active',
            ]);
        }

        return response()->json([
            'message' => 'User created successfully',
            'user'    => $this->formatUser($user),
        ], 201);
    }

    // ── POST /api/change-password ─────────────────────────────────────────────
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 422);
        }

        $user->update(['password' => Hash::make($request->password)]);

        // Revoke all tokens to force re-login
        $user->tokens()->delete();

        return response()->json(['message' => 'Password changed. Please log in again.']);
    }

    // ── PUT /api/profile ──────────────────────────────────────────────────────
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name'  => 'sometimes|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
        ]);

        $user->update($data);

        return response()->json([
            'message' => 'Profile updated',
            'user'    => $this->formatUser($user->fresh()),
        ]);
    }

    // ── Helper ────────────────────────────────────────────────────────────────
    private function formatUser(User $user): array
    {
        return [
            'id'           => $user->id,
            'name'         => $user->name,
            'email'        => $user->email,
            'role'         => $user->role,
            'permissions'  => $user->getAllPermissions()->pluck('name'),
            'phone'        => $user->phone,
            'status'       => $user->status,
            'franchise_id' => $user->franchise_id,
            'franchise'    => $user->franchise ? [
                'id'   => $user->franchise->id,
                'name' => $user->franchise->name,
                'city' => $user->franchise->city,
            ] : null,
            'employee_id'  => $user->employee?->id,
        ];
    }
}
