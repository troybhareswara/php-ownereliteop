<?php

namespace App\Services;

use App\Models\Property;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class PropertyService
{
    public const SAFE_THUMBNAIL_REGEX = '#^/uploads/properties/[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*\.(?:jpe?g|png|webp|gif|avif|bmp)$#i';

    private const MIME_EXTENSION_MAP = [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/avif' => 'avif',
        'image/bmp' => 'bmp',
        'image/x-ms-bmp' => 'bmp',
    ];

    public static function isSafeThumbnailPath(?string $path): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        if (str_contains($path, '..') || str_contains($path, '\\') || str_contains($path, "\0")) {
            return false;
        }

        return preg_match(self::SAFE_THUMBNAIL_REGEX, $path) === 1;
    }

    public static function resolveSafeUploadPath(?string $thumbnailPath): ?string
    {
        if (! is_string($thumbnailPath) || trim($thumbnailPath) === '') {
            return null;
        }

        $normalized = '/'.ltrim(trim($thumbnailPath), '/');
        if (! self::isSafeThumbnailPath($normalized)) {
            return null;
        }

        $baseDir = realpath(public_path('uploads/properties'));
        if ($baseDir === false) {
            return null;
        }

        $filename = basename($normalized);
        $fullPath = realpath($baseDir.DIRECTORY_SEPARATOR.$filename);
        if ($fullPath === false || ! is_file($fullPath)) {
            return null;
        }

        if (! str_starts_with($fullPath, $baseDir.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $fullPath;
    }

    public function storeThumbnail(UploadedFile $file): string
    {
        if (! $file->isValid()) {
            throw new RuntimeException('Uploaded photo is invalid.');
        }

        $directory = public_path('uploads/properties');
        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $mime = strtolower((string) $file->getMimeType());
        if (! isset(self::MIME_EXTENSION_MAP[$mime])) {
            throw new RuntimeException('Unsupported image format.');
        }

        $extension = self::MIME_EXTENSION_MAP[$mime];
        $filename = Str::uuid()->toString().'.'.$extension;
        $targetPath = $directory.DIRECTORY_SEPARATOR.$filename;

        if (! $this->reencodeImageWithoutExif($file->getPathname(), $targetPath, $extension)) {
            $file->move($directory, $filename);
        }

        return '/uploads/properties/'.$filename;
    }

    private function reencodeImageWithoutExif(string $sourcePath, string $targetPath, string $extension): bool
    {
        if (! in_array($extension, ['jpg', 'png', 'webp'], true) || ! function_exists('imagecreatefromstring')) {
            return false;
        }

        $raw = @file_get_contents($sourcePath);
        if ($raw === false || $raw === '') {
            return false;
        }

        $image = @imagecreatefromstring($raw);
        if (! $image) {
            return false;
        }

        $saved = false;
        try {
            if ($extension === 'jpg') {
                $saved = @imagejpeg($image, $targetPath, 88);
            } elseif ($extension === 'png') {
                imagealphablending($image, false);
                imagesavealpha($image, true);
                $saved = @imagepng($image, $targetPath, 6);
            } elseif ($extension === 'webp' && function_exists('imagewebp')) {
                imagealphablending($image, false);
                imagesavealpha($image, true);
                $saved = @imagewebp($image, $targetPath, 85);
            }
        } finally {
            imagedestroy($image);
        }

        return $saved && is_file($targetPath);
    }

    public function deleteFileIfExists(?string $thumbnailPath): void
    {
        $fullPath = self::resolveSafeUploadPath($thumbnailPath);
        if ($fullPath === null) {
            return;
        }

        File::delete($fullPath);
    }

    public function create(array $data, ?UploadedFile $thumbnail = null): Property
    {
        $thumbnailPath = $data['thumbnail_path'] ?? null;
        if ($thumbnailPath !== null && $thumbnailPath !== '' && ! self::isSafeThumbnailPath($thumbnailPath)) {
            throw new RuntimeException('Invalid thumbnail path.');
        }

        if ($thumbnail !== null) {
            $thumbnailPath = $this->storeThumbnail($thumbnail);
        }

        $ownerIds = collect($data['owner_ids'] ?? (isset($data['owner_id']) ? [$data['owner_id']] : []))
            ->filter(fn ($id) => is_string($id) && trim($id) !== '')
            ->map(fn (string $id) => trim($id))
            ->unique()
            ->values()
            ->all();

        $property = Property::create([
            'name' => trim($data['name']),
            'address' => trim($data['address']),
            'owner_id' => $ownerIds[0] ?? $data['owner_id'],
            'thumbnail_path' => $thumbnailPath,
        ]);

        if ($ownerIds !== []) {
            $property->syncOwners($ownerIds);
        }

        return $property->fresh(['owner', 'owners']);
    }

    public function update(Property $property, array $data, ?UploadedFile $thumbnail = null, bool $removeThumbnail = false): Property
    {
        $oldPath = $property->thumbnail_path;
        $newPath = $oldPath;

        if ($thumbnail !== null) {
            // Store new file first before removing old file
            $newPath = $this->storeThumbnail($thumbnail);
            if ($oldPath && $oldPath !== $newPath) {
                $this->deleteFileIfExists($oldPath);
            }
        } elseif ($removeThumbnail) {
            $this->deleteFileIfExists($oldPath);
            $newPath = null;
        } elseif (! empty($data['thumbnail_path']) && $data['thumbnail_path'] !== $oldPath) {
            if (! self::isSafeThumbnailPath($data['thumbnail_path'])) {
                throw new RuntimeException('Invalid thumbnail path.');
            }

            if ($oldPath) {
                $this->deleteFileIfExists($oldPath);
            }
            $newPath = $data['thumbnail_path'];
        }

        $ownerIds = null;
        if (array_key_exists('owner_ids', $data) && is_array($data['owner_ids'])) {
            $ownerIds = collect($data['owner_ids'])
                ->filter(fn ($id) => is_string($id) && trim($id) !== '')
                ->map(fn (string $id) => trim($id))
                ->unique()
                ->values()
                ->all();
        } elseif (! empty($data['owner_id'])) {
            $ownerIds = [trim((string) $data['owner_id'])];
        }

        $primaryOwnerId = $property->owner_id;
        if ($ownerIds !== null && $ownerIds !== []) {
            $primaryOwnerId = in_array($property->owner_id, $ownerIds, true)
                ? $property->owner_id
                : $ownerIds[0];
        }

        $property->update([
            'name' => array_key_exists('name', $data) ? trim($data['name']) : $property->name,
            'address' => array_key_exists('address', $data) ? trim($data['address']) : $property->address,
            'owner_id' => $primaryOwnerId,
            'thumbnail_path' => $newPath,
        ]);

        if ($ownerIds !== null && $ownerIds !== []) {
            $property->syncOwners($ownerIds);
        }

        return $property->fresh(['owner', 'owners']);
    }

    public function delete(Property $property): void
    {
        $this->deleteFileIfExists($property->thumbnail_path);
        $property->bookings()->delete();
        $property->delete();
    }

    public function deleteThumbnailsForOwner(User $owner): void
    {
        Property::query()
            ->ownedBy($owner->id)
            ->get()
            ->each(function (Property $property) use ($owner): void {
                $property->owners()->detach($owner->id);

                $nextOwnerId = $property->owners()->value('users.id');
                if ($nextOwnerId) {
                    if ($property->owner_id === $owner->id) {
                        $property->forceFill(['owner_id' => $nextOwnerId])->saveQuietly();
                    }

                    return;
                }

                $this->deleteFileIfExists($property->thumbnail_path);
            });
    }
}
