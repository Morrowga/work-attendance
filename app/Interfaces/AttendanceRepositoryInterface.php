<?php

namespace App\Interfaces;

use Illuminate\Http\Request;
use App\Models\System\LeaveRequest;

interface AttendanceRepositoryInterface
{
    public function index(Request $request);

    public function attendanceManual(Request $request);

    public function leaveRequests();

    public function approveOrReject($status, $reason = null,LeaveRequest $leaveRequest);

    public function csv(Request $request);
}
