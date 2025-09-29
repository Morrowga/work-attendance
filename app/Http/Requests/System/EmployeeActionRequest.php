<?php

namespace App\Http\Requests\System;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class EmployeeActionRequest extends FormRequest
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
        if($this->route('employee'))
        {
             return [
                "name" => ['required'],
                'email' => ['required', 'email', Rule::unique('users')->ignore($this->route('employee')->user->id)],
                "hourly" => ['required', 'numeric', 'min:0'],
                "employee_id" => ['required'],
            ];
        }

        return [
            "name" => ['required'],
            "email" => ['required', 'unique:users,email'],
            "hourly" => ['required']
        ];
    }
}
