<?php

namespace App\Support;

final class Isbn
{
    public static function toIsbn13(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        $isbn = strtoupper(preg_replace('/[^0-9X]/i', '', $value));

        if (strlen($isbn) === 13 && self::valid13($isbn)) {
            return $isbn;
        }

        if (strlen($isbn) !== 10 || ! self::valid10($isbn)) {
            return null;
        }

        $base = '978'.substr($isbn, 0, 9);
        $sum = 0;

        foreach (str_split($base) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        return $base.((10 - $sum % 10) % 10);
    }

    private static function valid13(string $isbn): bool
    {
        if (! ctype_digit($isbn) || ! preg_match('/^97[89]/', $isbn)) {
            return false;
        }

        $sum = 0;
        foreach (str_split($isbn) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        return $sum % 10 === 0;
    }

    private static function valid10(string $isbn): bool
    {
        if (! preg_match('/^[0-9]{9}[0-9X]$/', $isbn)) {
            return false;
        }

        $sum = 0;
        foreach (str_split($isbn) as $index => $digit) {
            $sum += ($index === 9 && $digit === 'X' ? 10 : (int) $digit) * (10 - $index);
        }

        return $sum % 11 === 0;
    }
}
