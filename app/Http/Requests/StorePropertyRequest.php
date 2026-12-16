<?php

namespace App\Http\Requests;

use App\Services\PropertyService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rawOwnerIds = $this->input('owner_ids', $this->input('ownerIds'));
        $rawSingleOwnerId = $this->input('owner_id', $this->input('ownerId'));

        $ownerIds = collect(is_array($rawOwnerIds) ? $rawOwnerIds : [])
            ->filter(fn ($id) => is_string($id) && trim($id) !== '')
            ->map(fn (string $id) => trim($id))
            ->unique()
            ->values()
            ->all();

        $singleOwnerId = is_string($rawSingleOwnerId) ? trim($rawSingleOwnerId) : '';

        if ($ownerIds === [] && $singleOwnerId !== '') {
            $ownerIds = [$singleOwnerId];
        }

        if ($singleOwnerId === '' && $ownerIds !== []) {
            $singleOwnerId = $ownerIds[0];
        }

        $this->merge([
            'owner_ids' => $ownerIds,
            'owner_id' => $singleOwnerId,
            'thumbnail_path' => $this->input('thumbnail_path', $this->input('thumbnailPath')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'address' => ['required', 'string'],
            'owner_ids' => ['required', 'array', 'min:1'],
            'owner_ids.*' => ['required', 'string', 'distinct', Rule::exists('users', 'id')->where('role', 'CLIENT')],
            'owner_id' => ['required', 'string', Rule::exists('users', 'id')->where('role', 'CLIENT')],
            'thumbnail' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif,avif,bmp', 'max:10240'],
            'thumbnail_path' => ['nullable', 'string', 'max:255', 'regex:'.PropertyService::SAFE_THUMBNAIL_REGEX],
        ];
    }

    public function messages(): array
    {
        $serverLimit = ini_get('upload_max_filesize') ?: '2M';

        return [
            'owner_ids.required' => 'Please select at least one client owner.',
            'owner_ids.min' => 'Please select at least one client owner.',
            'thumbnail.image' => 'The selected file must be a valid image.',
            'thumbnail.mimes' => 'Unsupported image format. Allowed formats: JPG, JPEG, PNG, WebP, GIF, AVIF, BMP.',
            'thumbnail.max' => 'Image size must not exceed 10MB.',
            'thumbnail.uploaded' => "Failed to upload photo. File may exceed PHP server limit ({$serverLimit}). Please try a smaller image.",
        ];
    }
}
