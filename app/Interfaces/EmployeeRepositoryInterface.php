<?php

namespace App\Interfaces;

use Illuminate\Http\Request;
use App\Models\System\Employee;

interface EmployeeRepositoryInterface
{
    public function index(Request $request);

    public function store(Request $request);

    public function update(Request $request, Employee $employee);

    public function delete(Employee $employee);
}
