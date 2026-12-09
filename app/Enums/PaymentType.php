<?php

namespace App\Enums;

enum PaymentType: string
{
    case Dp = 'dp';
    case Pelunasan = 'pelunasan';
    case Refund = 'refund';
    case DepositMasuk = 'deposit_masuk';
    case DepositKembali = 'deposit_kembali';

    public function label(): string
    {
        return match ($this) {
            self::Dp => 'DP',
            self::Pelunasan => 'Pelunasan',
            self::Refund => 'Refund',
            self::DepositMasuk => 'Deposit Masuk',
            self::DepositKembali => 'Deposit Kembali',
        };
    }

    public function isRentalPayment(): bool
    {
        return in_array($this, [self::Dp, self::Pelunasan, self::Refund], true);
    }
}
