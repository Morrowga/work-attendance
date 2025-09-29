<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\System\AttendanceController;
use App\Http\Controllers\System\EmployeeAttendanceController;

Route::middleware('auth')->group(function () {
    Route::get('/attendances', [AttendanceController::class, 'index'])->name('attendances.index');

    Route::get('/attendances/csv', [AttendanceController::class, 'csv'])->name('attendances.csv');

    Route::post('/attendances/manual', [AttendanceController::class, 'attendanceManual'])->name('attendances.manual');

    Route::get('/leave-requests', [AttendanceController::class, 'leaveRequests'])->name('attendances.leave-requests');

    Route::post('/leave-requests/{leaveRequest}/update-status', [AttendanceController::class, 'approveOrReject'])->name('attendances.leave-requests.status');

    Route::get('/employee-attendance', [EmployeeAttendanceController::class, 'index'])->name('employee-attendances.index');

    Route::get('/employee-attendance/history', [EmployeeAttendanceController::class, 'history'])->name('employee-attendances.history');

    // Current status
    Route::get('/employee-attendance/status', [EmployeeAttendanceController::class, 'status'])->name('employee-attendances.status');

    // Generic action endpoint (used by the Vue component)
    Route::post('/employee-attendance/action', [EmployeeAttendanceController::class, 'action'])->name('employee-attendances.action');

    // Specific action endpoints (optional - if you want direct endpoints)
    Route::post('/employee-attendance/clock-in', [EmployeeAttendanceController::class, 'clockIn'])->name('employee-attendances.clock-in');
    Route::post('/employee-attendance/clock-out', [EmployeeAttendanceController::class, 'clockOut'])->name('employee-attendances.clock-out');
    Route::post('/employee-attendance/start-break', [EmployeeAttendanceController::class, 'startBreak'])->name('employee-attendances.start-break');
    Route::post('/employee-attendance/end-break', [EmployeeAttendanceController::class, 'endBreak'])->name('employee-attendances.end-break');
    Route::post('/employee-attendance/history', [EmployeeAttendanceController::class, 'history'])->name('employee-attendances.history');

    // Break records for specific attendance
    Route::get('/employee-attendance/{attendanceId}/breaks', [EmployeeAttendanceController::class, 'breakRecords'])->name('employee-attendances.breaks');
    Route::post('/employee-attendance/leave-request', [EmployeeAttendanceController::class, 'leaveRequest'])->name('employee-attendances.leave-request');
    Route::get('/employee-attendance/leave-requests', [EmployeeAttendanceController::class, 'leaveRequests'])->name('employee-attendances.leave-request');
});
