<?php

namespace App\Http\Controllers\System;

use App\Models\User;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\System\LeaveRequest;
use App\Http\Controllers\Controller;
use App\Interfaces\AttendanceRepositoryInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    private AttendanceRepositoryInterface $attendanceRepository;

    public function __construct(AttendanceRepositoryInterface $attendanceRepository)
    {
        $this->attendanceRepository = $attendanceRepository;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if (!hasPermission('view-attendances')) {
            return redirect()->back()->with('error', 'You have no permission to view attendances.');
        }

        $attendances = $this->attendanceRepository->index($request);
        return Inertia::render('system/attendances/Index', [
            "attendances" => $attendances,
            "users" => User::whereHas('roles', function($query) {
                $query->where('name', 'employee');
            })->with('employee')->get()
        ]);
    }

    public function attendanceManual(Request $request)
    {
        if (!hasPermission('edit-attendances')) {
            return redirect()->back()->with('error', 'You have no permission to view attendances.');
        }

        $result = $this->attendanceRepository->attendanceManual($request);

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

    public function leaveRequests()
    {
        if (!hasPermission('view-leaverequests')) {
            return redirect()->back()->with('error', 'You have no permission to view leave requests.');
        }

        $leave_requests = $this->attendanceRepository->leaveRequests();

        return Inertia::render('system/attendances/leave-requests/Index', [
            "leave_requests" => $leave_requests
        ]);
    }

    public function approveOrReject(LeaveRequest $leaveRequest, Request $request)
    {
        if (!hasPermission('edit-leaverequests')) {
            return redirect()->back()->with('error', 'You have no permission to edit leave requests.');
        }

        $result = $this->attendanceRepository->approveOrReject($request->status, $request->reason ?? null,  $leaveRequest);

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

    public function csv(Request $request): StreamedResponse
    {
        $result = $this->attendanceRepository->csv($request);

        return $result;
    }
}
