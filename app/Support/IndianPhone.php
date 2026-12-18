<?php

namespace App\Support;

/** Indian mobile numbers, stored as 10 digits so "+91 98420 12345", "098420 12345" and "9842012345" are the same number. */
final class IndianPhone
{
    public const PATTERN = '/^[6-9]\d{9}$/';

    public const MESSAGE = 'Enter a 10-digit Indian mobile number.';

    /** Strips spaces, dashes, a +91/91 country code or a leading 0. Validate the result with PATTERN. */
    public static function tenDigits(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, 2);
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 1);
        }

        return $digits;
    }
}
