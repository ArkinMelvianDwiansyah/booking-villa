<?php

namespace App\Enums;

enum VillaStatus: string
{
    case Draft = 'draft';
    case Aktif = 'aktif';
    case Arsip = 'arsip';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Aktif => 'Aktif',
            self::Arsip => 'Arsip',
        };
    }
}
