<?php

namespace App\Http\Controllers\System;

use Carbon\Carbon;
use Inertia\Inertia;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use App\Traits\HolidayChecker;
use App\Http\Controllers\Controller;
use App\Models\System\OverTimeRequest;
use App\Http\Requests\System\OverTimeActionRequest;
use App\Interfaces\OvertimeRequestRepositoryInterface;

class OvertimeRequestController extends Controller
{
    use HolidayChecker;

    private OvertimeRequestRepositoryInterface $overtimeRequestRepository;

    public function __construct(OvertimeRequestRepositoryInterface $overtimeRequestRepository)
    {
        $this->overtimeRequestRepository = $overtimeRequestRepository;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if (!hasPermission('view-overtimerequests')) {
            return redirect()->back()->with('error', 'You have no permission to view overtime requests.');
        }

        $overtimeRequests = $this->overtimeRequestRepository->index($request);

        return Inertia::render('system/overtime-requests/Index', [
            "overtimes" => $overtimeRequests
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (!hasPermission('create-overtimerequests')) {
            return redirect()->back()->with('error', 'You have no permission to create overtime requests.');
        }

        return Inertia::render('system/overtime-requests/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(OverTimeActionRequest $request)
    {
        if (!hasPermission('create-overtimerequests')) {
            return redirect()->back()->with('error', 'You have no permission to create overtime requests.');
        }

        $this->overtimeRequestRepository->store($request);

        return redirect()->route('overtime-requests.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(OverTimeRequest $overtimeRequest)
    {
        if (!hasPermission('edit-overtimerequests')) {
            return redirect()->back()->with('error', 'You have no permission to edit overtime requests.');
        }

        $holidayInfo = $this->getHolidayInfoForPeriod($overtimeRequest->from, $overtimeRequest->to);

        return Inertia::render('system/overtime-requests/Show', [
            "overtimeRequest" => $overtimeRequest,
            "holidayInfo" => $holidayInfo,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(OverTimeRequest $overtimeRequest)
    {
        if (!hasPermission('edit-overtimerequests')) {
            return redirect()->back()->with('error', 'You have no permission to edit overtime requests.');
        }

        // Get holiday information for the overtime period
        $holidayInfo = $this->getHolidayInfoForPeriod($overtimeRequest->from, $overtimeRequest->to);

        return Inertia::render('system/overtime-requests/Edit', [
            "overtimeRequest" => $overtimeRequest,
            "holidayInfo" => $holidayInfo,
        ]);
    }

        /**
         * Get holiday information for a date period
         */
    private function getHolidayInfoForPeriod(string $fromDate, string $toDate): array
    {
        $from = Carbon::parse($fromDate);
        $to = Carbon::parse($toDate);

        $holidays = [];
        $weekends = [];
        $workingDays = [];

        // Create a period for each date in the range
        $period = CarbonPeriod::create($from->toDateString(), $to->toDateString());

        foreach ($period as $date) {
            $dateString = $date->toDateString();

            // Check if it's weekend
            if ($this->isWeekend($dateString)) {
                $weekends[] = [
                    'date' => $dateString,
                    'day_name' => $date->format('l'), // Saturday, Sunday
                    'formatted_date' => $date->format('M j, Y')
                ];
            }
            // Check if it's a Japan holiday
            elseif ($this->isJapanHoliday($dateString)) {
                $holidayName = $this->getHolidayName($dateString, 'japan');
                $holidays[] = [
                    'date' => $dateString,
                    'name' => $holidayName,
                    'formatted_date' => $date->format('M j, Y')
                ];
            }
            // Check if it's a Myanmar holiday
            elseif ($this->isMyanmarHoliday($dateString)) {
                $holidayName = $this->getHolidayName($dateString, 'myanmar');
                $holidays[] = [
                    'date' => $dateString,
                    'name' => $holidayName,
                    'formatted_date' => $date->format('M j, Y')
                ];
            }
            else {
                $workingDays[] = [
                    'date' => $dateString,
                    'formatted_date' => $date->format('M j, Y')
                ];
            }
        }

        return [
            'total_days' => $period->count(),
            'holidays' => $holidays,
            'weekends' => $weekends,
            'working_days' => $workingDays,
            'holiday_count' => count($holidays),
            'weekend_count' => count($weekends),
            'working_day_count' => count($workingDays)
        ];
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(OverTimeActionRequest $request, OverTimeRequest $overtimeRequest)
    {
        if (!hasPermission('edit-overtimerequests')) {
            return redirect()->back()->with('error', 'You have no permission to edit overtime requests.');
        }

        $updateOvertimeRequest = $this->overtimeRequestRepository->update($request, $overtimeRequest);

        return redirect()->route('overtime-requests.index')->with('success', 'Form submitted successfully');

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(OverTimeRequest $overtimeRequest)
    {
        if (!hasPermission('delete-overtimerequests')) {
            return redirect()->back()->with('error', 'You have no permission to delete overtime requests.');
        }

        $deleteOvertimeRequest = $this->overtimeRequestRepository->delete($overtimeRequest);

        return redirect()->back();
    }

    public function status(Request $request, OverTimeRequest $overtimeRequest)
    {
        if (!hasPermission('edit-overtimerequests')) {
            return redirect()->back()->with('error', 'You have no permission to edit overtime requests.');
        }

        $result = $this->overtimeRequestRepository->status($request, $overtimeRequest);

        if ($result['success']) {
            return redirect()->route('overtime-requests.index')->with('success', $result['message']);
        } else {
            return redirect()->route('overtime-requests.index')->withErrors([
                'success' => $result['message']
            ]);
        }
    }
}
