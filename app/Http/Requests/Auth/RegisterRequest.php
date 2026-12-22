<?php

namespace App\Http\Requests\Auth;

use App\Rules\MaxBytes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Public endpoint: anyone may attempt to register.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize input before validation so that the unique check and the
     * stored value both use the lowercase email (users.email is utf8mb4_bin,
     * which compares case-sensitively).
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        if (is_string($this->input('email'))) {
            $normalized['email'] = Str::lower(trim($this->input('email')));
        }

        if (is_string($this->input('full_name'))) {
            $normalized['full_name'] = trim($this->input('full_name'));
        }

        if (is_string($this->input('phone'))) {
            $phone = trim($this->input('phone'));
            $normalized['phone'] = $phone === '' ? null : $phone;
        }

        $this->merge($normalized);
    }

    /**
     * Limits match the team-owned users table:
     * name varchar(100), email varchar(150), phone varchar(20).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'confirmed', new MaxBytes(72), Password::defaults()],

            // Public registration can never choose a role; it is always "customer".
            'role' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.prohibited' => 'The role field cannot be set during registration.',
        ];
    }
}
