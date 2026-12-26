<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Presenter extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'role',
        'short_bio',
        'bio',
        'portrait_path',
        'social_links',
        'status',
        'is_featured',
        'messages_enabled',
    ];

    protected $hidden = [
        'email',
    ];

    protected $casts = [
        'social_links' => 'array',
        'is_featured' => 'boolean',
        'messages_enabled' => 'boolean',
    ];

    public function programmes(): BelongsToMany
    {
        return $this->belongsToMany(
            Programme::class,
            'presenter_programme'
        );
    }

    public function getPortraitUrlAttribute(): ?string
    {
        if (!$this->portrait_path) {
            return null;
        }

        return Storage::disk(
            config('filesystems.media_disk', 'public')
        )->url($this->portrait_path);
    }
}
