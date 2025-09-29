<?php

namespace App\Models\System;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use SoftDeletes;

    protected $table = "attendances";

    protected $fillable = [
        'user_id',
        'date',
        'clock_in',
        'clock_in_time',
        'clock_in_description',
        'clock_out',
        'clock_out_time',
        'clock_out_description',
        'status',
        'total_hours',
        'total_breaks'
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'clock_in' => 'boolean',
        'clock_out' => 'boolean',
        'total_hours' => 'decimal:2',
        'total_breaks' => 'integer'
    ];

    // Add breaking_hours to appends array
    protected $appends = ['breaking_hours'];

    /**
     * Relationship with user
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'attendance_projects', 'attendance_id', 'project_id')
            ->withPivot('hours');
    }

    /**
     * Relationship with break records
     */
    public function breakRecords()
    {
        return $this->hasMany(BreakRecord::class, 'attendance_id');
    }

    /**
     * Calculate total break time in minutes from break records
     */
    public function getBreakingHoursAttribute(): int
    {
        $totalBreakMinutes = 0;

        foreach ($this->breakRecords as $breakRecord) {
            // Use the existing getDurationInMinutes method from BreakRecord
            $duration = $breakRecord->getDurationInMinutes();

            if ($duration !== null) {
                $totalBreakMinutes += $duration;
            }
        }

        return $totalBreakMinutes;
    }
    /**
     * Get status label in English
     */
    public function getStatusLabelAttribute(): string
    {
        $statusMap = [
            'work' => 'Working',
            'break' => 'On Break',
            'off' => 'Clocked Out',
            'not_started' => 'Not Started'
        ];

        return $statusMap[$this->status] ?? 'Unknown';
    }

    /**
     * Check if user is currently working
     */
    public function isWorking(): bool
    {
        return $this->status === 'work';
    }

    /**
     * Check if user is on break
     */
    public function isOnBreak(): bool
    {
        return $this->status === 'break';
    }

    /**
     * Check if user has clocked out
     */
    public function isClockedOut(): bool
    {
        return $this->status === 'off';
    }

    /**
     * Check if user has finished their day (clocked out)
     */
    public function hasFinished(): bool
    {
        return $this->clock_out === true || $this->status === 'off';
    }

    /**
     * Check if there's an ongoing break
     */
    public function hasOngoingBreak(): bool
    {
        return $this->breakRecords()->whereNull('break_end')->exists();
    }

    /**
     * Get current ongoing break record
     */
    public function getCurrentBreak()
    {
        return $this->breakRecords()->whereNull('break_end')->first();
    }

    /**
     * Scope for today's records
     */
    public function scopeToday($query)
    {
        return $query->whereDate('date', Carbon::today('Asia/Tokyo'));
    }

    /**
     * Scope for specific user
     */
    public function scopeForUser($query, string $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for specific date
     */
    public function scopeForDate($query, string $date)
    {
        return $query->whereDate('date', $date);
    }

    /**
     * Scope for working status
     */
    public function scopeWorking($query)
    {
        return $query->where('status', 'work');
    }

    /**
     * Scope for on break status
     */
    public function scopeOnBreak($query)
    {
        return $query->where('status', 'break');
    }
}
