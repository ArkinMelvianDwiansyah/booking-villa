<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Draft = 'draft';
    case MenungguPembayaran = 'menunggu_pembayaran';
    case Terkonfirmasi = 'terkonfirmasi';
    case CheckIn = 'check_in';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';
    case Kedaluwarsa = 'kedaluwarsa';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::MenungguPembayaran => 'Menunggu Pembayaran',
            self::Terkonfirmasi => 'Terkonfirmasi',
            self::CheckIn => 'Check-in',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
            self::Kedaluwarsa => 'Kedaluwarsa',
        };
    }

    /**
     * Warna badge status seragam: Hijau (sukses/aktif), Kuning (pending), Abu-abu (draft/kedaluwarsa), Merah (batal).
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Terkonfirmasi, self::CheckIn, self::Selesai => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
            self::MenungguPembayaran => 'bg-amber-100 text-amber-900 border border-amber-300',
            self::Draft, self::Kedaluwarsa => 'bg-slate-100 text-slate-700 border border-slate-200',
            self::Dibatalkan => 'bg-rose-100 text-rose-800 border border-rose-200',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Selesai, self::Dibatalkan, self::Kedaluwarsa], true);
    }

    public function locksDates(): bool
    {
        return in_array($this, [self::Terkonfirmasi, self::CheckIn], true);
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::MenungguPembayaran, self::Terkonfirmasi, self::Kedaluwarsa, self::Dibatalkan],
            self::MenungguPembayaran => [self::Terkonfirmasi, self::Kedaluwarsa, self::Dibatalkan],
            self::Terkonfirmasi => [self::CheckIn, self::Dibatalkan],
            self::CheckIn => [self::Selesai, self::Dibatalkan],
            self::Selesai, self::Dibatalkan, self::Kedaluwarsa => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
