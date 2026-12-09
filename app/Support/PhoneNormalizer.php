<?php

namespace App\Support;

use InvalidArgumentException;

class PhoneNormalizer
{
    /**
     * Normalisasi nomor WhatsApp Indonesia ke format internasional 628xxx.
     *
     * @throws InvalidArgumentException
     */
    public static function normalize(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', trim($raw)) ?? '';

        if ($digits === '') {
            throw new InvalidArgumentException('Nomor WhatsApp tidak valid.');
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (! preg_match('/^628[1-9][0-9]{6,12}$/', $digits)) {
            throw new InvalidArgumentException('Format nomor WhatsApp Indonesia tidak valid (contoh: 081234567890).');
        }

        return $digits;
    }

    public static function tryNormalize(string $raw): ?string
    {
        try {
            return self::normalize($raw);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
