<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAdmin = $request->user()?->isAdmin() ?? false;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'thumbnailPath' => $this->thumbnail_path,
            'thumbnailUrl' => $this->thumbnailUrl(),
            'ownerId' => $this->when($isAdmin, $this->owner_id),
            'owner' => $this->when($isAdmin, fn () => UserResource::make($this->whenLoaded('owner'))),
            'ownerIds' => $this->when(
                $isAdmin && $this->relationLoaded('owners'),
                fn () => $this->owners->pluck('id')->values()->all()
            ),
            'owners' => $this->when($isAdmin, fn () => UserResource::collection($this->whenLoaded('owners'))),
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }
}
