<?php

namespace App\Http\Requests\Auth;

use App\Rules\MaxBytes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if (is_string($this->input('email'))) {
            $normalized['email'] = Str::lower(trim($this->input('email')));
        }

        if (is_string($this->input('code'))) {
            $normalized['code'] = trim($this->input('code'));
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:150'],
            'code' => ['required', 'digits:4'],
            'password' => ['required', 'string', 'confirmed', new MaxBytes(72), Password::defaults()],
        ];
    }
}
