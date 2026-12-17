<?php

namespace App\Support;

/** What a product costs right now, for cards and the product page. */
final class Offer
{
    public function __construct(
        public readonly float $price,       // selling price (+ option extras)
        public readonly float $final,       // after the best automatic offer
        public readonly ?float $compareAt,  // MRP, when higher than the price
        public readonly float $discount,    // automatic saving on one unit
        public readonly ?string $offerLabel,
    ) {}

    /** The price to strike through: the MRP, or the price before an automatic offer. */
    public function was(): ?float
    {
        $was = max($this->compareAt ?? 0, $this->discount > 0 ? $this->price : 0);

        return $was > $this->final ? $was : null;
    }

    public function percentOff(): ?int
    {
        $was = $this->was();

        return $was ? (int) round((1 - $this->final / $was) * 100) : null;
    }

    public function hasOffer(): bool
    {
        return $this->discount > 0;
    }
}
