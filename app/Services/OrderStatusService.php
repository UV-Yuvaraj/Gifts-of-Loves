<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Notifications\OrderStatusChanged;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * The ONLY place where an order's status changes (ARCHITECTURE.md §5.4):
 * checks the change is allowed, saves the history row, handles stock, and tells the customer.
 */
class OrderStatusService
{
    public function transition(
        Order $order,
        OrderStatus $to,
        ?string $note = null,
        bool $notify = true,
        ?Admin $by = null,
        bool $force = false,
    ): Order {
        $from = $order->status;

        if ($from === $to) {
            return $order;
        }

        if (! $force && ! $from->canTransitionTo($to)) {
            throw new DomainException("An order cannot move from “{$from->getLabel()}” to “{$to->getLabel()}”.");
        }

        DB::transaction(function () use ($order, $from, $to, $note, $notify, $by) {
            $order->status = $to;

            match ($to) {
                OrderStatus::Delivered => $order->delivered_at ??= now(),
                OrderStatus::Cancelled => $order->cancelled_at ??= now(),
                default => null,
            };

            // Stock: released when an order dies, reserved again if a failed payment comes back to life.
            if (in_array($to, [OrderStatus::Cancelled, OrderStatus::PaymentFailed], true) && $from !== OrderStatus::PaymentFailed) {
                $this->adjustStock($order, +1);
            }

            if ($from === OrderStatus::PaymentFailed && $to === OrderStatus::Confirmed) {
                $this->adjustStock($order, -1);
            }

            // Paid and confirmed: fix the promised date (the items are known by now).
            if ($to === OrderStatus::Confirmed && ! $order->expected_delivery_at) {
                $order->expected_delivery_at = app(DeliveryDateService::class)->estimate($order);
            }

            $order->save();

            if ($to === OrderStatus::Delivered) {
                $order->latestShipment?->update(['status' => 'delivered', 'delivered_at' => now()]);
            }

            $order->statusHistory()->create([
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'changed_by' => $by?->getKey() ?? auth('admin')->id(),
                'notify_customer' => $notify,
            ]);
        });

        // Still no rider (e.g. the pincode got a rider after the order was placed)? Try again.
        if (! $order->delivery_partner_id && in_array($to, DeliveryAssignmentService::OPEN_STATUSES, true)) {
            app(DeliveryAssignmentService::class)->autoAssign($order);
        }

        if ($notify && $order->user && ! $order->user->trashed()) {
            $order->user->notify(new OrderStatusChanged($order, $to, $note));
        }

        return $order->refresh();
    }

    /** @return array<OrderStatus> statuses this order can move to now */
    public function nextOptions(Order $order): array
    {
        return $order->status->allowedTransitions();
    }

    /** +1 puts stock back, -1 takes it again. */
    protected function adjustStock(Order $order, int $direction): void
    {
        foreach ($order->items()->get() as $item) {
            $qty = $item->qty * $direction;

            if ($item->variant_id) {
                ProductVariant::whereKey($item->variant_id)->increment('stock_qty', $qty);

                continue;
            }

            Product::whereKey($item->product_id)
                ->where('track_stock', true)
                ->where('is_made_to_order', false)
                ->increment('stock_qty', $qty);
        }
    }
}
