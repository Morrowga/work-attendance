<?php

namespace App\Http\Requests\System;

use Illuminate\Foundation\Http\FormRequest;

class ExpenseActionRequest extends FormRequest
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
            'type' => ['required', 'string', 'in:transportation,purchases/other'],
            'amount' => ['required', 'numeric', 'min:0'],
            'summary' => ['required', 'string'],
            'method' => ['nullable', 'string'],
        ];
    }
}
