<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostTagTranslation extends Model
{
    protected $fillable = [
        'locale',
        'name',
        'slug',
        'description',
    ];

    public function tag(): BelongsTo
    {
        return $this->belongsTo(PostTag::class, 'post_tag_id');
    }
}
