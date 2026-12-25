<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppTicker extends Model
{
    protected $fillable = [
        'message_ga',
        'message_en',
        'link_url',
        'is_active',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function editor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
