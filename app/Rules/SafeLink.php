<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A link an admin types for the shop (banners, announcement bar): a path on this
 * site such as /collection/valentines-day-edition, or a full http(s) address.
 * Refuses javascript:, data: and other schemes that would run in the browser.
 */
class SafeLink implements ValidationRule
{
    public static function passes(mixed $value): bool
    {
        if (! is_string($value) || $value !== trim($value) || preg_match('/[\x00-\x1F\x7F\s]/', $value)) {
            return false;
        }

        // A path on this site: one leading slash (two would be another host).
        if (preg_match('#^/(?![/\\\\])#', $value)) {
            return true;
        }

        return preg_match('#^https?://#i', $value) === 1 && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! static::passes($value)) {
            $fail('Use a page on this site such as /collection/valentines-day-edition, or a full address starting with https://.');
        }
    }
}
