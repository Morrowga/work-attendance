<?php

namespace App\Interfaces;

use Illuminate\Http\Request;
use App\Models\System\ScheduleRegistration;

interface ScheduleRegistrationRepositoryInterface
{
    public function index();

    public function store(Request $request);

    public function update(Request $request, ScheduleRegistration $scheduleRegistration);

    public function delete(ScheduleRegistration $scheduleRegistration);
}
