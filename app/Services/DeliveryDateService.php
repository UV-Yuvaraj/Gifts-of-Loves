<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * "Deliver by" date for an order:
 *   order date + making time (longest item: made-to-order days, or 1 day to pack
 *   stock items) + delivery days (Settings → Delivery). Sundays don't count.
 */
class DeliveryDateService
{
    public function estimate(Order $order): Carbon
    {
        $order->loadMissing('items.product');

        return $this->estimateForProducts($order->items->pluck('product'), $order->placed_at ?? now());
    }

    /** Same rule before an order exists (checkout): the slowest gift sets the pace. */
    public function estimateForProducts(iterable $products, ?Carbon $from = null): Carbon
    {
        $making = collect($products)->map(fn ($product) => $product?->is_made_to_order
            ? (int) ($product->production_days ?: Setting::get('default_production_days', 3))
            : 1)->max() ?? (int) Setting::get('default_production_days', 3);

        $days = $making + max(0, (int) Setting::get('delivery_days', 2));

        return $this->addWorkingDays(($from ?? now())->copy()->startOfDay(), $days);
    }

    public function addWorkingDays(Carbon $from, int $days): Carbon
    {
        $date = $from->copy();

        while ($days > 0) {
            $date->addDay();

            if (! $date->isSunday()) {
                $days--;
            }
        }

        return $date;
    }
}
