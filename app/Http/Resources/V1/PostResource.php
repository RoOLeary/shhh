<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $locale = $request->query('locale', 'ga');
        $translation = $this->resource->translation($locale);

        return [
            'id' => $this->id,
            'locale' => $translation?->locale,
            'slug' => $translation?->slug,
            'title' => $translation?->title,
            'subtitle' => $translation?->subtitle,
            'excerpt' => $translation?->excerpt,

            'content' => $this->when(
                $request->route()->getActionMethod() === 'show',
                fn () => $translation?->content
            ),

            'image_url' => $this->featured_image_path
                ? Storage::disk(
                    config('filesystems.media_disk', 'public')
                )->url($this->featured_image_path)
                : null,

            'image_alt' => $translation?->image_alt,
            'image_credit' => $this->image_credit,
            'is_featured' => $this->is_featured,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
