<?php

if (! function_exists('inr')) {
    /**
     * Format an amount as Indian Rupees with Indian digit grouping: ₹1,23,456.00
     * (No intl extension needed.)
     */
    function inr(float|int|string|null $amount, bool $decimals = true): string
    {
        $amount = (float) $amount;
        $negative = $amount < 0;

        [$whole, $fraction] = explode('.', number_format(abs($amount), 2, '.', ''));

        $lastThree = substr($whole, -3);
        $rest = substr($whole, 0, -3);

        if ($rest !== '') {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $whole = $rest.','.$lastThree;
        }

        $formatted = '₹'.$whole.($decimals ? '.'.$fraction : '');

        return $negative ? '-'.$formatted : $formatted;
    }
}

if (! function_exists('inr_short')) {
    /** Compact INR for dashboards: ₹1.2L, ₹3.4Cr, ₹12.5K */
    function inr_short(float|int|string|null $amount): string
    {
        $amount = (float) $amount;

        return match (true) {
            $amount >= 1_00_00_000 => '₹'.rtrim(rtrim(number_format($amount / 1_00_00_000, 2), '0'), '.').'Cr',
            $amount >= 1_00_000 => '₹'.rtrim(rtrim(number_format($amount / 1_00_000, 2), '0'), '.').'L',
            $amount >= 1_000 => '₹'.rtrim(rtrim(number_format($amount / 1_000, 1), '0'), '.').'K',
            default => inr($amount, false),
        };
    }
}

if (! function_exists('safe_link')) {
    /** An admin-entered link, or the fallback when it isn't a site path or http(s) address (see SafeLink). */
    function safe_link(?string $url, string $fallback = '#'): string
    {
        return filled($url) && \App\Rules\SafeLink::passes($url) ? $url : $fallback;
    }
}
