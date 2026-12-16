<?php

namespace App\Http\Requests;

use App\Services\PropertyService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        $hasOwnerIds = $this->has('owner_ids') || $this->has('ownerIds');
        $hasSingleOwnerId = $this->has('owner_id') || $this->has('ownerId');

        if ($hasOwnerIds) {
            $rawOwnerIds = $this->input('owner_ids', $this->input('ownerIds'));
            $ownerIds = collect(is_array($rawOwnerIds) ? $rawOwnerIds : [])
                ->filter(fn ($id) => is_string($id) && trim($id) !== '')
                ->map(fn (string $id) => trim($id))
                ->unique()
                ->values()
                ->all();

            $merge['owner_ids'] = $ownerIds;

            $singleOwnerId = is_string($this->input('owner_id', $this->input('ownerId')))
                ? trim((string) $this->input('owner_id', $this->input('ownerId')))
                : '';

            if ($singleOwnerId !== '' && in_array($singleOwnerId, $ownerIds, true)) {
                $merge['owner_id'] = $singleOwnerId;
            } elseif ($ownerIds !== []) {
                $merge['owner_id'] = $ownerIds[0];
            }
        } elseif ($hasSingleOwnerId) {
            $singleOwnerId = is_string($this->input('owner_id', $this->input('ownerId')))
                ? trim((string) $this->input('owner_id', $this->input('ownerId')))
                : '';

            $merge['owner_id'] = $singleOwnerId;
            $merge['owner_ids'] = $singleOwnerId !== '' ? [$singleOwnerId] : [];
        }

        if ($this->has('thumbnailPath') && ! $this->has('thumbnail_path')) {
            $merge['thumbnail_path'] = $this->input('thumbnailPath');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'address' => ['sometimes', 'required', 'string'],
            'owner_ids' => ['sometimes', 'required', 'array', 'min:1'],
            'owner_ids.*' => ['required', 'string', 'distinct', Rule::exists('users', 'id')->where('role', 'CLIENT')],
            'owner_id' => ['sometimes', 'required', 'string', Rule::exists('users', 'id')->where('role', 'CLIENT')],
            'thumbnail' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif,avif,bmp', 'max:10240'],
            'thumbnail_path' => ['nullable', 'string', 'max:255', 'regex:'.PropertyService::SAFE_THUMBNAIL_REGEX],
            'remove_thumbnail' => ['nullable', 'boolean'],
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
