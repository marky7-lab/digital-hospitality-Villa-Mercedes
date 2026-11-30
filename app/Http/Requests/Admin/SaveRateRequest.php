<?php

namespace App\Http\Requests\Admin;

use App\Enums\RateType;
use App\Enums\RateUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('unit'))) {
            $this->merge(['unit' => RateUnit::normalize($this->input('unit'))]);
        }
    }

    public function authorize(): bool
    {
        return true; // Authorized by middleware
    }

    public function rules(): array
    {
        return [
            'facility_id' => $this->routeIs('admin.rates.store-selected')
                ? ['required', 'integer', Rule::exists('facilities', 'id')->withoutTrashed()]
                : ['exclude'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(RateType::values())],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99', 'decimal:0,2'],
            'unit' => ['required', 'string', Rule::enum(RateUnit::class)],
            'effective_from' => ['exclude_unless:type,'.RateType::Seasonal->value, 'required', 'date'],
            'effective_until' => ['exclude_unless:type,'.RateType::Seasonal->value, 'required', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.min' => 'Enter a rate of at least ₱0.01.',
            'amount.decimal' => 'Enter no more than two decimal places.',
            'effective_until.after_or_equal' => 'The effective until date must be on or after the effective from date.',
        ];
    }
}
