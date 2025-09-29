<?php

namespace App\Models\System;

use App\Models\User;
use Spatie\MediaLibrary\HasMedia;
use App\Models\System\EmployeeSlip;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model implements HasMedia
{
    use SoftDeletes, InteractsWithMedia;

    protected $table = "employees";

    protected $fillable =  ['name', 'hourly', 'user_id', 'employee_id', 'extra_hourly', 'position', 'department' ,'holiday'];

    protected $casts = [
        'hourly' => 'integer',
        'extra_hourly' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'employee_projects', 'employee_id', 'project_id');
    }

    public function slips()
    {
        return $this->hasMany(EmployeeSlip::class);
    }

    // Register media collections for organizing files
    // In Employee Model
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('slips');
    }
}
