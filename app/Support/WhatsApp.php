<?php

namespace App\Support;

final class WhatsApp
{
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        if (! str_starts_with($digits, '62')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public static function link(?string $phone, ?string $text = null): ?string
    {
        $normalized = self::normalize($phone);

        if ($normalized === null) {
            return null;
        }

        $url = 'https://wa.me/'.$normalized;

        if ($text !== null && trim($text) !== '') {
            $url .= '?text='.rawurlencode($text);
        }

        return $url;
    }
}
