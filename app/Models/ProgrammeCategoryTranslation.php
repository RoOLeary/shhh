<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgrammeCategoryTranslation extends Model
{
    protected $fillable = [
        'locale',
        'name',
        'slug',
        'description',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            ProgrammeCategory::class,
            'programme_category_id'
        );
    }
}
