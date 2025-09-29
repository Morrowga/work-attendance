<?php

namespace App\Repositories;

use Carbon\Carbon;
use App\Models\User;
use Illuminate\Http\Request;
use App\Traits\CsvExportable;
use App\Traits\HolidayChecker; // Add the holiday checker trait
use Illuminate\Http\Response;
use App\Models\System\Employee;
use App\Models\System\Attendance;
use App\Models\System\LeaveRequest;
use App\Models\System\OverTimeRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Interfaces\AttendanceRepositoryInterface;
use App\Repositories\EmployeeAttendanceRepository;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceRepository implements AttendanceRepositoryInterface
{
    use CsvExportable, HolidayChecker; // Add HolidayChecker trait

    /**
     * Create placeholder attendance for missing dates
     */
    private function createPlaceholderAttendance($user, string $date)
    {
        $attendance = new \stdClass();
        $attendance->id = null;
        $attendance->user_id = $user->id;
        $attendance->date = $date;
        $attendance->clock_in_time = null;
        $attendance->clock_in_description = '';
        $attendance->clock_out_time = null;
        $attendance->clock_out_description = '';
        $attendance->total_hours = 0;
        $attendance->total_breaks = 0;

        // Get user's holiday preference and check if the date is a holiday
        $userHolidayPreference = $this->getUserHolidayPreference($user);
        $isHoliday = $this->isUserHolidayOrWeekend($date, $userHolidayPreference);

        // If it's a holiday, mark status as 'holiday', otherwise 'no_attendance'
        $attendance->status = $isHoliday ? 'holiday' : 'no_attendance';

        $attendance->employee_name = $user->employee->name ?? $user->name;
        $attendance->employee_id = $user->employee->employee_id ?? ('EMP' . str_pad($user->id, 3, '0', STR_PAD_LEFT));
        $attendance->user = $user;
        $attendance->breakRecords = collect();

        return $attendance;
    }

    /**
     * Transform attendance record for CSV export with holiday checking and overtime data
     */
    private function transformAttendanceForCsv($attendance, int $maxBreaks): array
    {
        // Safely handle date - could be Carbon object, array, or string
        $dateValue = $attendance->date;
        if (is_array($dateValue)) {
            $dateValue = $dateValue['date'] ?? $dateValue[0] ?? date('Y-m-d');
        } elseif ($dateValue instanceof Carbon) {
            $dateValue = $dateValue->format('Y-m-d');
        } else {
            $dateValue = Carbon::parse($dateValue)->format('Y-m-d');
        }

        // Check if this date is a holiday (weekend or public holiday)
        // For now using Japan holidays - you can make this configurable based on company settings
        $isHoliday = $this->isJapanHolidayOrWeekend($dateValue);

        // Check leave request for this user and date
        $leaveInfo = $this->getLeaveRequestInfo($attendance->user_id, $dateValue);

        // Get overtime data for this user and date
        $overtimeData = $this->getOvertimeDataForDate($attendance->user_id, $dateValue);

        $data = [
            'date' => $dateValue,
            'employee_name' => $attendance->employee_name ?: ($attendance->user->name ?? 'Unknown'),
            'employee_id' => $attendance->employee_id ?: ('EMP' . str_pad($attendance->user_id, 3, '0', STR_PAD_LEFT)),
            'clock_in_time' => $this->formatTimeOnlyForCsv($attendance->clock_in_time),
        ];

        // Add break columns dynamically
        $breakRecords = $attendance->breakRecords ?? collect();
        for ($i = 1; $i <= $maxBreaks; $i++) {
            $breakIndex = $i - 1;

            if ($breakIndex < $breakRecords->count()) {
                $break = $breakRecords[$breakIndex];
                $data["break_{$i}_start"] = $this->formatTimeOnlyForCsv($break->break_start);
                $data["break_{$i}_end"] = $this->formatTimeOnlyForCsv($break->break_end);
            } else {
                $data["break_{$i}_start"] = '';
                $data["break_{$i}_end"] = '';
            }
        }

        // Add clock out time
        $data['clock_out_time'] = $this->formatTimeOnlyForCsv($attendance->clock_out_time);

        // Day Off column logic:
        // - If it's a holiday (weekend or public holiday), put "1"
        // - Otherwise, put empty
        if ($isHoliday) {
            $data['day_off'] = '1';
        } else {
            $data['day_off'] = '';
        }

        // Absent and Absent Total columns
        if ($leaveInfo) {
            // Employee has approved leave
            $data['absent'] = $leaveInfo['reason'];
            $data['absent_total'] = $leaveInfo['total'];
        } elseif ($isHoliday) {
            // Holiday - show holiday name (Saturday/Sunday or public holiday name)
            $holidayName = $this->getHolidayName($dateValue, 'japan');
            $data['absent'] = $holidayName ?: 'Holiday';
            $data['absent_total'] = '';
        } elseif (!$isHoliday && $attendance->id === null) {
            // Not a holiday and no attendance record = No Status
            $data['absent'] = 'No Status';
            $data['absent_total'] = '';
        } else {
            $data['absent'] = '';
            $data['absent_total'] = '';
        }

        // Determine if this should have empty time-related columns
        $shouldHaveEmptyTimeColumns = $isHoliday || !empty($leaveInfo) || ($attendance->id === null && !$isHoliday);

        // Add time-related columns
        if ($shouldHaveEmptyTimeColumns && $isHoliday) {
            // Holiday - all time columns empty
            $data['total_hours'] = '';
            $data['total_breaks'] = '';
            $data['total_break_duration'] = '';
        } elseif ($shouldHaveEmptyTimeColumns && !empty($leaveInfo)) {
            // On leave - all time columns empty
            $data['total_hours'] = '';
            $data['total_breaks'] = '';
            $data['total_break_duration'] = '';
        } elseif ($shouldHaveEmptyTimeColumns && $attendance->id === null) {
            // No attendance record (No Status) - all time columns empty
            $data['total_hours'] = '';
            $data['total_breaks'] = '';
            $data['total_break_duration'] = '';
        } else {
            // Normal working day with attendance
            $data['total_hours'] = $this->formatMinutesToHours($attendance->total_hours);
            $data['total_breaks'] = $attendance->total_breaks;
            $data['total_break_duration'] = $this->calculateTotalBreakDuration($attendance->breakRecords ?? collect());
        }

        // Add overtime columns
        if ($overtimeData['hours'] > 0) {
            $data['overtime'] = $overtimeData['formatted_hours']; // e.g., "8h"
            $data['overtime_fees'] = $overtimeData['formatted_fees']; // e.g., "120.00"
        } else {
            $data['overtime'] = '';
            $data['overtime_fees'] = '';
        }

        // Status column logic
        if ($isHoliday) {
            // Holiday - leave status empty (holiday name is in absent column)
            $data['status'] = '';
        } elseif ($leaveInfo && $leaveInfo['type'] === 'day') {
            // Day leave - empty status
            $data['status'] = '';
        } elseif ($leaveInfo && $leaveInfo['type'] === 'hour') {
            // Hour leave - show leave status
            $data['status'] = 'On Leave';
        } elseif ($attendance->id === null) {
            // No attendance record on working day - empty status
            $data['status'] = '';
        } else {
            // Normal attendance record
            $data['status'] = $this->formatStatusForCsv($attendance->status, $attendance->id);
        }

        return $data;
    }

    /**
     * Get overtime data for a specific user and date
     * Returns overtime hours worked and calculated fees
     */
    private function getOvertimeDataForDate($userId, string $date): array
    {
        try {
            // Find approved overtime requests for this user and date
            $overtimeRequests = OverTimeRequest::where('user_id', $userId)
                ->where('status', 'approved') // Assuming there's a status field
                ->where(function($query) use ($date) {
                    $query->whereDate('from', '<=', $date)
                          ->whereDate('to', '>=', $date);
                })
                ->get();

            if ($overtimeRequests->isEmpty()) {
                return [
                    'hours' => 0,
                    'formatted_hours' => '',
                    'fees' => 0,
                    'formatted_fees' => ''
                ];
            }

            // Get attendance record for this date to get actual working hours
            $attendance = Attendance::where('user_id', $userId)
                ->whereDate('date', $date)
                ->first();

            if (!$attendance || !$attendance->total_hours) {
                return [
                    'hours' => 0,
                    'formatted_hours' => '',
                    'fees' => 0,
                    'formatted_fees' => ''
                ];
            }

            // Convert total_hours from minutes to hours
            $actualHoursWorked = $attendance->total_hours / 60;

            // Calculate total approved overtime duration for this date
            $totalApprovedOvertimeHours = 0;
            foreach ($overtimeRequests as $overtimeRequest) {
                $overtimeDuration = $this->calculateOvertimeDuration($overtimeRequest, $date);
                $totalApprovedOvertimeHours += $overtimeDuration;

                // Debug logging
                \Log::info("Overtime calculation debug - User: {$userId}, Date: {$date}, Duration: {$overtimeDuration}, Total so far: {$totalApprovedOvertimeHours}");
            }

            // If we can't calculate approved overtime duration properly, fall back to using actual hours
            if ($totalApprovedOvertimeHours <= 0) {
                \Log::warning("No approved overtime duration calculated for user {$userId} on {$date}, using actual hours");
                $billableOvertimeHours = $actualHoursWorked;
            } else {
                // Use the smaller value between actual hours worked and approved overtime hours
                $billableOvertimeHours = min($actualHoursWorked, $totalApprovedOvertimeHours);
                \Log::info("Overtime billing - User: {$userId}, Date: {$date}, Actual: {$actualHoursWorked}h, Approved: {$totalApprovedOvertimeHours}h, Billing: {$billableOvertimeHours}h");
            }

            // Get user's extra hourly rate
            $user = User::with('employee')->find($userId);
            $extraHourlyRate = 0;

            if ($user && $user->employee && isset($user->employee->extra_hourly)) {
                $extraHourlyRate = (float) $user->employee->extra_hourly;
            } elseif ($user && isset($user->extra_hourly)) {
                $extraHourlyRate = (float) $user->extra_hourly;
            }

            // Calculate overtime fees based on billable hours
            $overtimeFees = $billableOvertimeHours * $extraHourlyRate;

            return [
                'hours' => $billableOvertimeHours,
                'formatted_hours' => round($billableOvertimeHours) . 'h',
                'fees' => $overtimeFees,
                'formatted_fees' => number_format($overtimeFees, 2)
            ];

        } catch (\Exception $e) {
            \Log::error('Error calculating overtime data: ' . $e->getMessage());
            return [
                'hours' => 0,
                'formatted_hours' => '',
                'fees' => 0,
                'formatted_fees' => ''
            ];
        }
    }

    /**
     * Calculate overtime duration for a specific date within an overtime request period
     */
    private function calculateOvertimeDuration($overtimeRequest, string $date): float
    {
        try {
            // More flexible parsing - handle different datetime formats
            $fromDateTime = Carbon::parse($overtimeRequest->from);
            $toDateTime = Carbon::parse($overtimeRequest->to);
            $targetDate = Carbon::parse($date)->startOfDay();

            \Log::info("Calculating overtime duration - From: {$fromDateTime}, To: {$toDateTime}, Target: {$date}");

            // Check if target date is within the overtime period
            if (!$targetDate->between($fromDateTime->startOfDay(), $toDateTime->startOfDay())) {
                \Log::info("Target date {$date} is not within overtime period");
                return 0;
            }

            // If overtime request is within the same day
            if ($fromDateTime->format('Y-m-d') === $toDateTime->format('Y-m-d') &&
                $fromDateTime->format('Y-m-d') === $date) {
                // Calculate hours between from and to time
                $durationInMinutes = $toDateTime->diffInMinutes($fromDateTime);
                $hours = $durationInMinutes / 60;
                \Log::info("Same day overtime - Duration: {$hours} hours");
                return $hours;
            }

            // If overtime spans multiple days
            if ($fromDateTime->format('Y-m-d') === $date) {
                // First day - from start time to end of day (23:59:59)
                $endOfDay = Carbon::parse($date)->endOfDay();
                $endTime = $toDateTime->lt($endOfDay) ? $toDateTime : $endOfDay;
                $durationInMinutes = $endTime->diffInMinutes($fromDateTime);
                $hours = $durationInMinutes / 60;
                \Log::info("First day overtime - Duration: {$hours} hours");
                return $hours;
            } elseif ($toDateTime->format('Y-m-d') === $date) {
                // Last day - from start of day (00:00:00) to end time
                $startOfDay = Carbon::parse($date)->startOfDay();
                $startTime = $fromDateTime->gt($startOfDay) ? $fromDateTime : $startOfDay;
                $durationInMinutes = $toDateTime->diffInMinutes($startTime);
                $hours = $durationInMinutes / 60;
                \Log::info("Last day overtime - Duration: {$hours} hours");
                return $hours;
            } elseif ($targetDate->between($fromDateTime->startOfDay(), $toDateTime->startOfDay())) {
                // Middle day - full day (24 hours)
                \Log::info("Middle day overtime - Duration: 24 hours");
                return 24;
            }

            \Log::info("No overtime duration calculated");
            return 0;

        } catch (\Exception $e) {
            \Log::error('Error calculating overtime duration: ' . $e->getMessage() . ' - From: ' . ($overtimeRequest->from ?? 'null') . ', To: ' . ($overtimeRequest->to ?? 'null'));
            return 0;
        }
    }

    /**
     * Check if date is holiday for specific country
     * You can make this configurable based on company settings
     */
    private function isCompanyHoliday(string $date, string $country = 'japan'): bool
    {
        return match(strtolower($country)) {
            'myanmar' => $this->isMyanmarHolidayOrWeekend($date),
            'japan' => $this->isJapanHolidayOrWeekend($date),
            default => $this->isJapanHolidayOrWeekend($date), // Default to Japan
        };
    }

    /**
     * Get company holiday name for specific country
     */
    private function getCompanyHolidayName(string $date, string $country = 'japan'): ?string
    {
        return $this->getHolidayName($date, strtolower($country));
    }

    /**
     * Get user's holiday preference from employee record
     */
    private function getUserHolidayPreference($user): string
    {
        // First check if user has an employee record with holiday preference
        if ($user->employee && isset($user->employee->holiday)) {
            return $user->employee->holiday;
        }

        // If no employee record or no holiday preference, check user directly
        if (isset($user->holiday)) {
            return $user->holiday;
        }

        // Default to Japan if no preference found
        return 'ja';
    }

    /**
     * Check if date is holiday or weekend based on user's preference
     */
    private function isUserHolidayOrWeekend(string $date, string $userPreference): bool
    {
        return match(strtolower($userPreference)) {
            'mm', 'myanmar' => $this->isMyanmarHolidayOrWeekend($date),
            'ja', 'japan' => $this->isJapanHolidayOrWeekend($date),
            default => $this->isJapanHolidayOrWeekend($date), // Default to Japan
        };
    }

    /**
     * Get holiday name based on user's preference
     */
    private function getUserHolidayName(string $date, string $userPreference): ?string
    {
        $country = match(strtolower($userPreference)) {
            'mm', 'myanmar' => 'myanmar',
            'ja', 'japan' => 'japan',
            default => 'japan', // Default to Japan
        };

        return $this->getHolidayName($date, $country);
    }

    public function index(Request $request)
    {
        try {
            // Get filter parameters
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');
            $userId = $request->get('user_id');
            $status = $request->get('status');

            // Default to today's date in Japan timezone if no filters provided
            $today = Carbon::now('Asia/Tokyo')->toDateString();

            // Build the query
            $query = Attendance::with([
                'user:id,name,email',
                'breakRecords' => function($query) {
                    $query->orderBy('break_start', 'asc');
                }
            ]);

            // Apply date filtering
            if ($startDate && $endDate) {
                // Both start and end dates provided
                $query->whereDate('date', '>=', $startDate)
                    ->whereDate('date', '<=', $endDate);
            } elseif ($startDate) {
                // Only start date provided
                $query->whereDate('date', '>=', $startDate);
            } elseif ($endDate) {
                // Only end date provided
                $query->whereDate('date', '<=', $endDate);
            } else {
                $query->whereDate('date', $today);
            }

            // Apply user filter
            if ($userId && $userId !== 'all') {
                $query->where('user_id', $userId);
            }

            // Apply status filter
            if ($status && $status !== 'all') {
                $query->where('status', $status);
            }

            // Get paginated results
            $attendances = $query->orderBy('date', 'desc')
                                ->orderBy('created_at', 'desc')
                                ->paginate(15);

            // Transform the data to match frontend expectations
            $attendances->getCollection()->transform(function ($attendance) {
                // Generate logs for the ServerTable
                $logs = $this->generateAttendanceLogs($attendance);

                return [
                    'id' => $attendance->id,
                    'user_id' => $attendance->user_id,
                    'date' => $attendance->date,
                    'clock_in' => $attendance->clock_in,
                    'clock_in_time' => $attendance->clock_in_time,
                    'clock_in_description' => $attendance->clock_in_description,
                    'clock_out' => $attendance->clock_out,
                    'clock_out_time' => $attendance->clock_out_time,
                    'clock_out_description' => $attendance->clock_out_description,
                    'status' => $attendance->status,
                    'total_hours' => $attendance->total_hours,
                    'total_breaks' => $attendance->total_breaks,
                    'user' => $attendance->user ? [
                        'id' => $attendance->user->id,
                        'name' => $attendance->user->name,
                        'email' => $attendance->user->email,
                        'employee_id' => $attendance->user->employee_id ?? 'EMP' . str_pad($attendance->user->id, 3, '0', STR_PAD_LEFT),
                    ] : null,
                    'break_records' => $attendance->breakRecords->map(function ($breakRecord) {
                        return [
                            'id' => $breakRecord->id,
                            'attendance_id' => $breakRecord->attendance_id,
                            'break_start' => $breakRecord->break_start,
                            'break_end' => $breakRecord->break_end,
                        ];
                    })->toArray(),
                    'logs' => $logs, // Add logs for ServerTable expandable functionality
                ];
            });

            return $attendances;

        } catch (\Exception $e) {
            \Log::error('Error fetching attendance data: ' . $e->getMessage());

            // Return empty paginated response on error
            return new \Illuminate\Pagination\LengthAwarePaginator(
                [],
                0,
                15,
                1,
                ['path' => request()->url(), 'pageName' => 'page']
            );
        }
    }

    /**
     * Generate attendance logs for ServerTable expandable functionality
     */
    private function generateAttendanceLogs($attendance)
    {
        $logs = [];

        // Clock in log
        if ($attendance->clock_in && $attendance->clock_in_time) {
            $logs[] = [
                'id' => "clock_in_{$attendance->id}",
                'timestamp' => $this->formatTimeForDisplay($attendance->clock_in_time),
                'message' => $attendance->clock_in_description ?? 'Clock In',
                'action' => 'clock_in',
                'label' => 'Clock In'
            ];
        }

        // Break logs
        if ($attendance->breakRecords) {
            foreach ($attendance->breakRecords as $breakRecord) {
                $logs[] = [
                    'id' => "break_start_{$breakRecord->id}",
                    'timestamp' => $this->formatTimeForDisplay($breakRecord->break_start),
                    'message' => 'Started break',
                    'action' => 'break_start',
                    'label' => 'Break Start'
                ];

                if ($breakRecord->break_end) {
                    $logs[] = [
                        'id' => "break_end_{$breakRecord->id}",
                        'timestamp' => $this->formatTimeForDisplay($breakRecord->break_end),
                        'message' => 'Ended break',
                        'action' => 'break_end',
                        'label' => 'Break End'
                    ];
                }
            }
        }

        // Clock out log
        if ($attendance->clock_out && $attendance->clock_out_time) {
            $logs[] = [
                'id' => "clock_out_{$attendance->id}",
                'timestamp' => $this->formatTimeForDisplay($attendance->clock_out_time),
                'message' => $attendance->clock_out_description ?? 'Clock Out',
                'action' => 'clock_out',
                'label' => 'Clock Out'
            ];
        }

        // Sort by timestamp
        usort($logs, function($a, $b) {
            return strtotime("2000-01-01 " . $a['timestamp']) - strtotime("2000-01-01 " . $b['timestamp']);
        });

        return $logs;
    }

    public function attendanceManual(Request $request)
    {
        try {
            $attendanceId = $request->attendance_id;
            $userId = $request->user_id;
            $date = $request->date;
            $clockInTime = $request->clock_in_time;
            $clockOutTime = $request->clock_out_time;

            DB::beginTransaction();

            // Check if attendance_id is provided (direct update)
            if ($attendanceId) {
                $attendance = Attendance::findOrFail($attendanceId);
            } else {
                // Check if employee already has attendance for this date
                $attendance = Attendance::where('user_id', $userId)
                                    ->where('date', $date)
                                    ->first();
            }

            if ($attendance) {
                // UPDATE existing attendance (either direct update or existing record found)
                $updateData = [];

                // Update clock in if provided
                if ($clockInTime) {
                    $updateData['clock_in_time'] = $clockInTime;
                }

                // Update clock out if provided
                if ($clockOutTime) {
                    $updateData['clock_out_time'] = $clockOutTime;
                }

                $attendance->update($updateData);

                $attendance->load('breakRecords');

                if($attendance->clock_out_time != null)
                {
                    $employeeAttendanceRepository = app(EmployeeAttendanceRepository::class);

                    $employeeAttendanceRepository->updateTotalWorkingHours($attendance);
                }

                $isUpdate = true;

            } else {
                // CREATE new attendance (no existing record found)
                $createData = [
                    'user_id' => $userId,
                    'date' => $date,
                    'clock_in' => false,
                    'clock_in_time' => null,
                    'clock_out' => false,
                    'clock_out_time' => null,
                    'total_breaks' => 0,
                    'total_hours' => 0,
                    'status' => 'not_started'
                ];

                // Check if both clock in and clock out are provided
                if ($clockInTime && $clockOutTime) {
                    // Both times provided
                    $createData['clock_in'] = true;
                    $createData['clock_in_time'] = $clockInTime;
                    $createData['clock_out'] = true;
                    $createData['clock_out_time'] = $clockOutTime;
                    $createData['status'] = 'off';
                } elseif ($clockInTime) {
                    // Only clock in provided
                    $createData['clock_in'] = true;
                    $createData['clock_in_time'] = $clockInTime;
                    $createData['status'] = 'work';
                }

                $attendance = Attendance::create($createData);

                $attendance->load('breakRecords');

                if($attendance->clock_out_time != null)
                {
                    $employeeAttendanceRepository = app(EmployeeAttendanceRepository::class);

                    $employeeAttendanceRepository->updateTotalWorkingHours($attendance);
                }

                $isUpdate = false;
            }

            DB::commit();

            return [
                'success' => true,
                'message' => $isUpdate ? 'Attendance updated successfully.' : 'Attendance created successfully.',
                'attendance' => $attendance->load('user')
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
     * Format time for display in Japan timezone
     */
    private function formatTimeForDisplay($timeString)
    {
        if (!$timeString) return '--';

        try {
            if (strpos($timeString, ':') !== false && strpos($timeString, ' ') === false && strpos($timeString, 'T') === false) {
                // Time format like "09:30:00"
                $parts = explode(':', $timeString);
                $hour = (int)$parts[0];
                $minute = (int)$parts[1];

                $ampm = $hour >= 12 ? 'PM' : 'AM';
                $displayHour = $hour == 0 ? 12 : ($hour > 12 ? $hour - 12 : $hour);

                return sprintf('%d:%02d %s', $displayHour, $minute, $ampm);
            } else {
                // Other datetime formats
                $date = new \DateTime($timeString);
                $date->setTimezone(new \DateTimeZone('Asia/Tokyo'));
                return $date->format('g:i A');
            }
        } catch (\Exception $e) {
            return $timeString;
        }
    }

    public function leaveRequests()
    {
        $leaveRequests = LeaveRequest::with('user')->paginate(10);

        return $leaveRequests;
    }

     public function approveOrReject($status, $reason = null, LeaveRequest $leaveRequest)
    {
        try {
            if ($status == 'approved') {
                $leaveRequest->update([
                    'status' => 'approved',
                    'approved_at' => Carbon::now()
                ]);

                $startDate = Carbon::parse($leaveRequest->start_date);
                $endDate = Carbon::parse($leaveRequest->end_date);

                for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                    $existingAttendance = Attendance::where('user_id', $leaveRequest->user_id)
                        ->where('date', $date->format('Y-m-d'))
                        ->first();

                    if ($leaveRequest->leave_type === 'day') {
                        // Day leave: Full override of attendance record
                        Attendance::updateOrCreate(
                            [
                                'user_id' => $leaveRequest->user_id,
                                'date' => $date->format('Y-m-d')
                            ],
                            [
                                'status' => 'leave',
                                'clock_in' => false,
                                'clock_out' => false,
                                'clock_in_time' => null,
                                'clock_out_time' => null,
                                'clock_in_description' => null,
                                'clock_out_description' => null,
                                'total_hours' => 0,
                                'total_breaks' => 0
                            ]
                        );
                    } elseif ($leaveRequest->leave_type === 'hour') {
                        if ($existingAttendance) {
                            // Hour leave with existing record: only update status (preserve other data)
                            $existingAttendance->update(['status' => 'leave']);
                        } else {
                            // Hour leave without existing record: create new record
                            Attendance::create([
                                'user_id' => $leaveRequest->user_id,
                                'date' => $date->format('Y-m-d'),
                                'status' => 'leave',
                                'clock_in' => false,
                                'clock_out' => false,
                                'clock_in_time' => null,
                                'clock_out_time' => null,
                                'clock_in_description' => null,
                                'clock_out_description' => null,
                                'total_hours' => 0,
                                'total_breaks' => 0
                            ]);
                        }
                    }
                }

                $leaveTypeMessage = $leaveRequest->leave_type === 'day' ? 'Day leave' : 'Hour leave';

                return [
                    'success' => true,
                    'message' => "{$leaveTypeMessage} request approved successfully and attendance records updated.",
                    'leave_request' => $leaveRequest
                ];
            }

            if ($status == 'rejected') {
                $leaveRequest->update([
                    'status' => 'rejected',
                    'approved_at' => Carbon::now(),
                    'rejection_reason' => $reason
                ]);

                return [
                    'success' => true,
                    'message' => 'Leave request rejected successfully.',
                    'leave_request' => $leaveRequest
                ];
            }

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error processing leave request: ' . $e->getMessage()
            ];
        }
    }

    public function csv(Request $request): StreamedResponse
    {
        try {
            // Validate required month parameter
            if (!$request->has('month')) {
                throw new \Exception('Month parameter is required for CSV export');
            }

            // 1. Get date range from month parameter
            $dateRange = $this->getDateRangeFromMonth($request);

            // 2. Get existing attendance records with filters applied
            $attendances = $this->getFilteredAttendances($request);

            // 3. Get all user IDs that should be included (all employees if user_id not provided)
            $userIds = $this->getUserIdsForMonth($request);

            // 4. Fill missing dates for all users in range
            $completeData = $this->fillMissingDates($attendances, $userIds, $dateRange);

            // 5. Determine maximum break count across all records
            $maxBreaks = $this->getMaxBreakCount($completeData);

            // 6. Generate dynamic CSV headers including overtime columns
            $headers = $this->generateCsvHeaders($maxBreaks);

            // 7. Transform data for CSV with dynamic break columns and overtime
            $csvData = $completeData->map(function ($attendance) use ($maxBreaks) {
                return $this->transformAttendanceForCsv($attendance, $maxBreaks);
            });

            // 8. Generate filename and export with month header
            $filename = $this->generateFilename($request);
            $monthHeader = $request->get('month'); // e.g., '2025-06'

            return $this->exportToCsvWithMonthHeader($csvData, $headers, $filename, $monthHeader);

        } catch (\Exception $e) {
            \Log::error('Error generating CSV export: ' . $e->getMessage());

            // Return empty CSV on error
            $headers = ['error' => 'Error'];
            $data = collect([['error' => 'Failed to generate CSV export']]);
            return $this->exportToCsv($data, $headers, 'error.csv');
        }
    }

    /**
     * Get date range from month parameter
     */
    private function getDateRangeFromMonth(Request $request): array
    {
        $month = $request->get('month'); // Expected format: YYYY-MM (e.g., 2024-08)

        try {
            // Parse the month and create start/end dates
            $monthDate = Carbon::createFromFormat('Y-m', $month, 'Asia/Tokyo');
            $start = $monthDate->copy()->startOfMonth();
            $end = $monthDate->copy()->endOfMonth();

            return [
                'start' => $start->toDateString(),
                'end' => $end->toDateString()
            ];
        } catch (\Exception $e) {
            // Fallback to current month if invalid format
            \Log::warning('Invalid month format provided: ' . $month);
            $start = Carbon::now('Asia/Tokyo')->startOfMonth();
            $end = Carbon::now('Asia/Tokyo')->endOfMonth();

            return [
                'start' => $start->toDateString(),
                'end' => $end->toDateString()
            ];
        }
    }

    /**
     * Get date range from request filters (for index method)
     */
    private function getDateRange(Request $request): array
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        if ($startDate && $endDate) {
            $start = Carbon::parse($startDate);
            $end = Carbon::parse($endDate);
        } elseif ($startDate) {
            $start = Carbon::parse($startDate);
            $end = Carbon::now('Asia/Tokyo');
        } elseif ($endDate) {
            $end = Carbon::parse($endDate);
            $start = $end->copy()->startOfMonth();
        } else {
            // Default to current month
            $start = Carbon::now('Asia/Tokyo')->startOfMonth();
            $end = Carbon::now('Asia/Tokyo')->endOfMonth();
        }

        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString()
        ];
    }

    /**
     * Get filtered attendance records
     */
    private function getFilteredAttendances(Request $request)
    {
        $query = Attendance::with([
            'user:id,name,email',
            'breakRecords' => function($query) {
                $query->orderBy('break_start', 'asc');
            }
        ]);

        $this->applyFiltersForCsv($query, $request);

        $attendances = $query->orderBy('date', 'desc')
                            ->orderBy('created_at', 'desc')
                            ->get();

        // Add employee information to each attendance record
        $attendances->each(function($attendance) {
            if ($attendance->user) {
                $employee = $attendance->user->employee ?? null;
                $attendance->employee_name = $employee->name ?? $attendance->user->name;
                $attendance->employee_id = $employee->employee_id ?? ('EMP' . str_pad($attendance->user_id, 3, '0', STR_PAD_LEFT));
            }
        });

        return $attendances;
    }

    /**
     * Get user IDs for month-based export
     */
    private function getUserIdsForMonth(Request $request): array
    {
        $userId = $request->get('user_id');

        if ($userId && $userId !== 'all' && $userId !== '') {
            // Specific user requested - verify they have employee role
            $user = User::whereHas('roles', function($query) {
                $query->where('name', 'employee');
            })->find($userId);

            return $user ? [$userId] : [];
        }

        // No user specified or 'all' - get all users with employee role
        $userIds = User::whereHas('roles', function($query) {
                        $query->where('name', 'employee');
                    })
                    ->pluck('id')
                    ->toArray();

        return $userIds;
    }

    /**
     * Get user IDs that should be included in the export (for legacy method)
     */
    private function getUserIds(Request $request, $attendances): array
    {
        $userId = $request->get('user_id');

        if ($userId && $userId !== 'all') {
            return [(int)$userId];
        }

        // Get all users who have attendance records in the filtered set
        $userIdsFromAttendance = $attendances->pluck('user_id')->unique()->toArray();

        // If no attendance records found, include all active users
        if (empty($userIdsFromAttendance)) {
            $userIdsFromAttendance = User::whereHas('employee')->pluck('id')->toArray();
        }

        return $userIdsFromAttendance;
    }

    /**
     * Fill missing dates for all users in the date range
     */
    private function fillMissingDates($attendances, array $userIds, array $dateRange)
    {
        $completeData = collect();

        $startDate = Carbon::parse($dateRange['start']);
        $endDate = Carbon::parse($dateRange['end']);

        // Create lookup for existing attendance records - normalize date to Y-m-d format
        $existingAttendance = $attendances->keyBy(function($item) {
            // Convert date to Y-m-d format regardless of whether it has time
            $dateOnly = Carbon::parse($item->date)->format('Y-m-d');
            $key = $item->user_id . '_' . $dateOnly;
            return $key;
        });

        foreach ($userIds as $userId) {
            $user = User::with('employee')->find($userId);
            if (!$user) continue;

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $dateString = $date->toDateString(); // Format: Y-m-d
                $key = $userId . '_' . $dateString;

                if (isset($existingAttendance[$key])) {
                    $completeData->push($existingAttendance[$key]);
                } else {
                    $placeholderAttendance = $this->createPlaceholderAttendance($user, $dateString);
                    $completeData->push($placeholderAttendance);
                }
            }
        }

        // Sort by employee first, then by date (descending within each employee)
        return $completeData->sortBy([
            ['employee_name', 'asc'],
            ['date', 'asc']
        ]);
    }

    /**
     * Get maximum break count across all records
     */
    private function getMaxBreakCount($attendances): int
    {
        $maxBreaks = 0;

        foreach ($attendances as $attendance) {
            $breakCount = 0;
            if (isset($attendance->breakRecords)) {
                $breakCount = $attendance->breakRecords->count();
            }
            if ($breakCount > $maxBreaks) {
                $maxBreaks = $breakCount;
            }
        }

        return max($maxBreaks, 1); // At least 1 to show break columns
    }

    /**
     * Generate dynamic CSV headers including overtime columns
     */
    private function generateCsvHeaders(int $maxBreaks): array
    {
        $baseHeaders = [
            'date' => 'Date',
            'employee_name' => 'Employee Name',
            'employee_id' => 'Employee ID',
            'clock_in_time' => 'Clock In',
        ];

        $breakHeaders = [];
        for ($i = 1; $i <= $maxBreaks; $i++) {
            $breakHeaders["break_{$i}_start"] = "Break";
            $breakHeaders["break_{$i}_end"] = "Resume";
        }

        $endHeaders = [
            'clock_out_time' => 'Clock Out',
            'total_hours' => 'Total Hours',
            'total_breaks' => 'Total Breaks',
            'total_break_duration' => 'Total Break Time',
            'day_off' => 'Day Off',
            'absent' => 'Absent',
            'absent_total' => 'Absent Total',
            'overtime' => 'Overtime', // New overtime column
            'overtime_fees' => 'Overtime Fees', // New overtime fees column
            'status' => 'Status'
        ];

        return array_merge($baseHeaders, $breakHeaders, $endHeaders);
    }

    /**
     * Apply filters for CSV export (month-based)
     */
    private function applyFiltersForCsv($query, Request $request): void
    {
        $month = $request->get('month'); // Expected format: YYYY-MM
        $userId = $request->get('user_id');
        $status = $request->get('status');

        // Apply month filtering
        if ($month) {
            try {
                $monthDate = Carbon::createFromFormat('Y-m', $month, 'Asia/Tokyo');
                $startOfMonth = $monthDate->startOfMonth()->toDateString();
                $endOfMonth = $monthDate->copy()->endOfMonth()->toDateString();

                $query->whereDate('date', '>=', $startOfMonth)
                    ->whereDate('date', '<=', $endOfMonth);

            } catch (\Exception $e) {
                \Log::warning('Invalid month format in CSV export: ' . $month . ' - Error: ' . $e->getMessage());
                // Don't apply date filter if month is invalid
            }
        }

        // Apply user filter
        if ($userId && $userId !== 'all' && $userId !== '') {
            $query->where('user_id', $userId);
        }

        // Apply status filter
        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }
    }

    /**
     * Apply filters to the query (for index method)
     */
    private function applyFilters($query, Request $request): void
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $userId = $request->get('user_id');
        $status = $request->get('status');

        $today = Carbon::now('Asia/Tokyo')->toDateString();

        if ($startDate && $endDate) {
            $query->whereDate('attendances.date', '>=', $startDate)
                ->whereDate('attendances.date', '<=', $endDate);
        } elseif ($startDate) {
            $query->whereDate('attendances.date', '>=', $startDate);
        } elseif ($endDate) {
            $query->whereDate('attendances.date', '<=', $endDate);
        } else {
            $query->whereDate('attendances.date', $today);
        }

        if ($userId && $userId !== 'all') {
            $query->where('attendances.user_id', $userId);
        }

        if ($status && $status !== 'all') {
            $query->where('attendances.status', $status);
        }
    }

    private function calculateTotalBreakDuration($breakRecords): string
    {
        if ($breakRecords->isEmpty()) {
            return '00:00';
        }

        $totalMinutes = 0;

        foreach ($breakRecords as $break) {
            if ($break->break_start && $break->break_end) {
                $duration = $this->getBreakMinutes($break->break_start, $break->break_end);
                $totalMinutes += $duration;
            }
        }

        $hours = floor($totalMinutes / 60);
        $minutes = $totalMinutes % 60;

        return sprintf('%02d:%02d', $hours, $minutes);
    }

    private function getBreakMinutes($startTime, $endTime): int
    {
        try {
            $start = $this->cleanTimeString($startTime);
            $end = $this->cleanTimeString($endTime);

            $startMinutes = $this->timeStringToMinutes($start);
            $endMinutes = $this->timeStringToMinutes($end);

            $diff = $endMinutes - $startMinutes;

            if ($diff < 0) {
                $diff += (24 * 60);
            }

            return max(0, $diff);

        } catch (\Exception $e) {
            return 0;
        }
    }

    private function cleanTimeString($timeString): string
    {
        if (str_contains($timeString, 'T') || str_contains($timeString, ' ')) {
            $time = \Carbon\Carbon::parse($timeString)->format('H:i');
            return $time;
        }

        if (substr_count($timeString, ':') === 2) {
            return substr($timeString, 0, 5);
        }

        return $timeString;
    }

    private function timeStringToMinutes($timeString): int
    {
        $parts = explode(':', $timeString);
        $hours = (int)$parts[0];
        $minutes = (int)$parts[1];

        return ($hours * 60) + $minutes;
    }

    private function formatTimeForCsv($timeString): string
    {
        if (!$timeString) {
            return '';
        }

        try {
            if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $timeString)) {
                $cleanTime = substr($timeString, 0, 5);
                return \Carbon\Carbon::createFromFormat('H:i', $cleanTime)->format('h:i A');
            }

            if (preg_match('/^\d{2}:\d{2}$/', $timeString)) {
                return \Carbon\Carbon::createFromFormat('H:i', $timeString)->format('h:i A');
            }

            $datetime = \Carbon\Carbon::parse($timeString);
            return $datetime->setTimezone('Asia/Tokyo')->format('h:i A');
        } catch (\Exception $e) {
            return $timeString;
        }
    }

    private function formatMinutesToHours($totalMinutes): string
    {
        if (!$totalMinutes || $totalMinutes <= 0) {
            return '00:00';
        }

        $hours = floor($totalMinutes / 60);
        $minutes = $totalMinutes % 60;

        return sprintf('%02d:%02d', $hours, $minutes);
    }

    /**
     * Format status for CSV with proper logic
     */
    private function formatStatusForCsv(string $status, $attendanceId = null): string
    {
        // If there's no attendance record (placeholder), show 'Day Off'
        if ($attendanceId === null) {
            return 'Day Off';
        }

        // If there is an attendance record, use the actual status from database
        return match($status) {
            'work' => 'Working',
            'break' => 'On Break',
            'off' => 'Finished',
            'not_started' => 'Not Started',
            'leave' => 'On Leave',
            default => ucfirst($status)
        };
    }

    /**
     * Format status for CSV (legacy method)
     */
    private function formatStatus(string $status): string
    {
        return match($status) {
            'work' => 'Working',
            'break' => 'On Break',
            'off' => 'Clocked Out',
            'not_started' => 'Not Started',
            'leave' => 'On Leave',
            default => ucfirst($status)
        };
    }

    /**
     * Export data to CSV format with month header
     *
     * @param Collection $data
     * @param array $headers
     * @param string $filename
     * @param string $monthHeader
     * @return StreamedResponse
     */
    private function exportToCsvWithMonthHeader($data, array $headers, string $filename, string $monthHeader): StreamedResponse
    {
        $callback = function() use ($data, $headers, $monthHeader) {
            $file = fopen('php://output', 'w');

            // Add BOM for proper UTF-8 encoding in Excel
            fwrite($file, "\xEF\xBB\xBF");

            // Write month header as first row (centered across all columns)
            $monthRow = array_fill(0, count($headers), ''); // Create empty array with same length as headers
            $monthRow[0] = $monthHeader; // Put month in first column
            fputcsv($file, $monthRow);

            // Write empty row for spacing
            fputcsv($file, array_fill(0, count($headers), ''));

            // Write column headers
            fputcsv($file, array_values($headers));

            // Write data rows
            foreach ($data as $row) {
                $csvRow = [];
                foreach (array_keys($headers) as $key) {
                    $csvRow[] = $this->formatCsvValueEnhanced($row, $key);
                }
                fputcsv($file, $csvRow);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Format value for CSV output - Enhanced version that handles arrays/objects
     *
     * @param mixed $row
     * @param string $key
     * @return string
     */
    private function formatCsvValueEnhanced($row, string $key): string
    {
        // Handle nested object properties (e.g., 'user.name')
        $value = data_get($row, $key);

        if (is_null($value)) {
            return '';
        }

        // Handle arrays - convert to string representation
        if (is_array($value)) {
            // If it's a simple array, join with commas
            if (count($value) == count($value, COUNT_RECURSIVE)) {
                return implode(', ', $value);
            }
            // For complex arrays, return JSON representation
            return json_encode($value);
        }

        // Handle objects (except Carbon dates)
        if (is_object($value) && !($value instanceof \Carbon\Carbon)) {
            // Try to convert to string, fallback to JSON
            if (method_exists($value, '__toString')) {
                return (string) $value;
            }
            return json_encode($value);
        }

        // Handle datetime formatting
        if ($this->isDateTimeFieldEnhanced($key) && $value) {
            return $this->formatDateTimeEnhanced($value);
        }

        // Handle boolean values
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        // Convert to string and clean up
        return (string) $value;
    }

    /**
     * Check if field is a datetime field - Enhanced version
     *
     * @param string $key
     * @return bool
     */
    private function isDateTimeFieldEnhanced(string $key): bool
    {
        $dateTimeFields = [
            'clock_in_time',
            'clock_out_time',
            'break_start',
            'break_end',
            'created_at',
            'updated_at'
        ];

        return in_array($key, $dateTimeFields) || str_contains($key, '_time') || str_contains($key, '_at');
    }

    /**
     * Format datetime for CSV - Enhanced version
     *
     * @param mixed $datetime
     * @return string
     */
    private function formatDateTimeEnhanced($datetime): string
    {
        try {
            if (is_string($datetime)) {
                // Handle time-only format (HH:MM:SS)
                if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $datetime)) {
                    return \Carbon\Carbon::createFromFormat('H:i:s', $datetime)->format('h:i A');
                }
                $datetime = \Carbon\Carbon::parse($datetime);
            }

            if ($datetime instanceof \Carbon\Carbon) {
                // If it's a time field, format as time only
                if (str_contains($datetime->toDateTimeString(), '1970-01-01') ||
                    str_contains($datetime->format('Y-m-d'), '1970-01-01')) {
                    return $datetime->format('h:i A');
                }

                return $datetime->format('h:i A');
            }

            return (string) $datetime;
        } catch (\Exception $e) {
            return (string) $datetime;
        }
    }

    /**
     * Get leave request information for a specific user and date
     */
    private function getLeaveRequestInfo($userId, $date): ?array
    {
        $leaveRequest = LeaveRequest::where('user_id', $userId)
            ->where('status', 'approved')
            ->where(function($query) use ($date) {
                $query->where('leave_date', $date)
                      ->orWhere(function($subQuery) use ($date) {
                          $subQuery->where('leave_start', '<=', $date)
                                   ->where('leave_end', '>=', $date);
                      });
            })
            ->first();

        if (!$leaveRequest) {
            return null;
        }

        $reasonLabel = $leaveRequest->reason_label ?? ucfirst(str_replace('_', ' ', $leaveRequest->reason));

        if ($leaveRequest->type === 'day') {
            // Day leave - calculate total days
            $totalDays = $leaveRequest->total_days ?? 1;
            return [
                'reason' => $reasonLabel,
                'total' => $totalDays . ' day' . ($totalDays > 1 ? 's' : ''),
                'type' => 'day'
            ];
        } else {
            // Hour leave - calculate total hours
            $startHour = $leaveRequest->leave_start_hour ?? '09:00';
            $endHour = $leaveRequest->leave_end_hour ?? '17:00';

            try {
                $start = Carbon::createFromFormat('H:i', $startHour);
                $end = Carbon::createFromFormat('H:i', $endHour);
                $totalMinutes = $end->diffInMinutes($start);
                $totalHours = $this->formatMinutesToHours($totalMinutes);
            } catch (\Exception $e) {
                $totalHours = 'N/A';
            }

            return [
                'reason' => $reasonLabel,
                'total' => $totalHours,
                'type' => 'hour'
            ];
        }
    }

    /**
     * Format time for CSV showing only time (no date) - Improved version
     */
    private function formatTimeOnlyForCsv($timeString): string
    {
        if (!$timeString || empty(trim($timeString))) {
            return '';
        }

        try {
            // Clean the input string
            $timeString = trim($timeString);

            // Handle time-only format (HH:MM:SS) - remove seconds
            if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $timeString)) {
                $cleanTime = substr($timeString, 0, 5); // Get HH:MM only
                $carbon = \Carbon\Carbon::createFromFormat('H:i', $cleanTime);
                return $carbon->format('h:i A');
            }

            // Handle time-only format (HH:MM)
            if (preg_match('/^\d{2}:\d{2}$/', $timeString)) {
                $carbon = \Carbon\Carbon::createFromFormat('H:i', $timeString);
                return $carbon->format('h:i A');
            }

            // Handle datetime strings with various formats
            // This covers: YYYY-MM-DD HH:MM:SS, YYYY-MM-DDTHH:MM:SS, etc.
            if (strpos($timeString, ' ') !== false || strpos($timeString, 'T') !== false) {
                $datetime = \Carbon\Carbon::parse($timeString);
                return $datetime->format('h:i A'); // Extract only time part
            }

            // Handle any other Carbon-parseable datetime format
            $datetime = \Carbon\Carbon::parse($timeString);

            // Check if this is just a time (year would be current year if just time was parsed)
            if ($datetime->year == now()->year && $datetime->month == now()->month && $datetime->day == now()->day) {
                // Likely just a time was parsed, so format as time only
                return $datetime->format('h:i A');
            }

            // Otherwise extract time from the datetime
            return $datetime->format('h:i A');

        } catch (\Exception $e) {
            // Log the error for debugging
            \Log::warning("Error formatting time for CSV: {$timeString} - Error: " . $e->getMessage());

            // Try to extract time using regex as fallback
            if (preg_match('/(\d{1,2}):(\d{2})/', $timeString, $matches)) {
                $hour = (int)$matches[1];
                $minute = (int)$matches[2];
                $ampm = $hour >= 12 ? 'PM' : 'AM';
                $displayHour = $hour == 0 ? 12 : ($hour > 12 ? $hour - 12 : $hour);
                return sprintf('%d:%02d %s', $displayHour, $minute, $ampm);
            }

            return ''; // Return empty string if all parsing fails
        }
    }

    private function generateFilename(Request $request): string
    {
        $parts = ['attendances'];

        $month = $request->get('month'); // Format: YYYY-MM
        $userId = $request->get('user_id');
        $status = $request->get('status');

        // Add month to filename
        if ($month) {
            // Convert YYYY-MM to readable format
            try {
                $monthDate = Carbon::createFromFormat('Y-m', $month);
                $monthName = $monthDate->format('Y_M'); // e.g., 2024_Aug
                $parts[] = $monthName;
            } catch (\Exception $e) {
                $parts[] = $month; // Use as-is if parsing fails
            }
        } else {
            // Fallback to current month
            $currentMonth = Carbon::now('Asia/Tokyo')->format('Y_M');
            $parts[] = $currentMonth;
        }

        // Add user filter if specified
        if ($userId && $userId !== 'all' && $userId !== '') {
            // Get user name for better filename
            try {
                $user = User::find($userId);
                $userName = $user ? str_replace(' ', '_', $user->name) : 'user_' . $userId;
                $parts[] = $userName;
            } catch (\Exception $e) {
                $parts[] = 'user_' . $userId;
            }
        } else {
            $parts[] = 'all_employees';
        }

        // Add status filter if specified and not 'all'
        if ($status && $status !== 'all') {
            $parts[] = $status;
        }

        return implode('_', $parts) . '.csv';
    }
}
