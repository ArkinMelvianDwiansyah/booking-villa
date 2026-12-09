<?php

namespace App\Models;

use App\Enums\PaymentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'booking_id',
        'jenis',
        'nominal',
        'tanggal_bayar',
        'rekening_tujuan',
        'bukti_path',
        'catatan',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => PaymentType::class,
            'nominal' => 'integer',
            'tanggal_bayar' => 'date',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
