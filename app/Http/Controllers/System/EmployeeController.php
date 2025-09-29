<?php

namespace App\Http\Controllers\System;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\System\Project;
use App\Models\System\Employee;
use App\Http\Controllers\Controller;
use App\Interfaces\EmployeeRepositoryInterface;
use App\Http\Requests\System\EmployeeActionRequest;

class EmployeeController extends Controller
{
    private EmployeeRepositoryInterface $employeeRepository;

    public function __construct(EmployeeRepositoryInterface $employeeRepository)
    {
        $this->employeeRepository = $employeeRepository;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if (!hasPermission('view-employees')) {
            return redirect()->back()->with('error', 'You have no permission to view employees.');
        }

        $employees = $this->employeeRepository->index($request);

        return Inertia::render('system/employees/Index', [
            "employees" => $employees
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (!hasPermission('create-employees')) {
            return redirect()->back()->with('error', 'You have no permission to create employees.');
        }

        $projects = Project::all();

        return Inertia::render('system/employees/Create',[
            "projects" => $projects,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(EmployeeActionRequest $request)
    {
        if (!hasPermission('create-employees')) {
            return redirect()->back()->with('error', 'You have no permission to create employees.');
        }

        $this->employeeRepository->store($request);

        return redirect()->route('employees.index');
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
    public function edit(Employee $employee)
    {
        if (!hasPermission('edit-employees')) {
            return redirect()->back()->with('error', 'You have no permission to edit employees.');
        }

        $projects = Project::all();

        $employee->load(['user', 'projects']);

        return Inertia::render('system/employees/Edit', [
            "employee" => $employee,
            "projects" => $projects,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(EmployeeActionRequest $request, Employee $employee)
    {
        if (!hasPermission('edit-employees')) {
            return redirect()->back()->with('error', 'Unauthorized');
        }

        $updateEmployee = $this->employeeRepository->update($request, $employee);

        return redirect()->route('employees.index')->with('success', 'Form submitted successfully');

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Employee $employee)
    {
        if (!hasPermission('delete-employees')) {
            return redirect()->back()->with('error', 'You have no permission to delete employees.');
        }

        $deleteEmployee = $this->employeeRepository->delete($employee);

        return redirect()->back();
    }
}
