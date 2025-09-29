<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Http\Request;
use App\Models\System\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\System\OverTimeRequest;
use App\Interfaces\OvertimeRequestRepositoryInterface;

class OvertimeRequestRepository implements OvertimeRequestRepositoryInterface
{
    public function index(Request $request)
    {
        try {
            $overtimeRequests = OverTimeRequest::orderBy('created_at', 'DESC')
                            ->with('user')
                            ->paginate(10);

            return $overtimeRequests;

        } catch (\Exception $e) {

            return $e->getMessage();

        }
    }
    public function store(Request $request)
    {
        // try {
            $overtimeRequest = OverTimeRequest::create($request->merge(['user_id' => Auth::id()])->all());

            return $overtimeRequest;

        // } catch (\Exception $e) {

        //     return $e->getMessage();

        // }
    }

    public function update(Request $request, OverTimeRequest $overtimeRequest)
    {
        DB::beginTransaction();

        try {
            if($overtimeRequest)
            {
                $overtimeRequest->update($request->all());

                DB::commit();

                return [];

            }

            return [];

        } catch (\Exception $e) {
            DB::rollback();

            return $e->getMessage();
        }
    }

    public function delete(OverTimeRequest $overtimeRequest)
    {
        try {
            if($overtimeRequest)
            {
                $overtimeRequest->delete();
            }

            return [];

        } catch (\Exception $e) {

            return $e->getMessage();
        }
    }

    public function status(Request $request, OvertimeRequest $overtimeRequest)
    {
        $overtimeRequest->status = $request->status;
        $overtimeRequest->save();

        return [
            'success' => true,
            'message' => 'Overtime Request ' . ($overtimeRequest->status == 'approved' ? 'approved' : 'canceled')  .' successfully.'
        ];
    }
}
