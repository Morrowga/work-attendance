<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;

class AttendanceProject extends Model
{
    protected $table = "attendance_projects";

    protected $fillable =  ['project_id', 'attendance_id', 'hours'];
}
