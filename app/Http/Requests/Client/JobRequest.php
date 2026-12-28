<?php

namespace App\Http\Requests\Client;

use App\Enums\RequirementType;
use App\Models\Currency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Drop the empty requirement rows of the form.
        $this->merge(['requirements' => array_values(array_filter(
            (array) $this->input('requirements'), fn ($r) => filled($r['label'] ?? null),
        ))]);
    }

    public function rules(): array
    {
        $exponent = (int) (Currency::where('code', $this->input('currency_code'))->value('exponent') ?? 2);

        return [
            'title' => ['required', 'string', 'max:150'],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'currency_code' => ['required', Rule::exists('currencies', 'code')->where('is_active', true)],
            'reward' => ['required', "regex:/^\d{1,9}(\.\d{0,$exponent})?$/", 'numeric', 'gt:0'],
            'slots_total' => ['required', 'integer', 'between:1,100000'],
            'claim_minutes' => ['required', 'integer', 'between:5,10080'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'instructions' => ['required', 'string', 'max:5000'],
            'countries' => ['nullable', 'array'],
            'countries.*' => ['distinct', Rule::exists('countries', 'iso2')->where('is_active', true)],
            'requirements' => ['required', 'array', 'max:5'],
            'requirements.*.type' => ['required', Rule::enum(RequirementType::class)],
            'requirements.*.label' => ['required', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return ['requirements.required' => 'Add at least one proof requirement.'];
    }
}
