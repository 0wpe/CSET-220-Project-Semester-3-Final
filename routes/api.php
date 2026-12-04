
<?php

use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\EmployeeApiController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\LeaveRequestApiController;
use App\Http\Controllers\Api\PayrollApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthApiController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthApiController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return response()->json($request->user());
    });

    // Shared authenticated leave request endpoints
    Route::get('/leave-requests', [LeaveRequestApiController::class, 'index']);
    Route::get('/leave-requests/{leaveRequest}', [LeaveRequestApiController::class, 'show']);

    // Authenticated Employee Routes
    Route::middleware(['role:Employee'])
        ->prefix('employee')
        ->group(function () {
            Route::get('/dashboard', [EmployeeApiController::class, 'dashboard']);

            Route::get('/profile', [EmployeeApiController::class, 'profile']);
            Route::put('/profile', [EmployeeApiController::class, 'updateProfile']);

            Route::get('/time-entry', [EmployeeApiController::class, 'timeEntry']);
            Route::post('/clock-in', [EmployeeApiController::class, 'clockIn']);
            Route::post('/clock-out', [EmployeeApiController::class, 'clockOut']);
            Route::post('/start-break', [EmployeeApiController::class, 'startBreak']);
            Route::post('/end-break', [EmployeeApiController::class, 'endBreak']);
            Route::post('/resume-work', [EmployeeApiController::class, 'resumeWork']);

            Route::get('/my-schedule', [EmployeeApiController::class, 'mySchedule']);
            Route::get('/payslips', [EmployeeApiController::class, 'payslips']);

            Route::get('/leave-requests', [EmployeeApiController::class, 'leaveRequests']);
            Route::post('/leave-requests', [LeaveRequestApiController::class, 'store']);
        });

    // Authenticated Admin Routes
    Route::middleware(['role:Admin'])
        ->prefix('admin')
        ->group(function () {

            // Dashboard
            Route::get('/dashboard', [AdminApiController::class, 'dashboard']);

            // Employee Management
            Route::get('/employees', [AdminApiController::class, 'employees']);
            Route::get('/employees/{id}/details', [AdminApiController::class, 'showEmployeeDetails']);
            Route::post('/employees', [AdminApiController::class, 'store']);
            Route::put('/employees/{id}', [AdminApiController::class, 'update']);
            Route::delete('/employees/{id}', [AdminApiController::class, 'destroy']);
            Route::get('/employees/{id}', [AdminApiController::class, 'profileView']);

            // Admin Profile
            Route::get('/profile', [AdminApiController::class, 'profile']);
            Route::post('/profile', [AdminApiController::class, 'updateProfile']);

            // Attendance
            Route::get('/attendance', [AdminApiController::class, 'attendance']);

            // Payroll API
            Route::get('/payroll', [PayrollApiController::class, 'index']);
            Route::get('/payroll/{id}', [PayrollApiController::class, 'show']);
            Route::post('/payroll/create-monthly', [PayrollApiController::class, 'createMonthlyPayslips']);
            Route::patch('/payroll/{id}/process', [PayrollApiController::class, 'processPayroll']);
            Route::get('/payroll-summary', [PayrollApiController::class, 'payrollSummary']);

            // Schedule Management
            Route::get('/schedule-management', [AdminApiController::class, 'scheduleManagement']);
            Route::post('/schedule-management', [AdminApiController::class, 'storeSchedule']);
            Route::get('/schedules/{schedule}', [AdminApiController::class, 'showSchedule']);
            Route::post('/schedules/{schedule}/shifts', [AdminApiController::class, 'storeShift']);
            Route::get('/shifts/{shift}', [AdminApiController::class, 'showShift']);
            Route::put('/shifts/{shift}', [AdminApiController::class, 'updateShift']);
            Route::delete('/shifts/{shift}', [AdminApiController::class, 'destroyShift']);
            Route::post('/shifts/{shift}/assignments', [AdminApiController::class, 'storeShiftAssignment']);
            Route::delete('/shift-assignments/{assignment}', [AdminApiController::class, 'destroyShiftAssignment']);
            Route::patch('/schedules/{schedule}/draft', [AdminApiController::class, 'saveScheduleDraft']);
            Route::patch('/schedules/{schedule}/publish', [AdminApiController::class, 'publishSchedule']);
            Route::patch('/schedules/{schedule}/reopen', [AdminApiController::class, 'reopenSchedule']);

            // Leave Request Management
            Route::patch('/leave-requests/{leaveRequest}/status', [LeaveRequestApiController::class, 'updateStatus']);

        });

});
