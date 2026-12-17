<?php

namespace App\Services;

final class CouponCheck
{
    /** @param  array<int>  $eligibleIndexes */
    public function __construct(
        public readonly bool $ok,
        public readonly ?string $message,
        public readonly array $eligibleIndexes,
    ) {}
}
