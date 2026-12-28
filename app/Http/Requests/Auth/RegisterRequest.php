<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'country_code' => ['required', Rule::exists('countries', 'iso2')->where('is_active', true)],
            'account_type' => ['required', Rule::in(User::MARKETPLACE_ROLES)],
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
            'ref' => ['nullable', 'string', 'max:16'],
        ];
    }
}
