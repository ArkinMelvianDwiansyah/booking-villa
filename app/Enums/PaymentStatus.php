<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Belum = 'belum';
    case Dp = 'dp';
    case Lunas = 'lunas';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Belum => 'Belum Bayar',
            self::Dp => 'DP',
            self::Lunas => 'Lunas',
            self::Refund => 'Refund',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Lunas => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
            self::Dp => 'bg-amber-100 text-amber-900 border border-amber-300',
            self::Belum => 'bg-slate-100 text-slate-700 border border-slate-200',
            self::Refund => 'bg-rose-100 text-rose-800 border border-rose-200',
        };
    }
}
