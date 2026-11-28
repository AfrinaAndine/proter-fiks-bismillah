<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('employees.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company_email' => [
                'required', 'email', 'max:255',
                Rule::unique('employees', 'company_email'),
                Rule::unique('users', 'email'),
            ],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'exists:roles,id'],
        ];
    }
}
