<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProgrammeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $translation = $this->resource->translation('ga');

        $disk = Storage::disk(
            config('filesystems.media_disk', 'public')
        );

        return [
            'id' => $this->id,
            'status' => $this->status,

            'slug' => $translation?->slug,
            'title' => $translation?->title,
            'subtitle' => $translation?->subtitle,
            'excerpt' => $translation?->excerpt,
            'description' => $translation?->description,

            'is_featured' => (bool) $this->is_featured,
            'comments_enabled' => (bool) $this->comments_enabled,
            'messages_enabled' => (bool) $this->messages_enabled,

            'artwork_path' => $this->artwork_path,
            'cover_image_path' => $this->cover_image_path,

            'artwork_url' => $this->artwork_path
                ? $disk->url($this->artwork_path)
                : null,

            'cover_image_url' => $this->cover_image_path
                ? $disk->url($this->cover_image_path)
                : null,

            'categories' => $this->categories->map(function ($category) {
                $translation = $category->translations
                    ->firstWhere('locale', 'ga')
                    ?? $category->translations->first();

                return [
                    'id' => $category->id,
                    'name' => $translation?->name ?? '',
                    'slug' => $translation?->slug,
                ];
            })->values(),

            'presenters' => $this->presenters->map(fn ($presenter) => [
                'id' => $presenter->id,
                'name' => $presenter->name,
                'slug' => $presenter->slug,
                'image_url' => $presenter->portrait_url,
            ])->values(),

            'translations' => $this->translations,

            'playlist_url' => $this->playlist_url,
            'podcast_url' => $this->podcast_url,
            'rss_url' => $this->rss_url,

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
