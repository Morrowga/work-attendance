<?php

namespace App\Models\System;

use App\Models\System\Project;
use Illuminate\Database\Eloquent\Model;

class Comparison extends Model
{
    protected $table = "comparisons";

    protected $fillable =  ['user_id', 'hourly', 'project_id', 'month', 'year', 'date', 'total_planned_hours', 'total_actual_hours'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
