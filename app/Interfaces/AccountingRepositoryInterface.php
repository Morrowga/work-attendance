<?php

namespace App\Interfaces;

use Illuminate\Http\Request;
use App\Models\System\LeaveRequest;

interface AccountingRepositoryInterface
{
    public function index(Request $request);

    public function getAllEmployees();

    public function uploadSlip(Request $request);
}
