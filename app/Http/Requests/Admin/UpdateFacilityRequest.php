<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isCottage = $this->route('facility')->isCottage();

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'exclusions' => ['nullable', 'string', 'max:5000'],
            'base_capacity' => [Rule::requiredIf(! $isCottage), 'required_with:max_capacity', 'nullable', 'integer', 'min:1'],
            'max_capacity' => [Rule::requiredIf(! $isCottage), 'required_with:base_capacity', 'nullable', 'integer', 'min:1', 'gte:base_capacity'],
            'is_listed' => ['boolean'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'captions' => ['nullable', 'array'],
            'captions.*' => ['nullable', 'string', 'max:120'],
        ];
    }
}
