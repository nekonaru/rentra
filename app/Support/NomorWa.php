<?php

namespace App\Support;

class NomorWa
{
    /**
     * Normalisasi nomor WhatsApp Indonesia ke format internasional 62xxxx.
     * Menerima 08xx, +62.., 62.., 8xx (tanpa 0), dengan spasi/strip/titik.
     */
    public static function normalisasi(?string $nomor): string
    {
        $digit = preg_replace('/\D+/', '', (string) $nomor) ?? '';

        if ($digit === '') {
            return '';
        }

        if (str_starts_with($digit, '62')) {
            return $digit;
        }

        if (str_starts_with($digit, '0')) {
            return '62'.substr($digit, 1);
        }

        if (str_starts_with($digit, '8')) {
            return '62'.$digit;
        }

        return $digit;
    }
}
