<?php

namespace App\Http\Requests\System;

use Illuminate\Foundation\Http\FormRequest;

class AccountingActionRequest extends FormRequest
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
            'employee_id' => 'required|integer|exists:employees,id',
            'year' => 'required|integer|min:2020|max:2030',
            'month' => 'required|integer|min:1|max:12',
            'file' => 'required|file|max:102400', // 100MB max - no MIME type check
            'slip_type' => 'nullable|string|max:50',
        ];
    }

    public function messages(): array
    {
        return [
            'employee_id.required' => 'Employee is required.',
            'file.required' => 'Please select a file to upload.',
            'file.max' => 'File size cannot exceed 100MB.',
        ];
    }
}
