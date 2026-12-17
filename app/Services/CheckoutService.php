<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Turns a cart into an order (ARCHITECTURE.md §7.5):
 * prices are worked out again on the server, stock is reserved, personalizations and
 * photos are copied onto the order, and the cart is emptied.
 * Online orders wait for payment; COD orders are confirmed straight away.
 */
class CheckoutService
{
    public function __construct(
        private PriceCalculator $prices,
        private CartService $carts,
        private OrderStatusService $statuses,
    ) {}

    /**
     * @param  array{name: string, phone: string, line1: string, line2: ?string, landmark: ?string, city: string, state: string, pincode: string}  $address
     */
    public function place(Cart $cart, User $user, array $address, string $method, bool $openBox, ?string $giftMessage): Order
    {
        if (! in_array($method, ['razorpay', 'cod'], true)) {
            throw new RuntimeException('Please choose how you’d like to pay.');
        }

        $cart->load(['items.product.categories:id', 'items.product.primaryImage', 'items.product.personalizationFields', 'items.variant.attributeValues', 'items.personalizations.field', 'coupon']);

        if ($cart->items->isEmpty()) {
            throw new RuntimeException('Your cart is empty.');
        }

        if ($method === 'cod' && ! $this->prices->cartAllowsCod($cart)) {
            throw new RuntimeException('Cash on delivery isn’t available for these gifts. Please pay online.');
        }

        $openBox = $openBox && $this->prices->cartAllowsOpenBox($cart);
        $totals = $this->prices->cart($cart, $user, $address['pincode'], $method, $openBox);

        if ($totals->isEmpty()) {
            throw new RuntimeException('Your cart is empty.');
        }

        $order = DB::transaction(function () use ($cart, $user, $address, $method, $openBox, $giftMessage, $totals) {
            foreach ($totals->lines as $line) {
                $this->reserveStock($line['item'], $line['qty']);
            }

            $order = Order::create([
                'user_id' => $user->id,
                'status' => OrderStatus::PendingPayment,
                'subtotal' => $totals->subtotal,
                'discount_total' => $totals->discount,
                'coupon_code' => $totals->coupon?->code,
                'coupon_discount' => $totals->couponDiscount,
                'shipping_total' => $totals->shipping,
                'tax_total' => $totals->tax,
                'grand_total' => $totals->grandTotal,
                'payment_method' => $method,
                'payment_status' => PaymentStatus::Pending,
                'shipping_address' => $address,
                'customer_note' => filled($giftMessage) ? trim($giftMessage) : null,
                'placed_at' => now(),
                'open_box_delivery' => $openBox,
                'open_box_fee' => $totals->openBoxFee,
            ]);

            foreach ($totals->lines as $line) {
                /** @var CartItem $item */
                $item = $line['item'];
                $product = $item->product;

                $orderItem = $order->items()->create([
                    'product_id' => $product->id,
                    'variant_id' => $item->variant_id,
                    'product_name' => $product->name,
                    'variant_label' => $item->variant?->label,
                    'sku' => $item->variant?->sku ?? $product->sku,
                    'image' => $product->primaryImage?->path,
                    'unit_price' => $line['unit_price'],
                    'qty' => $line['qty'],
                    'discount' => round($line['auto'] + $line['coupon'], 2),
                    'tax_rate' => $line['tax_rate'],
                    'tax_amount' => $line['tax'],
                    'line_total' => $line['net'],
                ]);

                $answered = $item->personalizations->keyBy('field_id');

                // Every field is copied, answered or not, so the team can see a missing photo.
                foreach ($product->personalizationFields as $field) {
                    $answer = $answered->get($field->id);

                    if (! $answer && ! $field->is_required) {
                        continue;
                    }

                    $orderItem->personalizations()->create([
                        'field_label' => $field->label,
                        'type' => $field->type,
                        'is_required' => $field->is_required,
                        'min_files' => $field->min_files,
                        'value_text' => $answer?->value_text,
                        'file_paths' => $this->movePhotos($answer?->file_paths ?? [], $order),
                    ]);
                }
            }

            $this->carts->clear($cart);

            return $order;
        });

        if ($method === 'cod') {
            $this->statuses->transition($order, OrderStatus::Confirmed, 'Cash on delivery order placed by the customer.');
            $this->redeemCoupon($order);
        }

        return $order->refresh();
    }

    /**
     * Payment received (from the browser after Razorpay's checkout, the webhook, or demo mode).
     * Safe to call more than once for the same payment.
     */
    public function markPaid(Order $order, string $paymentId, ?string $razorpayOrderId, ?string $method = null, array $raw = []): Order
    {
        return DB::transaction(function () use ($order, $paymentId, $razorpayOrderId, $method, $raw) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();

            if ($order->payment_status === PaymentStatus::Paid) {
                return $order;
            }

            $payment = $order->payments()
                ->where(fn ($q) => $q->where('razorpay_payment_id', $paymentId)->when($razorpayOrderId, fn ($q) => $q->orWhere('razorpay_order_id', $razorpayOrderId)))
                ->latest('id')
                ->first();

            $values = [
                'razorpay_order_id' => $razorpayOrderId ?? $payment?->razorpay_order_id,
                'razorpay_payment_id' => $paymentId,
                'amount' => $order->grand_total,
                'status' => 'captured',
                'method' => $method,
                'raw_response' => $raw ?: null,
            ];

            $payment ? $payment->update($values) : $order->payments()->create($values);

            $order->update(['payment_status' => PaymentStatus::Paid]);

            if (in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::PaymentFailed], true)) {
                $this->statuses->transition($order, OrderStatus::Confirmed, 'Paid online'.($method ? " ({$method})" : '').'.');
            }

            $this->redeemCoupon($order);

            return $order->refresh();
        });
    }

    public function markPaymentFailed(Order $order, ?string $razorpayOrderId, ?string $reason, array $raw = []): void
    {
        $order->payments()
            ->where('razorpay_order_id', $razorpayOrderId)
            ->where('status', '!=', 'captured')
            ->update(['status' => 'failed', 'raw_response' => $raw ? json_encode($raw) : null]);

        // The order stays open so the customer can try again; unpaid orders are released after 30 minutes.
        if ($reason) {
            $order->update(['admin_note' => trim(($order->admin_note ? $order->admin_note."\n" : '').'Payment attempt failed: '.$reason)]);
        }
    }

    /** A customer may cancel until production starts (OrderStatus::isCancellableByCustomer). */
    public function cancelByCustomer(Order $order, ?string $reason): Order
    {
        if (! $order->status->isCancellableByCustomer()) {
            throw new RuntimeException('This order is already being made, so it can’t be cancelled online. Please contact us.');
        }

        $note = 'Cancelled by the customer'.(filled($reason) ? ': '.trim($reason) : '.');

        return $this->statuses->transition($order, OrderStatus::Cancelled, $note);
    }

    private function reserveStock(CartItem $item, int $qty): void
    {
        $product = $item->product;

        if ($item->variant_id) {
            $variant = ProductVariant::whereKey($item->variant_id)->lockForUpdate()->first();

            if (! $variant || ! $variant->is_active) {
                throw new RuntimeException("“{$product->name}”: the chosen option is no longer available.");
            }

            if (! $product->is_made_to_order && $product->track_stock && $variant->stock_qty < $qty) {
                throw new RuntimeException($this->stockMessage($product, (int) $variant->stock_qty));
            }

            // Same rule as OrderStatusService::adjustStock, so a release puts back exactly what was taken.
            $variant->decrement('stock_qty', $qty);

            return;
        }

        if ($product->is_made_to_order || ! $product->track_stock) {
            return;
        }

        $fresh = Product::whereKey($product->id)->lockForUpdate()->first();

        if ($fresh->stock_qty < $qty) {
            throw new RuntimeException($this->stockMessage($product, (int) $fresh->stock_qty));
        }

        $fresh->decrement('stock_qty', $qty);
    }

    private function stockMessage(Product $product, int $left): string
    {
        return $left <= 0
            ? "Sorry, “{$product->name}” just sold out. Please remove it from your cart."
            : "Only {$left} of “{$product->name}” left. Please lower the quantity in your cart.";
    }

    /** Cart photos become order photos (still private), so emptying the cart can't lose them. */
    private function movePhotos(array $paths, Order $order): array
    {
        $disk = Storage::disk('local');

        return collect($paths)->map(function (string $path) use ($disk, $order) {
            $target = "customer-photos/{$order->id}/".basename($path);

            if ($disk->exists($path) && ! $disk->exists($target)) {
                $disk->move($path, $target);
            }

            return $disk->exists($target) ? $target : $path;
        })->values()->all();
    }

    private function redeemCoupon(Order $order): void
    {
        if (! $order->coupon_code || CouponRedemption::where('order_id', $order->id)->exists()) {
            return;
        }

        $coupon = Coupon::where('code', $order->coupon_code)->first();

        if (! $coupon) {
            return;
        }

        CouponRedemption::create([
            'coupon_id' => $coupon->id,
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'discount_amount' => $order->coupon_discount,
        ]);

        $coupon->increment('times_used');
    }
}
