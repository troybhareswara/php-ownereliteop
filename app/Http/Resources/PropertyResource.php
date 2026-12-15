<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'thumbnailPath' => $this->thumbnail_path,
            'thumbnailUrl' => $this->thumbnailUrl(),
            'ownerId' => $this->owner_id,
            'owner' => UserResource::make($this->whenLoaded('owner')),
            'ownerIds' => $this->whenLoaded('owners', fn () => $this->owners->pluck('id')->values()->all()),
            'owners' => UserResource::collection($this->whenLoaded('owners')),
            'createdAt' => $this->created_at?->toISOString(),
            'updatedAt' => $this->updated_at?->toISOString(),
        ];
    }
}
