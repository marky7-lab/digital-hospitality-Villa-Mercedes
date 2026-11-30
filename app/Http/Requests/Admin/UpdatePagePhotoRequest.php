<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePagePhotoRequest extends FormRequest
{
    protected $errorBag = 'photoEdit';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['sort_order' => 'position'];
    }

    protected function getRedirectUrl(): string
    {
        $photo = $this->route('page_photo');

        return route('admin.photos.index', ['collection' => $photo->collection->value, 'photo' => $photo->id]).'#photo-'.$photo->id;
    }
}
