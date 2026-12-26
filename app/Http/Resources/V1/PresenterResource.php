<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PresenterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'role' => $this->role,
            'short_bio' => $this->short_bio,
            'bio' => $this->bio,
            'image_url' => $this->portrait_url,
            'is_featured' => $this->is_featured,
            'messages_enabled' => $this->messages_enabled,
            'social_links' => (object) ($this->social_links ?? []),

            'programmes' => $this->whenLoaded(
                'programmes',
                fn () => $this->programmes->map(fn ($programme) => [
                    'id' => $programme->id,
                    'title' => $programme->title,
                    'slug' => $programme->translation()?->slug,
                ])->values()
            ),

            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
