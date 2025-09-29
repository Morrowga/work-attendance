<?php

namespace App\Http\Controllers\System;

use Carbon\Carbon;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\System\LeaveRequest;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\System\OverTimeRequest;
use App\Interfaces\EmployeeAttendanceRepositoryInterface;

class EmployeeAttendanceController extends Controller
{
     private EmployeeAttendanceRepositoryInterface $employeeAttendanceRepository;

    public function __construct(EmployeeAttendanceRepositoryInterface $employeeAttendanceRepository)
    {
        $this->employeeAttendanceRepository = $employeeAttendanceRepository;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (!hasPermission('view-employee-attendances')) {
            return redirect()->back()->with('error', 'You have no permission to view employee attendances.');
        }

        $data = $this->employeeAttendanceRepository->index();

        $now = Carbon::now('Asia/Tokyo');
        $today = $now->toDateString();
        $currentTime = $now->format('H:i');

        $activeLeaveRequest = LeaveRequest::where('user_id', Auth::user()->id)
        ->where('status', 'approved')
        ->where(function($query) use ($today, $currentTime) {
            $query->where(function($q) use ($today) {
                // Day leave check
                $q->where('type', 'day')
                ->whereDate('leave_start', '<=', $today)
                ->whereDate('leave_end', '>=', $today);
            })
            ->orWhere(function($q) use ($today, $currentTime) {
                // Hour leave check
                $q->where('type', 'hour')
                ->whereDate('leave_date', $today)
                ->where('leave_start_hour', '<=', $currentTime)
                ->where('leave_end_hour', '>=', $currentTime);
            });
        })
        ->first();

        $currentJSTDateTime = $now->format('Y-m-d H:i:s');

        $activeOvertimeRequests = OverTimeRequest::where('user_id', Auth::user()->id)
            ->where('status', 'approved')
            ->where(function($query) use ($currentJSTDateTime) {
                // Check if current JST time falls within any overtime period
                $query->where('from', '<=', $currentJSTDateTime)
                      ->where('to', '>=', $currentJSTDateTime);
            })
            ->get();

        // Also get upcoming overtime requests (starting within next 4 hours) for context
        $upcomingOvertimeRequests = OverTimeRequest::where('user_id', Auth::user()->id)
            ->where('status', 'approved')
            ->where('from', '>', $currentJSTDateTime)
            ->where('from', '<=', $now->copy()->addHours(4)->format('Y-m-d H:i:s'))
            ->get();

        // Check if user is currently in an active overtime period
        $isInOvertimePeriod = $activeOvertimeRequests->count() > 0;


        return Inertia::render('system/employee-attendances/Index', [
            'currentAttendance' => $data['currentAttendance'],
            'isOnBreak' => $data['isOnBreak'],
            'canClockIn' => $data['canClockIn'],
            'canBreak' => $data['canBreak'],
            'canResume' => $data['canResume'],
            'canClockOut' => $data['canClockOut'],
            'activeLeaveRequest' => $activeLeaveRequest,
            'activeOvertimeRequests' => $activeOvertimeRequests,
            'upcomingOvertimeRequests' => $upcomingOvertimeRequests,
            'isInOvertimePeriod' => $isInOvertimePeriod,
            'currentJSTTime' => $currentJSTDateTime,
        ]);
    }


    public function action(Request $request)
    {
        if (!hasPermission('edit-employee-attendances')) {
            return redirect()->back()->with('error', 'You have no permission to edit employee attendances.');
        }

        $request->validate([
            'action' => 'required|in:clock_in,break,clock_out,leave_temporarily',
            'message' => 'nullable|string'
        ]);

        $action = $request->input('action');
        $message = $request->input('message');
        $result = null;

        // Validate required message for clock_out and clock_in
        if (($action === 'clock_out') && empty($message)) {
            return redirect()->back()->withErrors([
                'message' => $action === 'clock_out'
                    ? 'Work report is required for clock out.'
                    : 'Description is required for clock in.'
            ]);
        }

        switch ($action) {
            case 'clock_in':
                $result = $this->employeeAttendanceRepository->clockIn($message);
                break;

            case 'break':
                // Check if user is currently on break to determine if this is start or end
                $currentStatus = $this->employeeAttendanceRepository->getCurrentStatus();

                if (isset($currentStatus['is_on_break']) && $currentStatus['is_on_break']) {
                    $result = $this->employeeAttendanceRepository->endBreak();
                } else {
                    $result = $this->employeeAttendanceRepository->startBreak();
                }
                break;

            case 'clock_out':
                $result = $this->employeeAttendanceRepository->clockOut($request);
                break;

            case 'leave_temporarily':
                $result = $this->employeeAttendanceRepository->startBreak();
                break;

            default:
                return redirect()->back()->withErrors([
                    'action' => 'Invalid action specified.'
                ]);
        }

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        } else {
            return redirect()->back()->withErrors([
                'action' => $result['message']
            ]);
        }
    }

    /**
     * Get current attendance status
     */
    public function status(): JsonResponse
    {
        $result = $this->employeeAttendanceRepository->getCurrentStatus();

        return response()->json($result);
    }

    /**
     * Get attendance history
     */
    public function history(Request $request)
    {
        if (!hasPermission('view-employee-attendances')) {
            return redirect()->back()->with('error', 'You have no permission to view employee attendance history.');
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $limit = $request->input('limit', 30);

        $result = $this->employeeAttendanceRepository->getAttendanceHistory($startDate, $endDate, $limit);

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return Inertia::render('system/employee-attendances/History', [
            'attendances' => $result['attendances'] ?? []
        ]);
    }

     public function leaveRequests()
    {
        if (!hasPermission('view-employee-attendances')) {
            return redirect()->back()->with('error', 'You have no permission to view employee leave requests.');
        }

        $leave_requests = $this->employeeAttendanceRepository->leaveRequests();

        return Inertia::render('system/employee-attendances/LeaveRequests', [
            "leave_requests" => $leave_requests
        ]);
    }

    /**
     * Get break records for specific attendance
     */
    public function breakRecords(Request $request, $attendanceId): JsonResponse
    {
        $result = $this->employeeAttendanceRepository->getBreakRecords($attendanceId);

        return response()->json($result);
    }

    /**
     * Clock in endpoint
     */
    public function clockIn(Request $request)
    {
        $request->validate([
            'message' => 'nullable|string|max:255'
        ]);

        $result = $this->employeeAttendanceRepository->clockIn();

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        } else {
            return redirect()->back()->withErrors([
                'clock_in' => $result['message']
            ]);
        }
    }

    /**
     * Start break endpoint
     */
    public function startBreak(Request $request)
    {
        $result = $this->employeeAttendanceRepository->startBreak();

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        } else {
            return redirect()->back()->withErrors([
                'break' => $result['message']
            ]);
        }
    }

    /**
     * End break endpoint
     */
    public function endBreak(Request $request)
    {
        $result = $this->employeeAttendanceRepository->endBreak();

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        } else {
            return redirect()->back()->withErrors([
                'break' => $result['message']
            ]);
        }
    }

    /**
     * Submit leave request
     */
    public function leaveRequest(Request $request)
    {
        $result = $this->employeeAttendanceRepository->submitLeaveRequest(
            $request->type,
            $request->leave_start,
            $request->leave_end,
            $request->leave_start_hour,
            $request->leave_end_hour,
            $request->reason,
            $request->description
        );

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        } else {
            return redirect()->back()
                ->with('error', $result['message'])
                ->withErrors([
                    'leave' => $result['message']
                ]);
        }
    }
}
