<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Programme extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'status',
        'is_featured',
        'comments_enabled',
        'messages_enabled',
        'cover_image_path',
        'artwork_path',
        'playlist_url',
        'podcast_url',
        'rss_url',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'comments_enabled' => 'boolean',
        'messages_enabled' => 'boolean',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(ProgrammeTranslation::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            ProgrammeCategory::class,
            'programme_category'
        );
    }

    public function scheduleSlots(): HasMany
    {
        return $this->hasMany(ScheduleSlot::class);
    }

    public function translation(?string $locale = null): ?ProgrammeTranslation
    {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', 'ga')
            ?? $this->translations->first();
    }

    public function getTitleAttribute(): string
    {
        return $this->translation()?->title
            ?? "Programme #{$this->id}";
    }
    public function presenters(): BelongsToMany
    {
        return $this->belongsToMany(
            Presenter::class,
            'presenter_programme'
        );
    }

}
