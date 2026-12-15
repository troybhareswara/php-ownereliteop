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

    public function storeThumbnail(UploadedFile $file): string
    {
        if (! $file->isValid()) {
            throw new RuntimeException($file->getErrorMessage() ?: 'Uploaded photo is invalid.');
        }

        $directory = public_path('uploads/properties');
        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $mime = strtolower((string) $file->getMimeType());
        $extension = self::MIME_EXTENSION_MAP[$mime]
            ?? strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');

        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $filename = Str::uuid()->toString().'.'.$extension;
        $file->move($directory, $filename);

        return '/uploads/properties/'.$filename;
    }

    public function deleteFileIfExists(?string $thumbnailPath): void
    {
        if (! $thumbnailPath) {
            return;
        }

        $relative = ltrim($thumbnailPath, '/');
        if (! str_starts_with($relative, 'uploads/properties/')) {
            return;
        }

        $fullPath = public_path($relative);
        if (File::isFile($fullPath)) {
            File::delete($fullPath);
        }
    }

    public function create(array $data, ?UploadedFile $thumbnail = null): Property
    {
        $thumbnailPath = $data['thumbnail_path'] ?? null;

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
