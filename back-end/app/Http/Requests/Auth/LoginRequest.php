<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $identifier = trim((string) $this->input('email'));
            // The field carries an email or a username; only emails are
            // case-insensitive, so a username is left exactly as typed.
            $this->merge([
                'email' => str_contains($identifier, '@') ? mb_strtolower($identifier) : $identifier,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email or username is required.',
            'password.required' => 'Password is required.',
        ];
    }
}
