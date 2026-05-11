<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FranchiseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ReportsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
// use App\Http\Controllers\{
//     AuthController,
//     FranchiseController,
//     EmployeeController,
//     InventoryController,
//     ExpenseController,
//     AttendanceController,
//     ReportsController,
//     SalaryController,
//     DailySalesController
// };


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// routes/api.php

// ── Public routes ─────────────────────────────────────────────────────────────
Route::post('/login',  [AuthController::class, 'login']);

// ── Authenticated routes ──────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);

    // ── Franchises ──────────────────────────────────────────────────────────
    Route::apiResource('franchises', FranchiseController::class);
    Route::get('franchises/{id}/dashboard', [FranchiseController::class, 'dashboard']);

    // ── Employees ───────────────────────────────────────────────────────────
    Route::apiResource('employees', EmployeeController::class);
    Route::post('employees/{id}/activate',   [EmployeeController::class, 'activate']);
    Route::post('employees/{id}/deactivate', [EmployeeController::class, 'deactivate']);

    // ── Attendance ──────────────────────────────────────────────────────────
    Route::get('attendance',              [AttendanceController::class, 'index']);
    Route::post('attendance',             [AttendanceController::class, 'mark']);
    Route::get('attendance/{id}/{m}/{y}', [AttendanceController::class, 'monthlySummary']);
    Route::get('attendance/today',        [AttendanceController::class, 'today']);

    // ── Inventory ───────────────────────────────────────────────────────────
    Route::apiResource('inventory', InventoryController::class);
    Route::post('inventory/{id}/stock',   [InventoryController::class, 'updateStock']);
    Route::get('inventory/low-stock',     [InventoryController::class, 'lowStock']);
    Route::get('inventory/{id}/history',  [InventoryController::class, 'stockHistory']);

    // ── Expenses ────────────────────────────────────────────────────────────
    Route::apiResource('expenses', ExpenseController::class);
    Route::post('expenses/{id}/approve', [ExpenseController::class, 'approve']);
    Route::post('expenses/{id}/reject',  [ExpenseController::class, 'reject']);

    // ── Salary ──────────────────────────────────────────────────────────────
    Route::get('salaries',              [SalaryController::class, 'index']);
    Route::post('salaries/disburse',    [SalaryController::class, 'disburse']);
    Route::post('salaries/bulk-pay',    [SalaryController::class, 'bulkPay']);
    Route::get('salaries/report/{m}/{y}', [SalaryController::class, 'report']);

    // ── Daily Sales ─────────────────────────────────────────────────────────
    Route::apiResource('sales', DailySalesController::class);
    Route::get('sales/summary/monthly', [DailySalesController::class, 'monthlySummary']);

    // ── Reports ─────────────────────────────────────────────────────────────
    Route::prefix('reports')->group(function () {
        Route::get('profit-loss',    [ReportsController::class, 'profitLoss']);
        Route::get('salary/{m}/{y}', [ReportsController::class, 'salaryReport']);
        Route::get('inventory',      [ReportsController::class, 'inventoryReport']);
        Route::get('attendance',     [ReportsController::class, 'attendanceReport']);
        Route::get('export/excel',   [ReportsController::class, 'exportExcel']);
        Route::get('export/pdf',     [ReportsController::class, 'exportPdf']);
    });

    // ── Super Admin only ────────────────────────────────────────────────────
    Route::middleware('role:super_admin')->group(function () {
        Route::get('admin/overview',      [AdminController::class, 'overview']);
        Route::get('admin/network-stats', [AdminController::class, 'networkStats']);
        Route::post('admin/create-user',  [AdminController::class, 'createUser']);
    });
});
