<?php

namespace App\Http\Requests\Admin;

use App\Enums\FacilityType;
use App\Models\FacilityType as FacilityTypeModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorized by middleware
    }

    public function rules(): array
    {
        $isCottage = FacilityTypeModel::whereKey($this->integer('facility_type_id'))->value('slug') === FacilityType::Cottage->value;

        return [
            'name' => ['required', 'string', 'max:255'],
            'facility_type_id' => ['required', 'integer', 'exists:facility_types,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'exclusions' => ['nullable', 'string', 'max:5000'],
            'base_capacity' => [Rule::requiredIf(! $isCottage), 'required_with:max_capacity', 'nullable', 'integer', 'min:1'],
            'max_capacity' => [Rule::requiredIf(! $isCottage), 'required_with:base_capacity', 'nullable', 'integer', 'min:1', 'gte:base_capacity'],
            'is_active' => ['boolean'],
            'is_listed' => ['boolean'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ];
    }
}
