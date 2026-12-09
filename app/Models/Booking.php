<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\DepositStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'draft_token',
        'kode_booking',
        'villa_id',
        'guest_id',
        'guest_name_draft',
        'guest_wa_draft',
        'checkin_date',
        'checkout_date',
        'malam',
        'jumlah_tamu',
        'status',
        'status_pembayaran',
        'sumber',
        'harga_sewa_snapshot',
        'biaya_tambahan',
        'catatan_biaya_tambahan',
        'biaya_admin',
        'total',
        'dp_nominal',
        'deposit_nominal',
        'deposit_status',
        'deposit_catatan',
        'batas_dp_at',
        'batas_pelunasan_at',
        'catatan_tamu',
        'catatan_internal',
        'dikonfirmasi_oleh',
        'dikonfirmasi_at',
        'dibatalkan_at',
        'alasan_batal',
        'refund_nominal',
        'telegram_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'checkin_date' => 'date',
            'checkout_date' => 'date',
            'malam' => 'integer',
            'jumlah_tamu' => 'integer',
            'status' => BookingStatus::class,
            'status_pembayaran' => PaymentStatus::class,
            'harga_sewa_snapshot' => 'integer',
            'biaya_tambahan' => 'integer',
            'biaya_admin' => 'integer',
            'total' => 'integer',
            'dp_nominal' => 'integer',
            'deposit_nominal' => 'integer',
            'deposit_status' => DepositStatus::class,
            'batas_dp_at' => 'datetime',
            'batas_pelunasan_at' => 'date',
            'dikonfirmasi_at' => 'datetime',
            'dibatalkan_at' => 'datetime',
            'refund_nominal' => 'integer',
            'telegram_notified_at' => 'datetime',
        ];
    }

    public function villa(): BelongsTo
    {
        return $this->belongsTo(Villa::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikonfirmasi_oleh');
    }

    public function nights(): HasMany
    {
        return $this->hasMany(BookingNight::class)->orderBy('tanggal');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('tanggal_bayar')->orderByDesc('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(GuestDocument::class)->orderByDesc('created_at');
    }

    public function displayGuestName(): string
    {
        if ($this->guest_id === null) {
            return $this->guest_name_draft ?? '-';
        }

        return $this->guest?->nama ?? $this->guest_name_draft ?? '-';
    }

    public function displayGuestWa(): string
    {
        if ($this->guest_id === null) {
            return $this->guest_wa_draft ?? '';
        }

        return $this->guest?->wa_number ?? $this->guest_wa_draft ?? '';
    }

    /**
     * Total pembayaran sewa neto (DP + Pelunasan - Refund).
     * Mengecualikan deposit kerusakan (deposit_masuk / deposit_kembali).
     */
    public function totalPaidRental(): int
    {
        $payments = $this->relationLoaded('payments') ? $this->payments : $this->payments()->get();

        $paid = 0;
        foreach ($payments as $payment) {
            if ($payment->jenis === PaymentType::Dp || $payment->jenis === PaymentType::Pelunasan) {
                $paid += $payment->nominal;
            } elseif ($payment->jenis === PaymentType::Refund) {
                $paid -= $payment->nominal;
            }
        }

        return max(0, $paid);
    }

    public function remainingBalance(): int
    {
        return max(0, $this->total - $this->totalPaidRental());
    }
}
