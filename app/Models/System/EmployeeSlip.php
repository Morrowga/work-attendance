<?php

namespace App\Models\System;

use Spatie\MediaLibrary\HasMedia;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\InteractsWithMedia;

class EmployeeSlip extends Model implements HasMedia
{
     use InteractsWithMedia;

    protected $fillable = [
        'employee_id',
        'year',
        'month',
        'slip_type',
        'file_name',
        'file_size',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    // Custom path for media files
   // In EmployeeSlip Model
     public function registerMediaCollections(): void
    {
        $this->addMediaCollection('slip_files')
            ->singleFile();
    }

    // Generate custom path: employee_id/year/month/
    public function getMediaPath(): string
    {
        return "employee_slips/{$this->employee_id}/{$this->year}/" . str_pad($this->month, 2, '0', STR_PAD_LEFT);
    }
}
