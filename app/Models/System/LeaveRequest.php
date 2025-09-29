<?php

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class LeaveRequest extends Model
{
    use SoftDeletes;

    protected $table = "leave_requests";

    protected $fillable = [
        'user_id',
        'leave_date',
        'leave_start',
        'leave_end',
        'leave_start_hour',
        'leave_end_hour',
        'reason',
        'description',
        'status',
        'type',
        'requested_at',
        'approved_at',
        'rejection_reason'
    ];

    protected $casts = [
        'leave_start' => 'date:Y-m-d',        // This will return "2025-08-14"
        'leave_end' => 'date:Y-m-d',          // This will return "2025-08-14"
        'leave_date' => 'date:Y-m-d',         // This will return "2025-08-14"
        'requested_at' => 'datetime',
        'approved_at' => 'datetime'
    ];

    /**
     * Relationship with user
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * Get total leave days
     */
    public function getTotalDaysAttribute(): int
    {
        $start = Carbon::parse($this->leave_start);
        $end = Carbon::parse($this->leave_end);

        return $start->diffInDays($end) + 1;
    }

    /**
     * Get formatted leave period
     */
    public function getFormattedPeriodAttribute(): string
    {
        $start = Carbon::parse($this->leave_start)->format('M d, Y');
        $end = Carbon::parse($this->leave_end)->format('M d, Y');

        if ($this->leave_start === $this->leave_end) {
            return $start;
        }

        return "{$start} - {$end}";
    }

    /**
     * Get reason label
     */
    public function getReasonLabelAttribute(): string
    {
        $reasons = [
            'sick_leave' => 'Sick Leave',
            'annual_leave' => 'Annual Leave',
            'personal_leave' => 'Personal Leave',
            'emergency_leave' => 'Emergency Leave',
            'maternity_leave' => 'Maternity Leave',
            'paternity_leave' => 'Paternity Leave',
            'bereavement_leave' => 'Bereavement Leave',
            'compensatory_leave' => 'Compensatory Leave',
            'other' => 'Other'
        ];

        return $reasons[$this->reason] ?? ucfirst(str_replace('_', ' ', $this->reason));
    }

    /**
     * Get status label
     */
    public function getStatusLabelAttribute(): string
    {
        return ucfirst($this->status);
    }

    /**
     * Check if leave is pending
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if leave is approved
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Check if leave is rejected
     */
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Check if leave is cancelled
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Scope for pending requests
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for approved requests
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope for specific user
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope for date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->where(function($q) use ($startDate, $endDate) {
            $q->whereBetween('leave_start', [$startDate, $endDate])
              ->orWhereBetween('leave_end', [$startDate, $endDate])
              ->orWhere(function($subQuery) use ($startDate, $endDate) {
                  $subQuery->where('leave_start', '<=', $startDate)
                           ->where('leave_end', '>=', $endDate);
              });
        });
    }
}
