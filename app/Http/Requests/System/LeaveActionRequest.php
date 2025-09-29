<?php

namespace App\Http\Requests\System;

use Illuminate\Foundation\Http\FormRequest;

class LeaveActionRequest extends FormRequest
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
   public function rules()
    {
        $rules = [
            'type' => ['required', 'in:day,hour'],
            'reason' => ['required', 'in:sick_leave,annual_leave,personal_leave,emergency_leave,maternity_leave,paternity_leave,bereavement_leave,compensatory_leave,other'],
            'description' => ['required', 'min:30']
        ];

        // Conditional validation based on type
        if (request('type') === 'day') {
            $rules['leave_start'] = ['required', 'date', 'after_or_equal:today'];
            $rules['leave_end'] = ['required', 'date', 'after_or_equal:leave_start'];
            $rules['leave_start_hour'] = ['nullable'];
            $rules['leave_end_hour'] = ['nullable'];
        } elseif (request('type') === 'hour') {
            $rules['leave_start_hour'] = ['required', 'date_format:H:i'];
            $rules['leave_end_hour'] = ['required', 'date_format:H:i', 'after:leave_start_hour'];
            $rules['leave_start'] = ['nullable'];
            $rules['leave_end'] = ['nullable'];
        } else {
            // Default nullable if type is not set
            $rules['leave_start'] = ['nullable'];
            $rules['leave_end'] = ['nullable'];
            $rules['leave_start_hour'] = ['nullable'];
            $rules['leave_end_hour'] = ['nullable'];
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'leave_start.required' => 'Start date is required for day leave.',
            'leave_end.required' => 'End date is required for day leave.',
            'leave_start.after_or_equal' => 'Start date cannot be in the past.',
            'leave_end.after_or_equal' => 'End date must be after or same as start date.',
            'leave_start_hour.required' => 'Start time is required for hourly leave.',
            'leave_end_hour.required' => 'End time is required for hourly leave.',
            'leave_start_hour.date_format' => 'Start time must be in HH:MM format.',
            'leave_end_hour.date_format' => 'End time must be in HH:MM format.',
            'leave_end_hour.after' => 'End time must be after start time.',
            'description.min' => 'Description must be at least 30 characters.',
            'reason.required' => 'Please select a leave reason.',
            'reason.in' => 'Please select a valid leave reason.',
            'type.required' => 'Please select a leave type.',
            'type.in' => 'Please select a valid leave type.',
        ];
    }
}
