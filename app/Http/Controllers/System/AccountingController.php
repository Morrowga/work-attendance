<?php

namespace App\Http\Controllers\System;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Interfaces\AccountingRepositoryInterface;
use App\Http\Requests\System\AccountingActionRequest;

class AccountingController extends Controller
{

    private AccountingRepositoryInterface $accountingRepository;

    public function __construct(AccountingRepositoryInterface $accountingRepository)
    {
        $this->accountingRepository = $accountingRepository;
    }

    public function index(Request $request)
    {
        if (!hasPermission('view-accountings')) {
            return redirect()->back()->with('error', 'You have no permission to view employees.');
        }

        $result = $this->accountingRepository->index($request);

        if (!$result['success']) {
            return back()->withErrors(['message' => $result['message']]);
        }

        $employees = $this->accountingRepository->getAllEmployees();

        return Inertia::render('system/accountings/Index', [
            'employeeSlipsData' => $result['data'],
            'employees' => $employees['success'] ? $employees['data'] : [],
        ]);
    }

     public function upload(AccountingActionRequest $request)
    {
        // if (!hasPermission('create-accountings')) {
        //     return redirect()->back()->with('error', 'You have no permission to view employees.');
        // }

        $result = $this->accountingRepository->uploadSlip($request);

        if ($result['success']) {
            return response()->json($result);
        }

        return response()->json($result, 400);
    }
}
