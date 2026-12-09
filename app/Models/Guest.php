<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nama',
        'wa_number',
        'email',
        'kota',
        'catatan',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->orderByDesc('created_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(GuestDocument::class)->orderByDesc('created_at');
    }

    public function ktpDocuments(): HasMany
    {
        return $this->documents()->where('jenis', 'ktp');
    }
}
