<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillaReview extends Model
{
    protected $fillable = [
        'villa_id',
        'nama_tamu',
        'rating',
        'komentar',
        'sumber',
        'tanggal_menginap',
        'is_featured',
        'is_published',
        'urutan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'tanggal_menginap' => 'date',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function villa(): BelongsTo
    {
        return $this->belongsTo(Villa::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_published', true)->where('is_featured', true);
    }
}
