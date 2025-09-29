<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\System\Employee;
use App\Mail\EmployeeRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Interfaces\EmployeeRepositoryInterface;

class EmployeeRepository implements EmployeeRepositoryInterface
{
    public function index(Request $request)
    {
        try {
            $query = Employee::query();

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                // Search in employee fields
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('employee_id', 'like', "%{$keyword}%")
                  // Search in related user email
                  ->orWhereHas('user', function ($userQuery) use ($keyword) {
                      $userQuery->where('email', 'like', "%{$keyword}%");
                  });
            });
        }

        $employees = $query->with('user')
                        ->orderBy('created_at', 'DESC')
                        ->paginate(10)
                        ->withQueryString();


        return $employees;

        } catch (\Exception $e) {

            return $e->getMessage();

        }
    }

    public function store(Request $request)
    {
        try {

            $password = Str::random(6);

            $user = User::create([
                "name" => $request->name,
                "email" => $request->email,
                "password" => $password,
                "lang" => $request->lang
                // "password" => Hash::make('password')
            ]);

            Mail::to($user->email)
            ->send(new EmployeeRegistration(
                name: $user->name,
                email: $user->email,
                password: $password,
            ));

            $user->assignRole('employee');

            $employee = Employee::create(array_merge($request->all(), [
                'user_id' => $user->id
            ]));

            if(is_array($request->project_ids) && count($request->project_ids) > 0)
            {
                $employee->projects()->sync($request->project_ids);
            }

            return [];

        } catch (\Exception $e) {

            return $e->getMessage();

        }
    }

    public function update(Request $request, Employee $employee)
    {
        DB::beginTransaction();

        try {
            if($employee)
            {
                $employee->load('user');

                $employee->update($request->all());

                $employee->user->update(['email' => $request->email, 'name' => $request->name, 'lang' => $request->lang]);

                $projectIds = $request->project_ids ?? [];
                $employee->projects()->sync($projectIds);

                DB::commit();

                return [];

            }

            return [];

        } catch (\Exception $e) {
            DB::rollback();

            return $e->getMessage();
        }
    }

    public function delete(Employee $employee)
    {
        try {
            if($employee)
            {
            }

            return '';

        } catch (\Exception $e) {

            return $e->getMessage();
        }
    }
}
