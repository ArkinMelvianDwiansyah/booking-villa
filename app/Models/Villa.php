<?php

namespace App\Models;

use App\Enums\VillaStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Villa extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nama',
        'slug',
        'deskripsi',
        'alamat',
        'plus_code',
        'latitude',
        'longitude',
        'kapasitas_tamu',
        'jumlah_kamar',
        'jumlah_kamar_mandi',
        'jam_checkin',
        'jam_checkout',
        'aturan',
        'faq',
        'harga_weekday',
        'harga_weekend',
        'hari_weekend',
        'min_malam',
        'deposit_nominal',
        'deposit_catatan',
        'wa_number',
        'kode_prefix',
        'status',
        'is_featured',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'kapasitas_tamu' => 'integer',
            'jumlah_kamar' => 'integer',
            'jumlah_kamar_mandi' => 'integer',
            'faq' => 'array',
            'harga_weekday' => 'integer',
            'harga_weekend' => 'integer',
            'hari_weekend' => 'array',
            'min_malam' => 'integer',
            'deposit_nominal' => 'integer',
            'status' => VillaStatus::class,
            'is_featured' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VillaPhoto::class)->orderByDesc('is_cover')->orderBy('urutan');
    }

    public function coverPhoto(): HasOne
    {
        return $this->hasOne(VillaPhoto::class)->orderByDesc('is_cover')->orderBy('urutan');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'villa_amenity')->orderBy('urutan');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(VillaReview::class)->orderBy('urutan')->orderByDesc('id');
    }

    public function publishedReviews(): HasMany
    {
        return $this->reviews()->where('is_published', true);
    }

    public function priceOverrides(): HasMany
    {
        return $this->hasMany(PriceOverride::class)->orderBy('tanggal_mulai');
    }

    public function dateBlocks(): HasMany
    {
        return $this->hasMany(DateBlock::class)->orderBy('tanggal_mulai');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function bookingNights(): HasMany
    {
        return $this->hasMany(BookingNight::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', VillaStatus::Aktif);
    }

    public function startingPrice(): int
    {
        return min($this->harga_weekday, $this->harga_weekend);
    }
}
