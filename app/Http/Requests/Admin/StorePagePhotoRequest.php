<?php

namespace App\Http\Requests\Admin;

use App\Enums\PagePhotoCollection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePagePhotoRequest extends FormRequest
{
    protected $errorBag = 'photoUpload';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'collection' => ['required', Rule::enum(PagePhotoCollection::class)],
            'images' => ['required', 'array', 'min:1', 'max:'.PagePhotoCollection::MAX_UPLOAD_BATCH],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'title' => ['nullable', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'images' => 'photos',
            'images.*' => 'photo',
        ];
    }

    protected function getRedirectUrl(): string
    {
        $collection = PagePhotoCollection::tryFrom($this->string('collection')->toString()) ?? PagePhotoCollection::Gallery;

        return route('admin.photos.index', ['collection' => $collection->value, 'upload' => 1]).'#upload';
    }
}
