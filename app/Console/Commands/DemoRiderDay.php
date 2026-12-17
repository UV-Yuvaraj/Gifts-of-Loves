<?php

namespace App\Console\Commands;

use App\Enums\DeliveryEvent;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\DeliveryPartner;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\DeliveryAssignmentService;
use App\Services\OrderStatusService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Local demo helper: gives a rider a realistic delivery day (all due today) so
 * every button in the rider app can be tried. Never runs in production.
 *
 *   php artisan demo:rider-day              → every rider who can sign in
 *   php artisan demo:rider-day 6381516928   → one rider, by phone
 */
class DemoRiderDay extends Command
{
    protected $signature = 'demo:rider-day {phone? : Rider mobile number (default: every rider with app access)}';

    protected $description = 'Create sample orders due for delivery today for a rider (local only)';

    /** [label, status to reach, payment, open-box?, deliver-by offset in days, note] */
    private const SCENARIOS = [
        ['to pick up', OrderStatus::ReadyToShip, 'razorpay', false, 0, 'Please call before coming 🙏'],
        ['to pick up (cash)', OrderStatus::ReadyToShip, 'cod', false, 0, null],
        ['picked up', OrderStatus::Shipped, 'razorpay', true, 0, 'It’s a birthday surprise, don’t ring the bell!'],
        ['out for delivery (cash + open-box)', OrderStatus::OutForDelivery, 'cod', true, 0, null],
        ['late since yesterday', OrderStatus::Shipped, 'razorpay', false, -1, null],
        ['delivered this morning', OrderStatus::Delivered, 'razorpay', false, 0, null],
    ];

    public function handle(OrderStatusService $statuses, DeliveryAssignmentService $delivery): int
    {
        if (app()->isProduction()) {
            $this->error('Demo data is not allowed in production.');

            return self::FAILURE;
        }

        $riders = DeliveryPartner::query()
            ->with('pincodes')
            ->when(
                $this->argument('phone'),
                fn ($query, $phone) => $query->where('phone', DeliveryPartner::normalisePhone($phone)),
                fn ($query) => $query->where('can_login', true),
            )
            ->get();

        if ($riders->isEmpty()) {
            $this->error('No matching rider. Turn on “Can sign in to the rider app” for one, or pass their phone number.');

            return self::FAILURE;
        }

        $products = Product::query()->where('status', ProductStatus::Active)->with('primaryImage')->get();
        $customers = User::query()->where('status', 'active')->whereNotNull('phone')->with('addresses')->get();

        if ($products->isEmpty() || $customers->isEmpty()) {
            $this->error('Add some products and customers first (php artisan db:seed).');

            return self::FAILURE;
        }

        foreach ($riders as $rider) {
            $pincodes = $rider->pincodes->pluck('pincode');

            if ($pincodes->isEmpty()) {
                $this->warn("{$rider->name}: no pincodes yet, skipped.");

                continue;
            }

            $this->info("{$rider->name} ({$rider->phone})");

            $openable = $products->where('open_box_allowed', true);

            foreach (self::SCENARIOS as $i => [$label, $target, $payment, $openBox, $offset, $note]) {
                // Open-box only works when every gift in the parcel may be opened at the door.
                $openBox = $openBox && $openable->isNotEmpty();
                $pool = $openBox ? $openable : $products;

                $order = DB::transaction(fn () => $this->makeOrder(
                    $rider, $customers->random(), $pool->random(mt_rand(1, min(3, $pool->count()))),
                    $pincodes[$i % $pincodes->count()], $payment, $openBox, $note,
                ));

                // Walk the order through the journey without emailing anyone.
                foreach ([OrderStatus::BeingMade, OrderStatus::ReadyToShip] as $step) {
                    $statuses->transition($order->refresh(), $step, notify: false, force: true);
                }

                $steps = match ($target) {
                    OrderStatus::Shipped => [DeliveryEvent::PickedUp],
                    OrderStatus::OutForDelivery => [DeliveryEvent::PickedUp, DeliveryEvent::OutForDelivery],
                    OrderStatus::Delivered => [DeliveryEvent::PickedUp, DeliveryEvent::OutForDelivery, DeliveryEvent::Delivered],
                    default => [],
                };

                foreach ($steps as $event) {
                    $delivery->record($order->refresh(), $event, notify: false);
                }

                $order->refresh()->forceFill(['expected_delivery_at' => today()->addDays($offset)])->saveQuietly();

                $this->line("  ✓ {$order->order_number} · {$label} · ".$order->shipping_pincode.' · '.($payment === 'cod' ? 'collect '.inr($order->grand_total + $order->open_box_fee) : 'prepaid'));
            }
        }

        $this->newLine();
        $this->info('Done. Open /rider and sign in as the rider to try it.');

        return self::SUCCESS;
    }

    private function makeOrder(DeliveryPartner $rider, User $customer, $products, string $pincode, string $payment, bool $openBox, ?string $note): Order
    {
        $address = $customer->addresses->first()?->toSnapshot() ?? [
            'name' => $customer->name, 'phone' => $customer->phone, 'line1' => '12, Gandhi Road', 'city' => 'Chennai', 'state' => 'Tamil Nadu',
        ];

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => OrderStatus::Confirmed,
            'payment_method' => $payment,
            'payment_status' => $payment === 'cod' ? PaymentStatus::Pending : PaymentStatus::Paid,
            'shipping_address' => [...$address, 'pincode' => $pincode],
            'billing_address' => [...$address, 'pincode' => $pincode],
            'customer_note' => $note,
            'placed_at' => now()->subDays(mt_rand(3, 6))->setTime(mt_rand(9, 20), mt_rand(0, 59)),
        ]);

        $subtotal = 0;

        foreach ($products as $product) {
            $qty = mt_rand(1, 2);
            $line = (float) $product->price * $qty;
            $subtotal += $line;

            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'sku' => $product->sku,
                'image' => $product->primaryImage?->path,
                'unit_price' => $product->price,
                'qty' => $qty,
                'tax_rate' => 12,
                'tax_amount' => round($line - $line / 1.12, 2),
                'line_total' => $line,
            ]);
        }

        $shipping = $subtotal >= 999 ? 0 : 60;

        $order->forceFill([
            'subtotal' => $subtotal,
            'shipping_total' => $shipping,
            'tax_total' => round($subtotal - $subtotal / 1.12, 2),
            'grand_total' => $subtotal + $shipping,
        ])->saveQuietly();

        if ($openBox) {
            $order->forceFill(['open_box_delivery' => true, 'open_box_fee' => $order->refresh()->openBoxDefaultFee()])->saveQuietly();
        }

        // The pincode belongs to this rider, so the order was assigned on creation; make sure.
        if ($order->refresh()->delivery_partner_id !== $rider->id) {
            app(DeliveryAssignmentService::class)->assign($order, $rider, 'Demo delivery day');
        }

        return $order->refresh();
    }
}
