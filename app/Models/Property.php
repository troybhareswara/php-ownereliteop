<?php

namespace App\Models;

use App\Services\PropertyService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Property extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'address',
        'thumbnail_path',
        'owner_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $property): void {
            if (empty($property->id)) {
                $property->id = 'c'.Str::lower(Str::ulid()->toBase32());
            }
        });

        static::created(function (self $property): void {
            if (! empty($property->owner_id)) {
                $property->owners()->syncWithoutDetaching([$property->owner_id]);
            }
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'property_owner', 'property_id', 'user_id')
            ->withTimestamps()
            ->orderBy('users.name');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'property_id');
    }

    public function scopeOwnedBy(Builder $query, string $userId): Builder
    {
        return $query->where(function (Builder $q) use ($userId): void {
            $q->where('properties.owner_id', $userId)
                ->orWhereHas('owners', fn (Builder $oq) => $oq->where('users.id', $userId));
        });
    }

    public function isOwnedBy(User|string $user): bool
    {
        $userId = $user instanceof User ? $user->id : $user;
        if ($this->owner_id === $userId) {
            return true;
        }

        if ($this->relationLoaded('owners')) {
            return $this->owners->contains('id', $userId);
        }

        return $this->owners()->where('users.id', $userId)->exists();
    }

    /**
     * Sync many-to-many owners while keeping primary owner_id aligned.
     *
     * @param  array<int, mixed>  $ownerIds
     */
    public function syncOwners(array $ownerIds): void
    {
        $cleanIds = collect($ownerIds)
            ->filter(fn ($id) => is_string($id) && trim($id) !== '')
            ->map(fn (string $id) => trim($id))
            ->unique()
            ->values()
            ->all();

        if ($cleanIds === []) {
            return;
        }

        $primaryOwnerId = in_array($this->owner_id, $cleanIds, true)
            ? $this->owner_id
            : $cleanIds[0];

        if ($this->owner_id !== $primaryOwnerId) {
            $this->forceFill(['owner_id' => $primaryOwnerId])->saveQuietly();
        }

        $this->owners()->sync($cleanIds);
    }

    /**
     * Only return a public URL when the file actually exists inside uploads/properties.
     */
    public function thumbnailUrl(): ?string
    {
        if (PropertyService::resolveSafeUploadPath($this->thumbnail_path) === null) {
            return null;
        }

        return asset('uploads/properties/'.basename((string) $this->thumbnail_path));
    }
}
