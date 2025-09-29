<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;

    protected $table = "projects";

    protected $fillable =  [
        'project_name',
        'project_code',
        'budget_amount',
        'status'
    ];

    public function scheduleRegistrations()
    {
        return $this->hasMany(ScheduleRegistration::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($project) {
            $project->scheduleRegistrations()->delete();
        });

        static::restoring(function ($project) {
            $project->scheduleRegistrations()->withTrashed()->restore();
        });
    }
}
