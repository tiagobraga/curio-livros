<?php

namespace App\Support;

class IsbnHelper
{
    /**
     * Normalize an ISBN string, preserving trailing 'X' only for ISBN-10.
     */
    public static function normalize(?string $isbn): string
    {
        if ($isbn === null || trim($isbn) === '') {
            return '';
        }

        $cleaned = preg_replace('/[^0-9X]/', '', strtoupper($isbn)) ?? '';

        if (strlen($cleaned) === 10 && preg_match('/^[0-9]{9}[0-9X]$/', $cleaned)) {
            return $cleaned;
        }

        return str_replace('X', '', $cleaned);
    }

    /**
     * Validate an ISBN-10 checksum.
     */
    public static function isValidIsbn10(string $isbn): bool
    {
        $normalized = self::normalize($isbn);
        if (!preg_match('/^[0-9]{9}[0-9X]$/', $normalized)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += ((int) $normalized[$i]) * (10 - $i);
        }

        $last = $normalized[9] === 'X' ? 10 : (int) $normalized[9];
        $sum += $last;

        return $sum % 11 === 0;
    }

    /**
     * Validate an ISBN-13 checksum (978/979 prefix).
     */
    public static function isValidIsbn13(string $isbn): bool
    {
        $normalized = self::normalize($isbn);
        if (!preg_match('/^(978|979)[0-9]{10}$/', $normalized)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $digit = (int) $normalized[$i];
            $sum += ($i % 2 === 0) ? $digit : $digit * 3;
        }

        $check = (10 - ($sum % 10)) % 10;

        return $check === (int) $normalized[12];
    }

    /**
     * Convert a valid ISBN-10 to ISBN-13.
     */
    public static function toIsbn13(string $isbn10): ?string
    {
        $normalized = self::normalize($isbn10);
        if (!self::isValidIsbn10($normalized)) {
            return null;
        }

        $core = '978' . substr($normalized, 0, 9);
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $digit = (int) $core[$i];
            $sum += ($i % 2 === 0) ? $digit : $digit * 3;
        }

        $check = (10 - ($sum % 10)) % 10;

        return $core . $check;
    }

    /**
     * Convert a valid 978-prefixed ISBN-13 to ISBN-10.
     */
    public static function toIsbn10(string $isbn13): ?string
    {
        $normalized = self::normalize($isbn13);
        if (!self::isValidIsbn13($normalized) || !str_starts_with($normalized, '978')) {
            return null;
        }

        $core = substr($normalized, 3, 9);
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $sum += ((int) $core[$i]) * (10 - $i);
        }

        $check = (11 - ($sum % 11)) % 11;
        $checkChar = $check === 10 ? 'X' : (string) $check;

        return $core . $checkChar;
    }

    /**
     * Return all equivalent normalized ISBN variants (original, ISBN-13, ISBN-10).
     *
     * @return array<int, string>
     */
    public static function variants(?string $isbn): array
    {
        $normalized = self::normalize($isbn);
        if ($normalized === '') {
            return [];
        }

        $variants = [$normalized];

        if (strlen($normalized) === 10) {
            $isbn13 = self::toIsbn13($normalized);
            if ($isbn13 !== null) {
                $variants[] = $isbn13;
            }
        } elseif (strlen($normalized) === 13) {
            $isbn10 = self::toIsbn10($normalized);
            if ($isbn10 !== null) {
                $variants[] = $isbn10;
            }
        }

        return array_values(array_unique($variants));
    }
}
