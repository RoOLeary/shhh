<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Post extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'author_id',
        'status',
        'published_at',
        'is_featured',
        'no_index',
        'featured_image_path',
        'image_credit',
        'og_image_url',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'no_index' => 'boolean',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PostTranslation::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            PostCategory::class,
            'post_category'
        );
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            PostTag::class,
            'post_tag'
        );
    }

    public function translation(
        ?string $locale = null
    ): ?PostTranslation {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', 'ga')
            ?? $this->translations->first();
    }

    public function getTitleAttribute(): string
    {
        return $this->translation()?->title
            ?? "Post #{$this->id}";
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->whereIn('status', ['published', 'scheduled'])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
