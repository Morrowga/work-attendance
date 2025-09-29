<?php

namespace App\Http\Requests\System;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\System\ScheduleRegistration;
use Illuminate\Validation\Validator;

class ScheduleRegistrationUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'planned_hours' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'working_days' => ['required', 'integer', 'min:1'],
            'total_holidays' => ['required', 'integer', 'min:0'],
            'total_hours' => ['required', 'numeric', 'min:0.5'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $scheduleRegistration = $this->route('schedule_registration'); // Get the schedule ID from route parameter
            $startDate = $this->input('start_date');
            $endDate = $this->input('end_date');

            if (!$startDate || !$endDate || !$scheduleRegistration) {
                return;
            }

            $currentSchedule = $scheduleRegistration;

            if (!$currentSchedule) {
                $validator->errors()->add('start_date', 'Schedule record not found.');
                return;
            }

            // Check for overlap with OTHER existing database records (excluding current record)
            $this->validateDateOverlapWithDatabase($validator, $currentSchedule, $startDate, $endDate);
        });
    }

    /**
     * Validate date overlap with existing database records (excluding current record)
     */
    private function validateDateOverlapWithDatabase(Validator $validator, ScheduleRegistration $currentSchedule, string $startDate, string $endDate): void
    {
        $existingOverlap = ScheduleRegistration::where('project_id', $currentSchedule->project_id)
            ->where('id', '!=', $currentSchedule->id) // Exclude current record
            ->where(function ($query) use ($startDate, $endDate) {
                // Standard overlap detection: two ranges overlap if start1 <= end2 && end1 >= start2
                $query->where('start_date', '<=', $endDate)
                      ->where('end_date', '>=', $startDate);
            })
            ->first();

        // Debug: Log the overlap check
        \Log::info('Overlap Check Debug', [
            'current_schedule_id' => $currentSchedule->id,
            'current_project_id' => $currentSchedule->project_id,
            'new_start_date' => $startDate,
            'new_end_date' => $endDate,
            'existing_overlap_found' => $existingOverlap ? $existingOverlap->toArray() : null,
            'query_sql' => ScheduleRegistration::where('project_id', $currentSchedule->project_id)
                ->where('id', '!=', $currentSchedule->id)
                ->where(function ($query) use ($startDate, $endDate) {
                    $query->where('start_date', '<=', $endDate)
                          ->where('end_date', '>=', $startDate);
                })->toSql()
        ]);

        if ($existingOverlap) {
            $suggestedStartDate = date('Y-m-d', strtotime($existingOverlap->end_date . ' +1 day'));

            $validator->errors()->add(
                'start_date',
                "The date range {$startDate} to {$endDate} overlaps with an existing schedule (ID: {$existingOverlap->id}) from {$existingOverlap->start_date} to {$existingOverlap->end_date}. Consider starting from {$suggestedStartDate}."
            );
        }
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'start_date.required' => 'Start date is required.',
            'start_date.date' => 'Start date must be a valid date.',
            'start_date.date_format' => 'Start date must be in Y-m-d format.',
            'end_date.required' => 'End date is required.',
            'end_date.date' => 'End date must be a valid date.',
            'end_date.date_format' => 'End date must be in Y-m-d format.',
            'end_date.after_or_equal' => 'End date must be after or equal to start date.',
            'planned_hours.required' => 'Planned hours per day is required.',
            'planned_hours.numeric' => 'Planned hours must be a valid number.',
            'planned_hours.min' => 'Planned hours must be at least 0.5 hours.',
            'planned_hours.max' => 'Planned hours cannot exceed 24 hours per day.',
            'working_days.required' => 'Working days is required.',
            'working_days.integer' => 'Working days must be a valid integer.',
            'working_days.min' => 'Working days must be at least 1 day.',
            'total_holidays.required' => 'Total holidays is required.',
            'total_holidays.integer' => 'Total holidays must be a valid integer.',
            'total_holidays.min' => 'Total holidays cannot be negative.',
            'total_hours.required' => 'Total hours is required.',
            'total_hours.numeric' => 'Total hours must be a valid number.',
            'total_hours.min' => 'Total hours must be at least 0.5 hours.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'start_date' => 'start date',
            'end_date' => 'end date',
            'planned_hours' => 'planned hours per day',
            'working_days' => 'working days',
            'total_holidays' => 'total holidays',
            'total_hours' => 'total hours',
        ];
    }
}
