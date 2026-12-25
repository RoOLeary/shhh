<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProgrammeCategory extends Model
{
    public function translations(): HasMany
    {
        return $this->hasMany(ProgrammeCategoryTranslation::class);
    }

    public function programmes(): BelongsToMany
    {
        return $this->belongsToMany(
            Programme::class,
            'programme_category'
        );
    }

    public function translation(?string $locale = null): ?ProgrammeCategoryTranslation
    {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', 'ga')
            ?? $this->translations->first();
    }

    public function getNameAttribute(): string
    {
        return $this->translation()?->name
            ?? "Category #{$this->id}";
    }
}
