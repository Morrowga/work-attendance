<?php

namespace App\Http\Controllers\System;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\System\Project;
use App\Http\Controllers\Controller;
use App\Models\System\ScheduleRegistration;
use App\Interfaces\ScheduleRegistrationRepositoryInterface;
use App\Http\Requests\System\ScheduleRegistrationActionRequest;
use App\Http\Requests\System\ScheduleRegistrationUpdateRequest;

class ScheduleRegistrationController extends Controller
{
    private ScheduleRegistrationRepositoryInterface $scheduleRegistrationRepository;

    public function __construct(ScheduleRegistrationRepositoryInterface $scheduleRegistrationRepository)
    {
        $this->scheduleRegistrationRepository = $scheduleRegistrationRepository;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
         $schedules = $this->scheduleRegistrationRepository->index();

        return Inertia::render('system/schedule-registrations/Index', [
            "schedules" => $schedules
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $projects = Project::get();

        return Inertia::render('system/schedule-registrations/Create', [
            "projects" => $projects
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ScheduleRegistrationActionRequest $request)
    {
        $this->scheduleRegistrationRepository->store($request);

        return redirect()->route('schedule-registrations.index');
    }

    /**
     * Display the specified resource.
     */
    // public function show(string $id)
    // {
    //     //
    // }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ScheduleRegistration $scheduleRegistration)
    {
        $projects = Project::get();

        $scheduleRegistration->load('project');

        return Inertia::render('system/schedule-registrations/Edit', [
            "schedule" => $scheduleRegistration,
            "projects" => $projects
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ScheduleRegistrationUpdateRequest $request, ScheduleRegistration $scheduleRegistration)
    {
        $updateSchedule = $this->scheduleRegistrationRepository->update($request, $scheduleRegistration);

        return redirect()->route('schedule-registrations.index')->with('success', 'Form submitted successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ScheduleRegistration $scheduleRegistration)
    {
        $deleteSchedule = $this->scheduleRegistrationRepository->delete($scheduleRegistration);

        return redirect()->back();
    }
}
