<?php

namespace App\Models\System;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class BreakRecord extends Model
{
    protected $table = "break_records";

    protected $fillable =  [
        'attendance_id',
        'break_start',
        'break_end'
    ];

    protected $casts = [
        'break_start' => 'datetime',
        'break_end' => 'datetime',
    ];

    /**
     * Relationship with attendance
     */
    public function attendance()
    {
        return $this->belongsTo(Attendance::class, 'attendance_id');
    }

    /**
     * Check if break is ongoing
     */
    public function isOngoing(): bool
    {
        return is_null($this->break_end);
    }

    /**
     * Check if break is completed
     */
    public function isCompleted(): bool
    {
        return !is_null($this->break_end);
    }

    /**
     * Get break duration in minutes
     */
    public function getDurationInMinutes(): ?int
    {
        if (!$this->break_end) {
            return null; // Break is ongoing
        }

        $start = Carbon::parse($this->break_start);
        $end = Carbon::parse($this->break_end);

        return $start->diffInMinutes($end);
    }

    /**
     * Get formatted break start time
     */
    public function getFormattedBreakStartAttribute(): string
    {
        return Carbon::parse($this->break_start)->format('H:i');
    }

    /**
     * Get formatted break end time
     */
    public function getFormattedBreakEndAttribute(): ?string
    {
        if (!$this->break_end) {
            return null;
        }

        return Carbon::parse($this->break_end)->format('H:i');
    }

    /**
     * Get formatted duration
     */
    public function getFormattedDurationAttribute(): string
    {
        $minutes = $this->getDurationInMinutes();

        if ($minutes === null) {
            return 'Ongoing';
        }

        if ($minutes === 0) {
            return '0 minutes';
        }

        $hours = floor($minutes / 60);
        $remainingMinutes = $minutes % 60;

        if ($hours === 0) {
            return "{$remainingMinutes} minutes";
        } elseif ($remainingMinutes === 0) {
            return "{$hours} " . ($hours === 1 ? 'hour' : 'hours');
        } else {
            return "{$hours}h {$remainingMinutes}m";
        }
    }

    /**
     * Scope for ongoing breaks
     */
    public function scopeOngoing($query)
    {
        return $query->whereNull('break_end');
    }

    /**
     * Scope for completed breaks
     */
    public function scopeCompleted($query)
    {
        return $query->whereNotNull('break_end');
    }

    /**
     * Scope for specific attendance
     */
    public function scopeForAttendance($query, $attendanceId)
    {
        return $query->where('attendance_id', $attendanceId);
    }
}
