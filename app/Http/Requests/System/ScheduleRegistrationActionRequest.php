<?php

namespace App\Http\Requests\System;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\System\ScheduleRegistration;
use Illuminate\Validation\Validator;

class ScheduleRegistrationActionRequest extends FormRequest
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
            'schedules' => ['required', 'array', 'min:1'],
            'schedules.*.project_id' => ['required', 'integer', 'exists:projects,id'],
            'schedules.*.start_date' => ['required', 'date', 'date_format:Y-m-d'],
            'schedules.*.end_date' => ['required', 'date', 'date_format:Y-m-d', 'after_or_equal:schedules.*.start_date'],
            'schedules.*.planned_hours' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'schedules.*.working_days' => ['required', 'integer', 'min:1'],
            'schedules.*.total_holidays' => ['required', 'integer', 'min:0'],
            'schedules.*.total_hours' => ['required', 'numeric', 'min:0.5'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $schedules = $this->input('schedules', []);

            foreach ($schedules as $index => $schedule) {
                if (!isset($schedule['project_id'], $schedule['start_date'], $schedule['end_date'])) {
                    continue;
                }

                // Check for overlap with existing database records
                $this->validateDateOverlapWithDatabase($validator, $schedule, $index);

                // Check for overlap within the current request batch
                $this->validateDateOverlapWithinBatch($validator, $schedules, $index);
            }
        });
    }

    /**
     * Validate date overlap with existing database records
     */
    private function validateDateOverlapWithDatabase(Validator $validator, array $schedule, int $index): void
    {
        $existingOverlap = ScheduleRegistration::where('project_id', $schedule['project_id'])
            ->where(function ($query) use ($schedule) {
                $query->where(function ($q) use ($schedule) {
                    // New start_date is within existing range
                    $q->where('start_date', '<=', $schedule['start_date'])
                      ->where('end_date', '>=', $schedule['start_date']);
                })->orWhere(function ($q) use ($schedule) {
                    // New end_date is within existing range
                    $q->where('start_date', '<=', $schedule['end_date'])
                      ->where('end_date', '>=', $schedule['end_date']);
                })->orWhere(function ($q) use ($schedule) {
                    // New range completely encompasses existing range
                    $q->where('start_date', '>=', $schedule['start_date'])
                      ->where('end_date', '<=', $schedule['end_date']);
                });
            })
            ->first();

        if ($existingOverlap) {
            $suggestedStartDate = date('Y-m-d', strtotime($existingOverlap->end_date . ' +1 day'));

            $validator->errors()->add(
                "schedules.{$index}.start_date",
                "The date range {$schedule['start_date']} to {$schedule['end_date']} overlaps with an existing schedule ({$existingOverlap->start_date} to {$existingOverlap->end_date}). Consider starting from {$suggestedStartDate}."
            );
        }
    }

    /**
     * Validate date overlap within the current request batch
     */
    private function validateDateOverlapWithinBatch(Validator $validator, array $schedules, int $currentIndex): void
    {
        $currentSchedule = $schedules[$currentIndex];

        foreach ($schedules as $compareIndex => $compareSchedule) {
            if ($currentIndex !== $compareIndex &&
                isset($compareSchedule['project_id']) &&
                $currentSchedule['project_id'] == $compareSchedule['project_id']) {

                // Check if dates overlap
                if ($this->datesOverlap(
                    $currentSchedule['start_date'],
                    $currentSchedule['end_date'],
                    $compareSchedule['start_date'],
                    $compareSchedule['end_date']
                )) {
                    $validator->errors()->add(
                        "schedules.{$currentIndex}.start_date",
                        "The date range {$currentSchedule['start_date']} to {$currentSchedule['end_date']} overlaps with another schedule in this request (schedule #{$compareIndex})."
                    );
                }
            }
        }
    }

    /**
     * Check if two date ranges overlap
     */
    private function datesOverlap($start1, $end1, $start2, $end2): bool
    {
        return !($end1 < $start2 || $start1 > $end2);
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'schedules.required' => 'At least one schedule is required.',
            'schedules.array' => 'Schedules must be an array.',
            'schedules.min' => 'At least one schedule is required.',
            'schedules.*.project_id.required' => 'Project ID is required for each schedule.',
            'schedules.*.project_id.integer' => 'Project ID must be a valid integer.',
            'schedules.*.project_id.exists' => 'The selected project does not exist.',
            'schedules.*.start_date.required' => 'Start date is required for each schedule.',
            'schedules.*.start_date.date' => 'Start date must be a valid date.',
            'schedules.*.start_date.date_format' => 'Start date must be in Y-m-d format.',
            'schedules.*.end_date.required' => 'End date is required for each schedule.',
            'schedules.*.end_date.date' => 'End date must be a valid date.',
            'schedules.*.end_date.date_format' => 'End date must be in Y-m-d format.',
            'schedules.*.end_date.after_or_equal' => 'End date must be after or equal to start date.',
            'schedules.*.planned_hours.required' => 'Planned hours per day is required for each schedule.',
            'schedules.*.planned_hours.numeric' => 'Planned hours must be a valid number.',
            'schedules.*.planned_hours.min' => 'Planned hours must be at least 0.5 hours.',
            'schedules.*.planned_hours.max' => 'Planned hours cannot exceed 24 hours per day.',
            'schedules.*.working_days.required' => 'Working days is required for each schedule.',
            'schedules.*.working_days.integer' => 'Working days must be a valid integer.',
            'schedules.*.working_days.min' => 'Working days must be at least 1 day.',
            'schedules.*.total_holidays.required' => 'Total holidays is required for each schedule.',
            'schedules.*.total_holidays.integer' => 'Total holidays must be a valid integer.',
            'schedules.*.total_holidays.min' => 'Total holidays cannot be negative.',
            'schedules.*.total_hours.required' => 'Total hours is required for each schedule.',
            'schedules.*.total_hours.numeric' => 'Total hours must be a valid number.',
            'schedules.*.total_hours.min' => 'Total hours must be at least 0.5 hours.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'schedules.*.project_id' => 'project',
            'schedules.*.start_date' => 'start date',
            'schedules.*.end_date' => 'end date',
            'schedules.*.planned_hours' => 'planned hours per day',
            'schedules.*.working_days' => 'working days',
            'schedules.*.total_holidays' => 'total holidays',
            'schedules.*.total_hours' => 'total hours',
        ];
    }
}
