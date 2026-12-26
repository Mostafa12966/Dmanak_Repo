<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ShopRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('owner_name')) {
            $this->merge(['owner_name' => trim((string) $this->input('owner_name'))]);
        }
        if ($this->has('owner_email')) {
            $this->merge(['owner_email' => mb_strtolower(trim((string) $this->input('owner_email')))]);
        }
        if ($this->has('owner_username')) {
            $this->merge(['owner_username' => trim((string) $this->input('owner_username'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:500'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'owner_name' => ['required', 'string', 'min:3', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_username' => ['sometimes', 'string', 'max:50', 'unique:users,username'],
            'owner_phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:255', Password::min(8)->letters()->numbers(), 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Shop name is required.',
            'address.required' => 'Shop address is required.',
            'phone.required' => 'Shop phone is required.',
            'owner_name.required' => 'Owner name is required.',
            'owner_email.required' => 'Owner email is required.',
            'owner_email.email' => 'Please provide a valid owner email address.',
            'owner_email.unique' => 'This email is already registered.',
            'owner_username.unique' => 'This username is already taken.',
            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Passwords do not match.',
        ];
    }
}
