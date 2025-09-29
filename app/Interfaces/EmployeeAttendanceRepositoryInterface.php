<?php

namespace App\Interfaces;

use Illuminate\Http\Request;

interface EmployeeAttendanceRepositoryInterface
{
    /**
     * Get attendance dashboard data
     */
    public function index();

    /**
     * Clock in functionality
     */
    public function clockIn();

    /**
     * Start break functionality
     */
    public function startBreak();

    /**
     * End break (resume work) functionality
     */
    public function endBreak();

    /**
     * Clock out functionality
     */
    public function clockOut(Request $request);

    /**
     * Submit leave request
     */
    public function submitLeaveRequest($type, $leaveStart, $leaveEnd, $leaveStartHour, $leaveEndHour, $reason, $description);

    /**
     * Get current user's attendance status
     */
    public function getCurrentStatus();

    /**
     * Get attendance history
     */
    public function getAttendanceHistory($startDate = null, $endDate = null, $limit = 30);

    /**
    * Get attendance history
    */
    public function leaveRequests();

    /**
     * Get break records for a specific attendance
     */
    public function getBreakRecords($attendanceId);
}
