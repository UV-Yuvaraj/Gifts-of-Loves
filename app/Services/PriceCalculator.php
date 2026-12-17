<?php

namespace App\Services;

use App\Enums\CollectionType;
use App\Enums\CouponType;
use App\Enums\DiscountScope;
use App\Enums\DiscountType;
use App\Enums\ShippingRuleType;
use App\Models\AutoDiscount;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\ShippingRule;
use App\Models\User;
use App\Support\CartTotals;
use App\Support\Offer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The ONLY place where prices and totals are worked out (ARCHITECTURE.md §7.4).
 *
 *   Item price   = variant price (or product price) + extra option prices
 *   Line total   = item price × quantity
 *   Subtotal     = sum of line totals − automatic discounts (best of: running offers, collection %)
 *   Coupon       = on eligible items, respects the cap
 *   Shipping     = shipping rules (free above ₹X, pincode zones, flat)
 *   GST          = included in prices (default) or added on top
 *   Grand total  = Subtotal − Coupon + Shipping (+ GST if not included) (+ COD / open-box fees)
 */
class PriceCalculator
{
    /** @var array<string, mixed> request-level memo */
    private array $memo = [];

    public function __construct(private CouponValidator $coupons) {}

    // ── One product (cards, product page) ───────────────────────────

    public function offer(Product $product, ?ProductVariant $variant = null, float $extras = 0): Offer
    {
        $base = (float) ($variant?->price ?? $product->price);
        $compare = (float) ($variant ? ($variant->compare_at_price ?? $product->compare_at_price) : $product->compare_at_price);
        [$discount, $label] = $this->automaticDiscount($product, $base);

        return new Offer(
            price: round($base + $extras, 2),
            final: round($base + $extras - $discount, 2),
            compareAt: $compare > $base ? round($compare + $extras, 2) : null,
            discount: $discount,
            offerLabel: $label,
        );
    }

    /**
     * Best automatic saving on one unit: a running store offer or a live collection's %.
     *
     * @return array{0: float, 1: ?string} [amount off one unit, label]
     */
    public function automaticDiscount(Product $product, float $unitPrice): array
    {
        $best = [0.0, null];

        foreach ($this->runningOffers() as $offer) {
            if (! $this->offerCovers($offer, $product)) {
                continue;
            }

            $amount = $offer->type === DiscountType::Percent
                ? round($unitPrice * (float) $offer->value / 100, 2)
                : min((float) $offer->value, $unitPrice);

            if ($amount > $best[0]) {
                $best = [$amount, $offer->name];
            }
        }

        foreach ($this->collectionDiscounts($product) as [$percent, $name]) {
            $amount = round($unitPrice - ProductCollection::priceAfter($unitPrice, $percent), 2);

            if ($amount > $best[0]) {
                $best = [$amount, $name];
            }
        }

        return [min($best[0], $unitPrice), $best[1]];
    }

    // ── The cart ────────────────────────────────────────────────────

    public function cart(
        Cart $cart,
        ?User $user = null,
        ?string $pincode = null,
        ?string $paymentMethod = null,
        bool $openBox = false,
        ?Coupon $coupon = null,
    ): CartTotals {
        $cart->loadMissing(['items.product.categories:id', 'items.variant.attributeValues', 'items.personalizations.field', 'coupon']);
        $coupon ??= $cart->coupon;

        $lines = $cart->items
            ->filter(fn (CartItem $item) => $item->product !== null)
            ->map(function (CartItem $item) {
                $extras = $this->extrasFor($item);
                $base = (float) ($item->variant?->price ?? $item->product->price);
                [$auto, $label] = $this->automaticDiscount($item->product, $base);
                $qty = max(1, (int) $item->qty);
                $unit = round($base + $extras, 2);

                return [
                    'item' => $item,
                    'unit_price' => $unit,
                    'extras' => $extras,
                    'qty' => $qty,
                    'gross' => round($unit * $qty, 2),
                    'auto' => round($auto * $qty, 2),
                    'auto_label' => $label,
                    'coupon' => 0.0,
                    'tax_rate' => (float) $item->product->gst_rate,
                    'tax' => 0.0,
                    'net' => 0.0,
                ];
            })
            ->values()
            ->all();

        $subtotal = round(array_sum(array_column($lines, 'gross')), 2);
        $discount = round(array_sum(array_column($lines, 'auto')), 2);
        $merchandise = round($subtotal - $discount, 2);

        // Coupon
        $couponDiscount = 0.0;
        $couponMessage = null;
        $freeShipping = false;

        if ($coupon) {
            $check = $this->coupons->check($coupon, $user, $lines, $merchandise);

            if ($check->ok) {
                $eligible = $check->eligibleIndexes;
                $base = array_sum(array_map(fn ($i) => $lines[$i]['gross'] - $lines[$i]['auto'], $eligible));

                if ($coupon->type === CouponType::FreeShipping) {
                    $freeShipping = true;
                } else {
                    $couponDiscount = $coupon->type === CouponType::Percent
                        ? $base * (float) $coupon->value / 100
                        : (float) $coupon->value;

                    if ($coupon->max_discount) {
                        $couponDiscount = min($couponDiscount, (float) $coupon->max_discount);
                    }

                    $couponDiscount = round(min($couponDiscount, $base), 2);

                    // Share the coupon across eligible lines (for invoices and refunds).
                    $left = $couponDiscount;
                    foreach ($eligible as $n => $i) {
                        $lineBase = $lines[$i]['gross'] - $lines[$i]['auto'];
                        $share = $n === array_key_last($eligible) ? $left : round($couponDiscount * ($base > 0 ? $lineBase / $base : 0), 2);
                        $lines[$i]['coupon'] = $share;
                        $left = round($left - $share, 2);
                    }
                }
            } else {
                $couponMessage = $check->message;
                $coupon = null;
            }
        }

        $afterCoupon = round($merchandise - $couponDiscount, 2);

        // Shipping
        [$shipping, $freeShippingGap] = $this->shipping($afterCoupon, $pincode);
        if ($freeShipping) {
            $shipping = 0.0;
            $freeShippingGap = null;
        }

        // GST
        $inclusive = Setting::bool('gst_inclusive');
        $tax = 0.0;
        foreach ($lines as $i => $line) {
            $net = round($line['gross'] - $line['auto'] - $line['coupon'], 2);
            $rate = $line['tax_rate'];
            $lineTax = $inclusive ? $net * $rate / (100 + $rate) : $net * $rate / 100;
            $lines[$i]['net'] = $net;
            $lines[$i]['tax'] = round($lineTax, 2);
            $tax += $lines[$i]['tax'];
        }
        $tax = round($tax, 2);

        // Fees
        $codFee = $paymentMethod === 'cod' ? (float) Setting::get('cod_fee', 0) : 0.0;
        $openBoxFee = $openBox ? $this->openBoxFee($cart) : 0.0;

        $grand = round($afterCoupon + $shipping + ($inclusive ? 0 : $tax) + $codFee + $openBoxFee, 2);

        return new CartTotals(
            lines: $lines,
            subtotal: $subtotal,
            discount: $discount,
            coupon: $coupon,
            couponDiscount: $couponDiscount,
            couponMessage: $couponMessage,
            shipping: $shipping,
            freeShippingGap: $freeShippingGap,
            tax: $tax,
            taxInclusive: $inclusive,
            codFee: $codFee,
            openBoxFee: $openBoxFee,
            grandTotal: max(0, $grand),
            count: (int) array_sum(array_column($lines, 'qty')),
        );
    }

    /** Extra prices of the chosen options (e.g. "Handwritten script +₹30"). */
    public function extrasFor(CartItem $item): float
    {
        return round($item->personalizations->sum(function ($p) {
            $options = $p->field?->options ?? [];

            foreach ($options as $option) {
                if (($option['label'] ?? null) === $p->value_text) {
                    return (float) ($option['extra_price'] ?? 0);
                }
            }

            return 0;
        }), 2);
    }

    /**
     * @return array{0: float, 1: ?float} [charge, how much more to spend for free shipping]
     */
    public function shipping(float $orderValue, ?string $pincode = null): array
    {
        if ($orderValue <= 0) {
            return [0.0, null];
        }

        $rules = $this->memo['shipping'] ??= ShippingRule::query()->where('is_active', true)->orderBy('sort_order')->get();
        $freeAbove = $rules->where('type', ShippingRuleType::FreeAbove)->sortBy('threshold')->first();

        if ($freeAbove && $orderValue >= (float) $freeAbove->threshold) {
            return [0.0, null];
        }

        $gap = $freeAbove ? round((float) $freeAbove->threshold - $orderValue, 2) : null;

        if ($pincode) {
            $zone = $rules->where('type', ShippingRuleType::Zone)->first(fn ($rule) => collect($rule->pincode_prefixes ?? [])
                ->contains(fn ($prefix) => filled($prefix) && str_starts_with($pincode, (string) $prefix)));

            if ($zone) {
                return [(float) $zone->amount, $gap];
            }
        }

        $flat = $rules->firstWhere('type', ShippingRuleType::Flat);

        return [$flat ? (float) $flat->amount : 0.0, $gap];
    }

    /** One parcel, one opening: the highest fee among the gifts, else the store fee. */
    public function openBoxFee(Cart $cart): float
    {
        $store = (float) Setting::get('open_box_fee', 0);

        return (float) ($cart->items->map(fn ($item) => $item->product?->open_box_fee !== null ? (float) $item->product->open_box_fee : $store)->max() ?? 0);
    }

    public function cartAllowsOpenBox(Cart $cart): bool
    {
        return Setting::bool('open_box_enabled')
            && $cart->items->isNotEmpty()
            && $cart->items->every(fn ($item) => (bool) $item->product?->open_box_allowed);
    }

    public function cartAllowsCod(Cart $cart): bool
    {
        return Setting::bool('cod_enabled')
            && $cart->items->isNotEmpty()
            && $cart->items->every(fn ($item) => $item->product?->allow_cod && $item->personalizations->isEmpty());
    }

    // ── Memoised look-ups ───────────────────────────────────────────

    /** @return Collection<int, AutoDiscount> */
    private function runningOffers(): Collection
    {
        return $this->memo['offers'] ??= AutoDiscount::query()->running()->orderByDesc('priority')->get();
    }

    private function offerCovers(AutoDiscount $offer, Product $product): bool
    {
        $ids = array_map('intval', $offer->scope_ids ?? []);

        return match ($offer->scope) {
            DiscountScope::All => true,
            DiscountScope::Product => in_array($product->id, $ids, true),
            DiscountScope::Category => (bool) array_intersect($ids, $this->categoryIdsWithParents($product)),
            default => false,
        };
    }

    /** The product's categories plus every parent above them (an offer on "Keychains" covers "Photo Keychains"). */
    private function categoryIdsWithParents(Product $product): array
    {
        $parents = $this->memo['parents'] ??= DB::table('categories')->pluck('parent_id', 'id')->all();
        $ids = array_filter([$product->primary_category_id, ...($product->relationLoaded('categories') ? $product->categories->pluck('id')->all() : $product->categories()->pluck('categories.id')->all())]);
        $all = [];

        foreach ($ids as $id) {
            $guard = 0;
            while ($id && ! isset($all[$id]) && $guard++ < 10) {
                $all[$id] = true;
                $id = $parents[$id] ?? null;
            }
        }

        return array_map('intval', array_keys($all));
    }

    /** @return array<int, array{0: float, 1: string}> [percent, collection name] for live collections that discount this product */
    private function collectionDiscounts(Product $product): array
    {
        $this->memo['collections'] ??= $this->loadCollectionDiscounts();
        [$manual, $rules] = $this->memo['collections'];

        $found = $manual[$product->id] ?? [];

        foreach ($rules as [$ids, $percent, $name]) {
            if (isset($ids[$product->id])) {
                $found[] = [$percent, $name];
            }
        }

        return $found;
    }

    private function loadCollectionDiscounts(): array
    {
        $live = ProductCollection::query()->where('is_active', true)->get()->filter->isLive();
        $manual = [];
        $rules = [];

        $manualIds = $live->where('type', '!=', CollectionType::Rule)->pluck('name', 'id');
        if ($manualIds->isNotEmpty()) {
            DB::table('collection_product')
                ->whereIn('collection_id', $manualIds->keys())
                ->where('discount_percent', '>', 0)
                ->get(['collection_id', 'product_id', 'discount_percent'])
                ->each(function ($row) use (&$manual, $manualIds) {
                    $manual[$row->product_id][] = [(float) $row->discount_percent, $manualIds[$row->collection_id]];
                });
        }

        foreach ($live->where('type', CollectionType::Rule) as $collection) {
            if ((float) $collection->discount_percent > 0) {
                $rules[] = [array_flip($collection->resolveProducts()->pluck('id')->all()), (float) $collection->discount_percent, $collection->name];
            }
        }

        return [$manual, $rules];
    }
}
