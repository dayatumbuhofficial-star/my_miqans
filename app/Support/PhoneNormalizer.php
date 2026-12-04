<?php

namespace App\Support;

class PhoneNormalizer
{
    /**
     * Normalize Indonesian phone/WhatsApp number to consistent 628... format.
     */
    public static function normalize(?string $phone): ?string
    {
        if (blank($phone)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (blank($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Build a WhatsApp wa.me link with optional prefilled message.
     */
    public static function whatsappUrl(?string $phone, ?string $message = null): ?string
    {
        $normalized = static::normalize($phone);

        if (! $normalized) {
            return null;
        }

        $url = 'https://wa.me/' . $normalized;

        if (filled($message)) {
            $url .= '?text=' . rawurlencode($message);
        }

        return $url;
    }
}
