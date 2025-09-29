<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ScheduleRegistration extends Model
{
    use SoftDeletes;

    protected $table = "schedule_registrations";

    protected $fillable =  [
        'project_id',
        'start_date',
        'end_date',
        'planned_hours',
        'working_days',
        'total_holidays',
        'total_hours'
    ];

    protected $dates = ['deleted_at'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
