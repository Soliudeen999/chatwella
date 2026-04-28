<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255', 'regex:/^[A-Z][a-z]+\s[A-Z][a-z]+(?:\s[A-Z][a-z]+)?$/'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::default()],
            'dob' => ['sometimes', 'date_format:Y-m-d'],
            'gender' => ['sometimes', 'string', 'in:male,female,other'],
            'phone' => ['sometimes', 'string', 'regex:/^(\+\d{1,3}[- ]?)?\d{10}$/'],
            'address' => ['sometimes', 'string', 'max:255'],

            'business.name' => ['required', 'string', 'max:255'],
            'business.email' => ['sometimes', 'string', 'max:255'],

        ];
    }
}
