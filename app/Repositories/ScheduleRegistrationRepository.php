<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\System\ScheduleRegistration;
use App\Interfaces\ScheduleRegistrationRepositoryInterface;

class ScheduleRegistrationRepository implements ScheduleRegistrationRepositoryInterface
{
    public function index()
    {
        try {
            $schedules = ScheduleRegistration::with('project')->orderBy('created_at', 'DESC')->paginate(10);

            return $schedules;

        } catch (\Exception $e) {

            return $e->getMessage();

        }
    }

    public function store(Request $request)
    {
        try {
            $schedules = $request->schedules;

            if(is_array($schedules) && count($schedules) > 0)
            {
                foreach($schedules as $schedule){
                    ScheduleRegistration::create($schedule);
                }
            }

            return [];

        } catch (\Exception $e) {

            return $e->getMessage();

        }
    }

    public function update(Request $request, ScheduleRegistration $scheduleRegistration)
    {
        DB::beginTransaction();

        try {
            if($scheduleRegistration)
            {
                $scheduleRegistration->update($request->all());

                DB::commit();

                return [];

            }

            return [];

        } catch (\Exception $e) {
            DB::rollback();

            return $e->getMessage();
        }
    }

    public function delete(ScheduleRegistration $scheduleRegistration)
    {
        try {
            if($scheduleRegistration)
            {
                $scheduleRegistration->delete();
            }

            return [];

        } catch (\Exception $e) {

            return $e->getMessage();
        }
    }

}
