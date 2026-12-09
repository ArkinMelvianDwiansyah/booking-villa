<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingNight extends Model
{
    protected $fillable = [
        'booking_id',
        'villa_id',
        'tanggal',
        'harga',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'harga' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function villa(): BelongsTo
    {
        return $this->belongsTo(Villa::class);
    }
}
