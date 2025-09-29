<?php

namespace App\Repositories;

use Carbon\Carbon;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\System\Project;
use App\Models\System\Employee;
use App\Models\System\Attendance;
use App\Models\System\BreakRecord;
use Illuminate\Support\Facades\DB;
use App\Models\System\LeaveRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\System\AttendanceProject;
use App\Interfaces\EmployeeAttendanceRepositoryInterface;
use App\Services\DiscordNotificationService; // Add this import

class EmployeeAttendanceRepository implements EmployeeAttendanceRepositoryInterface
{
    protected $discordService; // Add this property

    public function __construct(DiscordNotificationService $discordService) // Add constructor
    {
        $this->discordService = $discordService;
    }

    public function index()
    {
        try {
            $userId = Auth::id();
            $today = now()->format('Y-m-d');

            // Get today's attendance record with break records
            $currentAttendance = Attendance::with(['breakRecords', 'user.employee.projects'])
                ->forUser($userId)
                ->forDate($today)
                ->first();

            return [
                'currentAttendance' => $currentAttendance,
                'isOnBreak' => $currentAttendance ? $currentAttendance->isOnBreak() : false,
                'canClockIn' => !$currentAttendance,
                'canBreak' => $currentAttendance && $currentAttendance->isWorking(),
                'canResume' => $currentAttendance && $currentAttendance->isOnBreak(),
                'canClockOut' => $currentAttendance && ($currentAttendance->isWorking() || $currentAttendance->isOnBreak())
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Clock in functionality
     */
    public function clockIn($message = null)
    {
        try {
            $userId = Auth::id();
            $today = now()->format('Y-m-d');

            // Check if user already clocked in today
            $existingAttendance = Attendance::forUser($userId)
                ->forDate($today)
                ->first();

            if ($existingAttendance) {
                throw new \Exception('You have already clocked in today.');
            }

            DB::beginTransaction();

            // Create new attendance record WITH DESCRIPTION
            $attendance = Attendance::create([
                'user_id' => $userId,
                'date' => $today,
                'clock_in' => true,
                'clock_in_time' => now()->format('H:i:s'),
                'clock_in_description' => $message,
                'clock_out' => false,
                'total_breaks' => 0,
                'total_hours' => 0,
                'status' => 'work'
            ]);

            DB::commit();

            // Send Discord notification
            if (config('discord.enabled') && config('discord.notifications.clock_in')) {
                $user = User::with('employee')->find($userId);
                $this->discordService->sendClockInNotification($user, $attendance);
            }

            return [
                'success' => true,
                'message' => 'Successfully clocked in.',
                'attendance' => $attendance->load('breakRecords')
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Start break functionality
     */
    public function startBreak()
    {
        try {
            $userId = Auth::id();
            $today = now()->format('Y-m-d');

            // Get today's attendance record
            $attendance = Attendance::forUser($userId)
                ->forDate($today)
                ->first();

            if (!$attendance) {
                throw new \Exception('You must clock in first before taking a break.');
            }

            if (!$attendance->isWorking()) {
                throw new \Exception('You can only start a break while working.');
            }

            // Check if there's an ongoing break
            $ongoingBreak = BreakRecord::where('attendance_id', $attendance->id)
                ->whereNull('break_end')
                ->first();

            if ($ongoingBreak) {
                throw new \Exception('You are already on a break.');
            }

            DB::beginTransaction();

            // Create break record
            $breakRecord = BreakRecord::create([
                'attendance_id' => $attendance->id,
                'break_start' => now(),
                'break_end' => null
            ]);

            // Calculate total break sessions from actual break records
            $totalBreakSessions = BreakRecord::where('attendance_id', $attendance->id)->count();

            // Update attendance status with calculated total breaks
            $attendance->update([
                'status' => 'break',
                'total_breaks' => $totalBreakSessions
            ]);

            DB::commit();

            // Send Discord notification
            if (config('discord.enabled') && config('discord.notifications.start_break')) {
                $user = User::with('employee')->find($userId);
                $this->discordService->sendStartBreakNotification($user, $breakRecord);
            }

            return [
                'success' => true,
                'message' => 'Break started successfully.',
                'attendance' => $attendance->fresh()->load('breakRecords')
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * End break (resume work) functionality
     */
    public function endBreak()
    {
        try {
            $userId = Auth::id();
            $today = now()->format('Y-m-d');

            // Get today's attendance record
            $attendance = Attendance::forUser($userId)
                ->forDate($today)
                ->first();

            if (!$attendance) {
                throw new \Exception('No attendance record found for today.');
            }

            if (!$attendance->isOnBreak()) {
                throw new \Exception('You are not currently on a break.');
            }

            // Get the ongoing break
            $ongoingBreak = BreakRecord::where('attendance_id', $attendance->id)
                ->whereNull('break_end')
                ->first();

            if (!$ongoingBreak) {
                throw new \Exception('No ongoing break found.');
            }

            DB::beginTransaction();

            // End the break
            $ongoingBreak->update(['break_end' => now()]);

            // Calculate total break time and update attendance
            $this->updateTotalBreakTime($attendance);

            // Update attendance status back to work
            $attendance->update(['status' => 'work']);

            DB::commit();

            // Send Discord notification
            if (config('discord.enabled') && config('discord.notifications.end_break')) {
                $user = User::with('employee')->find($userId);
                $this->discordService->sendEndBreakNotification($user, $ongoingBreak);
            }

            return [
                'success' => true,
                'message' => 'Break ended successfully. You are now back to work.',
                'attendance' => $attendance->fresh()->load('breakRecords')
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Clock out functionality
     */
    public function clockOut(Request $request)
    {
        $message = $request->message; // "Finished Work"
        $reports = $request->reports; // Array of project reports

        try {
            $userId = Auth::id();
            $today = now()->format('Y-m-d');

            // Get today's attendance record
            $attendance = Attendance::forUser($userId)
                ->forDate($today)
                ->first();

            if (!$attendance) {
                throw new \Exception('You must clock in first before clocking out.');
            }

            if ($attendance->hasFinished()) {
                throw new \Exception('You have already clocked out today.');
            }

            DB::beginTransaction();

            // Check if user is on break and end it automatically
            if ($attendance->isOnBreak()) {
                $ongoingBreak = BreakRecord::where('attendance_id', $attendance->id)
                    ->whereNull('break_end')
                    ->first();

                if ($ongoingBreak) {
                    $ongoingBreak->update(['break_end' => now()]);
                    $this->updateTotalBreakTime($attendance);
                }
            }

            // Process project reports and build description
            $clockOutDescription = "";

            if ($reports && is_array($reports) && count($reports) > 0) {
                foreach ($reports as $report) {
                    // Get project details
                    $project = Project::find($report['project_id']);

                    if ($project) {
                        $timeInMinutes = timeToMinutes($report['hours']);

                        $clockOutDescription .= "\n" . $project->project_name . ": " .
                                          formatTimeForDisplay($report['hours']);

                        AttendanceProject::create([
                            'attendance_id' => $attendance->id,
                            'project_id' => $report['project_id'],
                            'hours' => $timeInMinutes,
                        ]);
                    }
                }
            }

            // Update attendance record WITH DESCRIPTION
            $attendance->update([
                'clock_out' => true,
                'clock_out_time' => now()->format('H:i:s'),
                'clock_out_description' => $clockOutDescription,
                'status' => 'off'
            ]);

            $attendance->load(['breakRecords']);

            // Calculate total working hours
            $this->updateTotalWorkingHours($attendance);

            DB::commit();

            // Send Discord notification
            if (config('discord.enabled') && config('discord.notifications.clock_out')) {
                $user = User::with('employee')->find($userId);
                $this->discordService->sendClockOutNotification($user, $attendance->fresh());
            }

            return [
                'success' => true,
                'message' => 'Successfully clocked out.',
                'attendance' => $attendance->fresh()->load('breakRecords')
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get current user's attendance status
     */
    public function getCurrentStatus()
    {
        try {
            $userId = Auth::id();
            $today = now()->format('Y-m-d');

            $attendance = Attendance::with('breakRecords')
                ->forUser($userId)
                ->forDate($today)
                ->first();

            if (!$attendance) {
                return [
                    'status' => 'not_started',
                    'message' => 'You have not clocked in today.'
                ];
            }

            return [
                'status' => $attendance->status,
                'attendance' => $attendance,
                'is_on_break' => $attendance->isOnBreak(),
                'current_break' => $this->getCurrentBreak($attendance->id)
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get attendance history
     */
    public function getAttendanceHistory($startDate = null, $endDate = null, $limit = 30)
    {
        try {
            $userId = Auth::id();

            $query = Attendance::with(['breakRecords', 'user'])
                ->forUser($userId)
                ->orderBy('date', 'desc');

            if ($startDate) {
                $query->where('date', '>=', $startDate);
            }

            if ($endDate) {
                $query->where('date', '<=', $endDate);
            }

            $attendances = $query->paginate(10);

            return [
                'success' => true,
                'attendances' => $attendances
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function leaveRequests()
    {
        $userId = Auth::id();

        $leaveRequests = LeaveRequest::where('user_id', $userId)->with('user')->paginate(10);

        return $leaveRequests;
    }

    /**
     * Submit leave request
     */
    public function submitLeaveRequest($type, $leaveStart = null, $leaveEnd = null, $leaveStartHour = null, $leaveEndHour = null, $reason, $description)
    {
        try {
            $userId = Auth::id();

            // Validate based on leave type
            if ($type === 'day') {
                if (!$leaveStart || !$leaveEnd) {
                    throw new \Exception('Start date and end date are required for day leave.');
                }

                $startDate = Carbon::parse($leaveStart);
                $endDate = Carbon::parse($leaveEnd);

                if ($startDate->gt($endDate)) {
                    throw new \Exception('End date must be after or same as start date.');
                }

                if ($startDate->lt(Carbon::today())) {
                    throw new \Exception('Leave start date cannot be in the past.');
                }

                // Check for overlapping day leave requests
                $overlappingLeave = LeaveRequest::where('user_id', $userId)
                    ->where('type', 'day')
                    ->where(function($query) use ($startDate, $endDate) {
                        $query->whereBetween('leave_start', [$startDate, $endDate])
                            ->orWhereBetween('leave_end', [$startDate, $endDate])
                            ->orWhere(function($q) use ($startDate, $endDate) {
                                $q->where('leave_start', '<=', $startDate)
                                    ->where('leave_end', '>=', $endDate);
                            });
                    })
                    ->whereNotIn('status', ['rejected', 'cancelled'])
                    ->first();

            } else if ($type === 'hour') {
                if (!$leaveStartHour || !$leaveEndHour) {
                    throw new \Exception('Start time and end time are required for hourly leave.');
                }

                $startTime = Carbon::createFromFormat('H:i', $leaveStartHour);
                $endTime = Carbon::createFromFormat('H:i', $leaveEndHour);

                if ($startTime->gte($endTime)) {
                    throw new \Exception('End time must be after start time.');
                }

                // Check for overlapping hourly leave requests for today
                $today = Carbon::today();
                $overlappingLeave = LeaveRequest::where('user_id', $userId)
                    ->where('type', 'hour')
                    ->whereDate('created_at', $today)
                    ->where(function($query) use ($leaveStartHour, $leaveEndHour) {
                        $query->where(function($q) use ($leaveStartHour, $leaveEndHour) {
                            $q->where('leave_start_hour', '<=', $leaveStartHour)
                            ->where('leave_end_hour', '>', $leaveStartHour);
                        })->orWhere(function($q) use ($leaveStartHour, $leaveEndHour) {
                            $q->where('leave_start_hour', '<', $leaveEndHour)
                            ->where('leave_end_hour', '>=', $leaveEndHour);
                        })->orWhere(function($q) use ($leaveStartHour, $leaveEndHour) {
                            $q->where('leave_start_hour', '>=', $leaveStartHour)
                            ->where('leave_end_hour', '<=', $leaveEndHour);
                        });
                    })
                    ->whereNotIn('status', ['rejected', 'cancelled'])
                    ->first();
            } else {
                throw new \Exception('Invalid leave type.');
            }

            if ($overlappingLeave) {
                throw new \Exception('You already have a leave request for this time period.');
            }

            DB::beginTransaction();

            // Create leave request
            $leaveRequestData = [
                'user_id' => $userId,
                'type' => $type,
                'reason' => $reason,
                'description' => $description,
                'status' => 'pending',
                'requested_at' => now()
            ];

            if ($type === 'day') {
                $leaveRequestData['leave_start'] = $startDate->format('Y-m-d');
                $leaveRequestData['leave_end'] = $endDate->format('Y-m-d');
            } else {
                $leaveRequestData['leave_date'] = Carbon::today()->format('Y-m-d');
                $leaveRequestData['leave_start_hour'] = $leaveStartHour;
                $leaveRequestData['leave_end_hour'] = $leaveEndHour;
            }

            $leaveRequest = LeaveRequest::create($leaveRequestData);

            DB::commit();

            return [
                'success' => true,
                'message' => 'Leave request submitted successfully.',
                'leave_request' => $leaveRequest
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Helper method to update total break time
     */
    private function updateTotalBreakTime($attendance)
    {
        // Get all completed break records for this attendance
        $breakRecords = BreakRecord::where('attendance_id', $attendance->id)
            ->whereNotNull('break_end')
            ->get();

        $totalBreakMinutes = 0;

        foreach ($breakRecords as $breakRecord) {
            $start = Carbon::parse($breakRecord->break_start);
            $end = Carbon::parse($breakRecord->break_end);
            $totalBreakMinutes += $start->diffInMinutes($end);
        }

        // Update the attendance record with total break time
        // $attendance->update(['total_breaks' => $totalBreakMinutes]);

        // Return the updated attendance to ensure fresh data
        return $attendance->fresh();
    }

    /**
     * Helper method to update total working hours
     */
    public function updateTotalWorkingHours($attendance)
    {
        if (!$attendance->clock_in_time || !$attendance->clock_out_time) {
            return;
        }

        // Handle clock times - if they're time strings, parse them
        // If they're already datetime objects, use them directly
        if (is_string($attendance->clock_in_time)) {
            $timeStringClockIn = substr($attendance->clock_in_time, 0, 5);
            $clockIn = Carbon::createFromFormat('H:i', $timeStringClockIn);
        } else {
            $clockIn = Carbon::parse($attendance->clock_in_time);
        }

        if (is_string($attendance->clock_out_time)) {
            $timeStringClockOut = substr($attendance->clock_out_time, 0, 5);
            $clockOut = Carbon::createFromFormat('H:i', $timeStringClockOut);
        } else {
            $clockOut = Carbon::parse($attendance->clock_out_time);
        }

        // Calculate total minutes worked
        $totalMinutes = $clockIn->diffInMinutes($clockOut);

        // Calculate total break time using the existing BreakRecord methods
        $totalBreakMinutes = 0;

        foreach ($attendance->breakRecords as $breakRecord) {
            // Use the existing getDurationInMinutes method from BreakRecord
            $duration = $breakRecord->getDurationInMinutes();
            if ($duration !== null) {
                $totalBreakMinutes += $duration;
            }
        }

        // Calculate actual working minutes
        $actualWorkingMinutes = $totalMinutes - $totalBreakMinutes;
        $actualWorkingMinutes = max(0, $actualWorkingMinutes);

        // Update attendance record
        $attendance->update([
            'total_hours' => $actualWorkingMinutes,
            'total_breaks' => $attendance->breakRecords()->completed()->count() // Count only completed breaks
        ]);
    }


    /**
     * Helper method to get current ongoing break
     */
    private function getCurrentBreak($attendanceId)
    {
        return BreakRecord::where('attendance_id', $attendanceId)
            ->whereNull('break_end')
            ->first();
    }

    /**
     * Get break records for a specific attendance
     */
    public function getBreakRecords($attendanceId)
    {
        try {
            $breakRecords = BreakRecord::where('attendance_id', $attendanceId)
                ->orderBy('break_start', 'asc')
                ->get();

            return [
                'success' => true,
                'break_records' => $breakRecords
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
