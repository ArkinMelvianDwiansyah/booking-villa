<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillaPhoto extends Model
{
    protected $fillable = [
        'villa_id',
        'path',
        'thumb_path',
        'alt_text',
        'urutan',
        'is_cover',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_cover' => 'boolean',
        ];
    }

    public function villa(): BelongsTo
    {
        return $this->belongsTo(Villa::class);
    }
}
