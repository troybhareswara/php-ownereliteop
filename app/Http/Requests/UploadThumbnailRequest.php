<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadThumbnailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif,avif,bmp', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        $serverLimit = ini_get('upload_max_filesize') ?: '2M';

        return [
            'file.image' => 'The selected file must be a valid image.',
            'file.mimes' => 'Unsupported image format. Allowed formats: JPG, JPEG, PNG, WebP, GIF, AVIF, BMP.',
            'file.max' => 'Image size must not exceed 10MB.',
            'file.uploaded' => "Failed to upload photo. File may exceed PHP server limit ({$serverLimit}).",
        ];
    }
}
