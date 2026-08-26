<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FranchiseController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ReportsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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

    // Only a Super Admin can list/provision accounts of any role (e.g. the
    // franchise manager picker needs the list of Admin-role users).
    Route::get('/users',  [AuthController::class, 'index'])->middleware('role:Super Admin');
    Route::post('/users', [AuthController::class, 'register'])->middleware('role:Super Admin');

    // ── Franchises ──────────────────────────────────────────────────────────
    Route::apiResource('franchises', FranchiseController::class)
        ->middlewareFor(['index', 'show'], 'permission:franchises.view')
        ->middlewareFor('store', 'permission:franchises.create')
        ->middlewareFor('update', 'permission:franchises.update')
        ->middlewareFor('destroy', 'permission:franchises.delete');
    Route::get('franchises/{id}/dashboard', [FranchiseController::class, 'dashboard'])
        ->middleware('permission:franchises.view');

    // ── Employees ───────────────────────────────────────────────────────────
    Route::apiResource('employees', EmployeeController::class)
        ->middlewareFor(['index', 'show'], 'permission:employees.view')
        ->middlewareFor('store', 'permission:employees.create')
        ->middlewareFor('update', 'permission:employees.update')
        ->middlewareFor('destroy', 'permission:employees.delete');
    Route::post('employees/{id}/activate',   [EmployeeController::class, 'activate'])
        ->middleware('permission:employees.update');
    Route::post('employees/{id}/deactivate', [EmployeeController::class, 'deactivate'])
        ->middleware('permission:employees.update');

    // ── Attendance ──────────────────────────────────────────────────────────
    Route::get('attendance',              [AttendanceController::class, 'index'])
        ->middleware('permission:attendance.view');
    Route::post('attendance',             [AttendanceController::class, 'mark'])
        ->middleware('permission:attendance.mark');
    Route::get('attendance/{id}/{m}/{y}', [AttendanceController::class, 'monthlySummary'])
        ->middleware('permission:attendance.view');
    Route::get('attendance/today',        [AttendanceController::class, 'today'])
        ->middleware('permission:attendance.view');

    // ── Inventory ───────────────────────────────────────────────────────────
    // Literal-path routes must be registered before apiResource, otherwise
    // apiResource's GET inventory/{inventory} greedily matches "low-stock"
    // as the {inventory} id and this never gets a chance to run.
    Route::post('inventory/{id}/stock',   [InventoryController::class, 'updateStock'])
        ->middleware('permission:inventory.update');
    Route::get('inventory/low-stock',     [InventoryController::class, 'lowStock'])
        ->middleware('permission:inventory.view');
    Route::get('inventory/{id}/history',  [InventoryController::class, 'stockHistory'])
        ->middleware('permission:inventory.view');
    Route::apiResource('inventory', InventoryController::class)
        ->middlewareFor(['index', 'show'], 'permission:inventory.view')
        ->middlewareFor('store', 'permission:inventory.create')
        ->middlewareFor('update', 'permission:inventory.update')
        ->middlewareFor('destroy', 'permission:inventory.delete');

    // ── Expenses ────────────────────────────────────────────────────────────
    Route::apiResource('expenses', ExpenseController::class)
        ->middlewareFor(['index', 'show'], 'permission:expenses.view')
        ->middlewareFor('store', 'permission:expenses.create')
        ->middlewareFor('update', 'permission:expenses.update')
        ->middlewareFor('destroy', 'permission:expenses.delete');
    Route::post('expenses/{id}/approve', [ExpenseController::class, 'approve'])
        ->middleware('permission:expenses.approve');
    Route::post('expenses/{id}/reject',  [ExpenseController::class, 'reject'])
        ->middleware('permission:expenses.approve');

    // ── Salary ──────────────────────────────────────────────────────────────
    // Route::get('salaries',              [SalaryController::class, 'index']);
    // Route::post('salaries/disburse',    [SalaryController::class, 'disburse']);
    // Route::post('salaries/bulk-pay',    [SalaryController::class, 'bulkPay']);
    // Route::get('salaries/report/{m}/{y}', [SalaryController::class, 'report']);

    // ── Daily Sales ─────────────────────────────────────────────────────────
    // Route::apiResource('sales', DailySalesController::class);
    // Route::get('sales/summary/monthly', [DailySalesController::class, 'monthlySummary']);

    // ── Reports ─────────────────────────────────────────────────────────────
    Route::prefix('reports')->middleware('permission:reports.view')->group(function () {
        Route::get('profit-loss',    [ReportsController::class, 'profitLoss']);
        Route::get('salary/{m}/{y}', [ReportsController::class, 'salaryReport']);
        Route::get('inventory',      [ReportsController::class, 'inventoryReport']);
        Route::get('attendance',     [ReportsController::class, 'attendanceReport']);
        Route::get('export/excel',   [ReportsController::class, 'exportExcel'])
            ->middleware('permission:reports.export');
        Route::get('export/pdf',     [ReportsController::class, 'exportPdf'])
            ->middleware('permission:reports.export');
    });

    // ── Super Admin only ────────────────────────────────────────────────────
    Route::middleware('role:Super Admin')->group(function () {
        // Route::get('admin/overview',      [AdminController::class, 'overview']);
        // Route::get('admin/network-stats', [AdminController::class, 'networkStats']);
    });
});
