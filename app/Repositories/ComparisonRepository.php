<?php

namespace App\Repositories;

use Carbon\Carbon;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\System\Attendance;
use App\Models\System\Comparison;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\System\ScheduleRegistration;
use App\Interfaces\ComparisonRepositoryInterface;

class ComparisonRepository implements ComparisonRepositoryInterface
{
    public function index(Request $request)
    {
        try {
            $month = $request->input('month', date('m'));
            $year = $request->input('year', date('Y'));

            // Create start and end dates for the month
            $startDate = Carbon::create($year, $month, 1);
            $endDate = $startDate->copy()->endOfMonth();

            // Get all employees with their relations
            $employees = User::with([
                'employee',
                'attendances' => function($query) use ($month, $year) {
                    $query->whereMonth('date', $month)
                          ->whereYear('date', $year)
                          ->with('projects');
                }
            ])->whereHas('employee')->get();

            $result = [];

            // Get current date to avoid processing future dates
            $today = Carbon::today();
            $endProcessDate = $endDate->lessThanOrEqualTo($today) ? $endDate : $today;

            // Loop through each day of the month (only up to today)
            for ($currentDate = $startDate->copy(); $currentDate <= $endProcessDate; $currentDate->addDay()) {
                $dateString = $currentDate->format('Y-m-d');

                $dayData = [
                    'date' => $dateString,
                    'employees' => [],
                    'total_project_stat' => []
                ];

                // Get schedules for this date
                $schedules = ScheduleRegistration::with('project')
                    ->where('start_date', '<=', $dateString)
                    ->where('end_date', '>=', $dateString)
                    ->get();

                // Loop through each employee for this day
                foreach ($employees as $user) {
                    $employeeData = [
                        'name' => $user->name,
                        'position' => $user->employee->position ?? '',
                        'department' => $user->employee->department ?? '',
                        'hourly' => $user->employee->hourly ?? 0,
                        'project_plans' => []
                    ];

                    // Get attendance for this specific date
                    $attendance = $user->attendances->filter(function($att) use ($dateString) {
                        $attDate = $att->date instanceof \Carbon\Carbon ? $att->date->format('Y-m-d') : $att->date;
                        return $attDate === $dateString;
                    })->first();

                    if ($attendance && $attendance->status === 'off') {
                        // Process all project plans
                        foreach ($attendance->projects as $project) {
                            // Get planned hours from schedule for this project
                            $schedule = $schedules->where('project_id', $project->id)->first();

                            // Only process projects that have a schedule
                            if ($schedule) {
                                // Get actual hours from pivot
                                $actualHours = round(($project->pivot->hours ?? 0) / 60, 2);
                                $plannedHours = $schedule->planned_hours ?? 0;

                                $employeeData['project_plans'][] = [
                                    'project_name' => $project->project_name ?? '',
                                    'actual_hour' => $actualHours,
                                    'planned_hour' => $plannedHours
                                ];

                                // Store individual project record in comparisons table
                                Comparison::updateOrCreate(
                                    [
                                        'user_id' => $user->id,
                                        'project_id' => $project->id,
                                        'date' => $dateString,
                                        'month' => $month,
                                        'year' => $year
                                    ],
                                    [
                                        'hourly' => $user->employee->hourly ?? 0,
                                        'total_planned_hours' => $plannedHours,
                                        'total_actual_hours' => $actualHours
                                    ]
                                );
                            }
                        }
                    }

                    $dayData['employees'][] = $employeeData;
                }

                // Get the project-wise totals for all users on this date
                $projectTotals = Comparison::with('project')
                    ->where('date', $dateString)
                    ->selectRaw('
                        project_id,
                        COALESCE(SUM(total_planned_hours), 0) as total_planned_hours,
                        COALESCE(SUM(total_actual_hours), 0) as total_actual_hours
                    ')
                    ->groupBy('project_id')
                    ->get();

                // Build project stats array
                $projectStats = [];
                foreach ($projectTotals as $projectTotal) {
                    $projectStats[] = [
                        'project_id' => $projectTotal->project_id,
                        'project_name' => $projectTotal->project->project_name ?? '',
                        'total_planned_hours' => round($projectTotal->total_planned_hours, 2),
                        'total_actual_hours' => round($projectTotal->total_actual_hours, 2)
                    ];
                }

                // Add project stats to the day data
                $dayData['total_project_stat'] = $projectStats;

                $result[] = $dayData;
            }

            return $result;

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
