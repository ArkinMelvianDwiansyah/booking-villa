<?php

namespace App\Enums;

enum DepositStatus: string
{
    case TidakAda = 'tidak_ada';
    case BelumDititip = 'belum_dititip';
    case Dititip = 'dititip';
    case Dikembalikan = 'dikembalikan';
    case Dipotong = 'dipotong';

    public function label(): string
    {
        return match ($this) {
            self::TidakAda => 'Tidak Ada',
            self::BelumDititip => 'Belum Dititip',
            self::Dititip => 'Dititip',
            self::Dikembalikan => 'Dikembalikan',
            self::Dipotong => 'Dipotong',
        };
    }
}
