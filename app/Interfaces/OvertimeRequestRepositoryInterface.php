<?php

namespace App\Interfaces;

use Illuminate\Http\Request;
use App\Models\System\OverTimeRequest;

interface OvertimeRequestRepositoryInterface
{
    public function index(Request $request);

    public function store(Request $request);

    public function update(Request $request, OverTimeRequest $overtimeRequest);

    public function delete(OverTimeRequest $overtimeRequest);

    public function status(Request $request, OverTimeRequest $overtimeRequest);
}
