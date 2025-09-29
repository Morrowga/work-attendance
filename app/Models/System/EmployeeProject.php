<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;

class EmployeeProject extends Model
{
    protected $table = "employee_projects";

    protected $fillable =  ['employee_user_id', 'project_id'];
}
