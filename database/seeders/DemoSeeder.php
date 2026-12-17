<?php

namespace Database\Seeders;

use App\Enums\AdminRole;
use App\Enums\BannerPosition;
use App\Enums\CollectionType;
use App\Enums\CouponType;
use App\Enums\DeliveryEvent;
use App\Enums\DiscountScope;
use App\Enums\DiscountType;
use App\Enums\FieldType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Models\Admin;
use App\Models\AttributeValue;
use App\Models\AutoDiscount;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\DeliveryPartner;
use App\Models\DeliveryReview;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Lively demo data for local development: products with artwork,
 * customers, ~90 orders across every status, coupons, banners and reviews.
 * Never run in production.
 */
class DemoSeeder extends Seeder
{
    private array $palettes = [
        ['#fb7185', '#be123c'], ['#f9a8d4', '#be185d'], ['#fcd34d', '#c8963e'],
        ['#c4b5fd', '#7c3aed'], ['#fda4af', '#9f1239'], ['#fdba74', '#c2410c'],
        ['#a5b4fc', '#4338ca'], ['#86efac', '#15803d'],
    ];

    /** A few real-looking pincodes per city, so riders' areas match customers. */
    private const PINCODES = [
        'Chennai' => ['600001', '600017', '600028', '600040', '600042'],
        'Coimbatore' => ['641001', '641002', '641011', '641018', '641045'],
        'Madurai' => ['625001', '625002', '625020'],
        'Bengaluru' => ['560001', '560034', '560038', '560095'],
        'Hyderabad' => ['500001', '500032', '500081'],
        'Mumbai' => ['400001', '400050', '400076'],
        'Pune' => ['411001', '411038'],
        'Kochi' => ['682001', '682020'],
        'Delhi' => ['110001', '110017', '110092'],
        'Jaipur' => ['302001', '302017'],
    ];

    public function run(): void
    {
        if (app()->isProduction() || Product::exists()) {
            return;
        }

        mt_srand(14_02_2027);
        fake()->seed(1402);

        Admin::firstOrCreate(['email' => 'manager@giftsofloves.in'], ['name' => 'Meera Manager', 'password' => 'password', 'role' => AdminRole::Manager]);
        Admin::firstOrCreate(['email' => 'orders@giftsofloves.in'], ['name' => 'Ravi Packer', 'password' => 'password', 'role' => AdminRole::OrderStaff]);

        $this->deliveryTeam();
        $products = $this->products();
        $customers = $this->customers();
        $coupons = $this->promotions();
        $this->collections($products);
        $this->banners();
        $this->orders($products, $customers, $coupons);
        $this->deliveryStory();
        $this->reviews($products, $customers);
    }

    // ── Delivery team ────────────────────────────────────────────

    private function deliveryTeam(): void
    {
        $riders = [
            ['Karthik Selvam', '9842012345', 'Bike', 'TN 66 K 4521', ['Coimbatore'], true],
            ['Anitha Raj', '9843098765', 'Scooter', 'TN 37 AB 1180', ['Madurai'], true],
            ['Suresh Babu', '9940011223', 'Bike', 'TN 09 CX 7788', ['Chennai'], true],
            ['Imran Khan', '9886055443', 'Van', 'KA 03 MN 2210', ['Bengaluru', 'Hyderabad'], false],
        ];

        foreach ($riders as [$name, $phone, $vehicle, $number, $cities, $openBox]) {
            $rider = DeliveryPartner::create([
                'name' => $name,
                'phone' => $phone,
                'vehicle_type' => $vehicle,
                'vehicle_number' => $number,
                'notes' => $openBox ? 'Careful with fragile gifts.' : null,
                // Demo only: every rider can sign in to /rider with their phone and "password".
                'can_login' => true,
                'password' => 'password',
            ]);

            foreach ($cities as $city) {
                foreach (self::PINCODES[$city] as $pincode) {
                    $rider->pincodes()->create(['pincode' => $pincode]);
                }
            }
        }
    }

    /** Give delivered / on-the-road orders a believable delivery log, some open-box checks and ratings. */
    private function deliveryStory(): void
    {
        $orders = Order::query()
            ->whereNotNull('delivery_partner_id')
            ->whereIn('status', [OrderStatus::Shipped->value, OrderStatus::OutForDelivery->value, OrderStatus::Delivered->value])
            ->with('deliveryLogs')
            ->get();

        foreach ($orders as $i => $order) {
            $start = $order->placed_at->copy()->addDays(2)->setTime(10, 15);
            $order->deliveryLogs()->update(['created_at' => $order->placed_at, 'updated_at' => $order->placed_at]);

            if ($i % 3 === 0 && $order->openBoxBlockers()->isEmpty()) {
                $order->forceFill(['open_box_delivery' => true, 'open_box_fee' => $order->openBoxDefaultFee()])->saveQuietly();
            }

            $steps = [[DeliveryEvent::PickedUp, null, 0]];

            if ($order->status !== OrderStatus::Shipped) {
                $steps[] = [DeliveryEvent::OutForDelivery, null, 1];
            }

            if ($order->status === OrderStatus::Delivered) {
                if ($i % 5 === 1) {
                    $steps[] = [DeliveryEvent::Attempted, 'Customer not reachable, will retry tomorrow.', 2];
                }
                if ($order->open_box_delivery) {
                    $steps[] = [DeliveryEvent::OpenBoxAccepted, 'Customer checked the print and accepted.', 3];
                    $order->forceFill(['open_box_result' => 'accepted'])->saveQuietly();
                }
                $steps[] = [DeliveryEvent::Delivered, $i % 4 === 0 ? 'Handed to the customer’s mother.' : null, 3];
            }

            foreach ($steps as [$event, $note, $offset]) {
                $at = $start->copy()->addDays($offset)->addMinutes(mt_rand(0, 300));
                $log = $order->deliveryLogs()->create(['delivery_partner_id' => $order->delivery_partner_id, 'event' => $event, 'note' => $note]);
                $log->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
            }

            if ($order->status === OrderStatus::Delivered && $i % 3 !== 2) {
                DeliveryReview::create([
                    'order_id' => $order->id,
                    'delivery_partner_id' => $order->delivery_partner_id,
                    'user_id' => $order->user_id,
                    'rating' => fake()->randomElement([5, 5, 5, 4, 4, 3]),
                    'comment' => fake()->optional(0.6)->randomElement([
                        'Very polite, called before coming.',
                        'Delivered on time and the box was perfect.',
                        'Waited while I checked the gift. Thank you!',
                        'A bit late but very friendly.',
                    ]),
                ]);
            }
        }
    }

    // ── Artwork ──────────────────────────────────────────────────

    private function art(string $title, string $emoji, int $palette, string $dir, string $disk = 'public', int $w = 800, int $h = 800): string
    {
        [$a, $b] = $this->palettes[$palette % count($this->palettes)];
        $label = e(Str::limit($title, 26, '…'));
        $cx = (int) ($w / 2);
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {$w} {$h}">
  <defs>
    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$a}"/><stop offset="1" stop-color="{$b}"/></linearGradient>
    <radialGradient id="l" cx=".3" cy=".2" r=".8"><stop offset="0" stop-color="#fff" stop-opacity=".55"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient>
  </defs>
  <rect width="{$w}" height="{$h}" fill="url(#g)"/>
  <rect width="{$w}" height="{$h}" fill="url(#l)"/>
  <circle cx="{$w}" cy="0" r="{$cx}" fill="#fff" fill-opacity=".08"/>
  <circle cx="0" cy="{$h}" r="{$cx}" fill="#fff" fill-opacity=".06"/>
  <text x="50%" y="46%" text-anchor="middle" dominant-baseline="middle" font-size="{$this->px($w, .26)}">{$emoji}</text>
  <text x="50%" y="76%" text-anchor="middle" font-family="Georgia, serif" font-size="{$this->px($w, .055)}" font-weight="600" fill="#fff">{$label}</text>
  <text x="50%" y="84%" text-anchor="middle" font-family="Georgia, serif" font-style="italic" font-size="{$this->px($w, .032)}" fill="#fff" fill-opacity=".8">Gifts of Loves</text>
</svg>
SVG;

        $path = $dir.'/'.Str::slug($title).'-'.Str::random(5).'.svg';
        Storage::disk($disk)->put($path, $svg);

        return $path;
    }

    private function px(int $w, float $ratio): int
    {
        return (int) round($w * $ratio);
    }

    // ── Catalogue ────────────────────────────────────────────────

    private function products(): array
    {
        $cat = fn (string $name) => Category::where('name', $name)->value('id');
        $size = AttributeValue::whereHas('attribute', fn ($q) => $q->where('name', 'Size'))->pluck('id', 'value');
        $box = AttributeValue::whereHas('attribute', fn ($q) => $q->where('name', 'Gift box'))->pluck('id', 'value');

        $name = ['label' => 'Name to engrave', 'type' => FieldType::Text, 'max_length' => 12, 'help_text' => 'Up to 12 letters'];
        $photo = fn (int $min, int $max, string $label = 'Your photos') => ['label' => $label, 'type' => FieldType::Photo, 'min_files' => $min, 'max_files' => $max, 'help_text' => 'Clear, bright photos work best'];
        $message = ['label' => 'Message for the card', 'type' => FieldType::Textarea, 'max_length' => 200, 'is_required' => false];
        $font = ['label' => 'Font style', 'type' => FieldType::Select, 'options' => [['label' => 'Classic serif', 'extra_price' => 0], ['label' => 'Handwritten script', 'extra_price' => 30]]];
        $date = ['label' => 'Special date', 'type' => FieldType::Date, 'is_required' => false];

        $catalogue = [
            ['Moonlight Wooden Name Keychain', 'Wooden Name Keychains', '🔑', 199, 299, 70, [$name, $font], false, 48, null],
            ['Heart Photo Keychain', 'Photo Keychains', '💗', 249, 349, 80, [$photo(1, 2)], true, 0, null],
            ['Couple Photo Keychain Set', 'Photo Keychains', '💑', 399, 549, 140, [$photo(2, 2), $date], true, 0, null],
            ['Classic Wooden Photo Frame', 'Photo Frames', '🖼️', 649, 899, 260, [$photo(1, 1), $message], true, 0, ['4×6' => 649, '6×8' => 849, '8×10' => 1099]],
            ['Mini Polaroid Frame Trio', 'Mini Photo Frames', '📸', 449, 599, 160, [$photo(3, 3)], true, 0, null],
            ['Starry Night Acrylic Frame', 'Photo Frames', '🌙', 899, 1299, 380, [$photo(1, 1), $name, $date], true, 0, null],
            ['Memory Lane Mini Album', 'Mini Albums', '📔', 799, 1099, 300, [$photo(10, 20, 'Album photos'), $message], true, 0, null],
            ['Pocket Love Book', 'Mini Albums', '💌', 549, 699, 190, [$photo(6, 12, 'Photos for the pages'), $message], true, 0, null],
            ['2027 Photo Desk Calendar', 'Calendars 2027', '📅', 499, 699, 170, [$photo(12, 12, 'One photo per month')], true, 0, null],
            ['2027 Wall Calendar (A4)', 'Calendars 2027', '🗓️', 699, 899, 250, [$photo(12, 13, 'Photos for each month')], true, 0, null],
            ['Infinity Name Bracelet', 'Name Bracelets', '📿', 349, 499, 110, [$name], false, 4, null],
            ['Couple Name Bracelets (Pair)', 'Name Bracelets', '💞', 599, 799, 210, [['label' => 'His name', 'type' => FieldType::Text, 'max_length' => 10], ['label' => 'Her name', 'type' => FieldType::Text, 'max_length' => 10]], false, 22, null],
            ['Engraved Leather Wallet', 'Leather Name-Customized', '👛', 899, 1299, 420, [$name, $font], false, 3, null],
            ['Personalised Leather Diary', 'Leather Name-Customized', '📓', 749, 999, 330, [$name], false, 15, null],
            ['Valentine Love Hamper', 'Hampers', '🧺', 1499, 1999, 780, [$photo(1, 3), $message], true, 0, ['With gift box' => 1499, 'Without box' => 1299]],
            ['Birthday Surprise Box', 'Hampers', '🎁', 1199, 1499, 600, [$name, $message], true, 0, null],
            ['Vintage Brass Music Box', 'Vintage Gifts', '🎶', 1299, 1699, 640, [], false, 6, null],
            ['Retro Love Letter Scroll', 'Vintage Gifts', '📜', 399, 499, 120, [$message], false, 2, null],
            ['2027 Daily Planner', '2027 Planners', '🗒️', 549, 699, 210, [$name], false, 40, null],
            ['2027 Goals Planner (Leather)', '2027 Planners', '✨', 899, 1199, 360, [$name, $font], false, 1, null],
            ['Tiny Heart Fridge Magnets (Set of 6)', 'Photo Frames', '🧲', 299, 399, 90, [$photo(6, 6)], true, 0, null],
            ['Rose Gold Name Necklace', 'Name Bracelets', '🌹', 799, 1099, 330, [$name], false, 0, null],
        ];

        $products = [];

        foreach ($catalogue as $i => [$title, $category, $emoji, $price, $mrp, $cost, $fields, $madeToOrder, $stock, $variants]) {
            $product = Product::create([
                'name' => $title,
                'sku' => 'GOL-'.str_pad((string) ($i + 101), 4, '0', STR_PAD_LEFT),
                'short_description' => fake()->randomElement([
                    'Handcrafted and personalised just for them.',
                    'A little keepsake that says a lot.',
                    'Made by hand, wrapped with love.',
                    'Turn your favourite memory into something they can hold.',
                ]),
                'description' => '<p>'.fake()->paragraph(3).'</p><ul><li>Personalised by our artisans</li><li>Gift-ready packaging</li><li>Ships across India</li></ul>',
                'primary_category_id' => $cat($category),
                'price' => $price,
                'compare_at_price' => $mrp,
                'cost_price' => $cost,
                'gst_rate' => 12,
                'weight_grams' => mt_rand(80, 900),
                'is_made_to_order' => $madeToOrder,
                'production_days' => $madeToOrder ? mt_rand(2, 4) : null,
                'track_stock' => ! $madeToOrder,
                'stock_qty' => $stock,
                // Most gifts can be checked at the door; a few are sealed.
                'open_box_allowed' => $i % 5 !== 2,
                'open_box_fee' => $i % 7 === 0 ? 79 : null,
                'is_featured' => $i % 4 === 0,
                'status' => $i === 21 ? ProductStatus::Draft : ProductStatus::Active,
                'created_at' => now()->subDays(mt_rand(5, 120)),
            ]);

            $product->images()->create(['path' => $this->art($title, $emoji, $i, 'products'), 'alt' => $title, 'is_primary' => true, 'sort_order' => 0]);
            $product->images()->create(['path' => $this->art($title, '💝', $i + 3, 'products'), 'alt' => $title.' gift box', 'sort_order' => 1]);

            foreach ($fields as $sort => $field) {
                $product->personalizationFields()->create([...$field, 'sort_order' => $sort, 'is_required' => $field['is_required'] ?? true]);
            }

            foreach ($variants ?? [] as $value => $variantPrice) {
                $valueId = $size[$value] ?? $box[$value] ?? null;
                $variant = $product->variants()->create(['sku' => $product->sku.'-'.Str::upper(Str::slug($value)), 'price' => $variantPrice, 'compare_at_price' => round($variantPrice * 1.35), 'stock_qty' => mt_rand(3, 30)]);
                $valueId && $variant->attributeValues()->attach($valueId);
            }

            $products[] = $product->fresh(['personalizationFields', 'primaryImage', 'variants.attributeValues']);
        }

        return $products;
    }

    private function customers(): array
    {
        $customers = [];

        for ($i = 0; $i < 34; $i++) {
            $first = fake('en_IN')->firstName();
            $last = fake('en_IN')->lastName();
            $joined = now()->subDays(mt_rand(1, 160));

            $user = User::create([
                'name' => "{$first} {$last}",
                'email' => Str::lower($first.'.'.$last.$i).'@example.com',
                'phone' => '9'.mt_rand(100000000, 999999999),
                'password' => 'password',
                'email_verified_at' => $joined,
                'status' => $i === 7 ? 'blocked' : 'active',
                // Most customers share a birthday; two of them have it this week.
                'date_of_birth' => match (true) {
                    $i === 2 => today()->subYears(29)->toDateString(),
                    $i === 5 => today()->addDays(3)->subYears(34)->toDateString(),
                    $i % 4 === 3 => null,
                    default => Carbon::create(mt_rand(1968, 2004), mt_rand(1, 12), mt_rand(1, 28))->toDateString(),
                },
                'birthday_wishes' => $i !== 11,
            ]);
            $user->forceFill(['created_at' => $joined])->saveQuietly();

            $user->addresses()->create([
                'name' => $user->name,
                'phone' => $user->phone,
                'line1' => mt_rand(1, 220).', '.fake('en_IN')->streetName(),
                'line2' => fake()->optional()->randomElement(['Near City Mall', 'Opp. Bus Stand', 'Flat '.mt_rand(101, 904), 'Behind Temple Road', 'Block '.mt_rand(1, 12)]),
                'landmark' => fake()->optional()->randomElement(['Near temple', 'Opp. bus stand', 'Behind city mall']),
                'city' => $city = fake()->randomElement(['Chennai', 'Coimbatore', 'Bengaluru', 'Hyderabad', 'Mumbai', 'Pune', 'Kochi', 'Madurai', 'Delhi', 'Jaipur']),
                'state' => match ($city) {
                    'Chennai', 'Coimbatore', 'Madurai' => 'Tamil Nadu',
                    'Bengaluru' => 'Karnataka', 'Hyderabad' => 'Telangana', 'Mumbai', 'Pune' => 'Maharashtra',
                    'Kochi' => 'Kerala', 'Delhi' => 'Delhi', default => 'Rajasthan',
                },
                'pincode' => fake()->randomElement(self::PINCODES[$city]),
                'is_default' => true,
            ]);

            $customers[] = $user->load('addresses');
        }

        return $customers;
    }

    private function promotions(): array
    {
        $coupons = [
            Coupon::create(['code' => 'LOVE20', 'description' => 'Valentine campaign on Instagram', 'type' => CouponType::Percent, 'value' => 20, 'max_discount' => 200, 'min_order_value' => 999, 'starts_at' => now()->subDays(40), 'ends_at' => now()->addDays(60), 'usage_limit' => 300, 'per_user_limit' => 1]),
            Coupon::create(['code' => 'WELCOME10', 'description' => 'First order welcome', 'type' => CouponType::Percent, 'value' => 10, 'max_discount' => 150, 'first_order_only' => true, 'per_user_limit' => 1]),
            Coupon::create(['code' => 'FREESHIP', 'description' => 'Free delivery weekend', 'type' => CouponType::FreeShipping, 'value' => 0, 'min_order_value' => 499, 'ends_at' => now()->addDays(10)]),
            Coupon::create(['code' => 'FLAT100', 'description' => 'WhatsApp broadcast', 'type' => CouponType::Fixed, 'value' => 100, 'min_order_value' => 799, 'ends_at' => now()->subDays(3)]),
            Coupon::create(['code' => 'DIWALI27', 'description' => 'Festive drop', 'type' => CouponType::Percent, 'value' => 15, 'max_discount' => 250, 'starts_at' => now()->addDays(20), 'is_active' => true]),
        ];

        AutoDiscount::create(['name' => 'Keychain Fest', 'type' => DiscountType::Percent, 'value' => 10, 'scope' => DiscountScope::Category, 'scope_ids' => Category::where('name', 'like', '%Keychain%')->pluck('id')->all(), 'starts_at' => now()->subDays(2), 'ends_at' => now()->addDays(12), 'priority' => 10]);
        AutoDiscount::create(['name' => 'Valentine week hampers', 'type' => DiscountType::Fixed, 'value' => 150, 'scope' => DiscountScope::Category, 'scope_ids' => Category::where('name', 'Hampers')->pluck('id')->all(), 'starts_at' => now()->addDays(30), 'ends_at' => now()->addDays(40), 'priority' => 5]);

        return $coupons;
    }

    private function collections(array $products): void
    {
        $valentine = ProductCollection::create(['name' => 'Valentine’s Day Edition', 'type' => CollectionType::Manual, 'description' => 'For the one who makes every day feel like the 14th.', 'banner_image' => $this->art('Valentine’s Day Edition', '💘', 0, 'collections', w: 1200, h: 500), 'sort_order' => 0]);
        $valentine->products()->attach(collect($products)->filter(fn ($p) => Str::contains($p->name, ['Heart', 'Couple', 'Love', 'Rose', 'Starry']))->pluck('id'));

        ProductCollection::create(['name' => 'Under ₹299', 'slug' => 'under-299', 'type' => CollectionType::Rule, 'rules' => ['price_lte' => 299], 'banner_image' => $this->art('Under ₹299', '🎀', 2, 'collections', w: 1200, h: 500), 'sort_order' => 1]);
        ProductCollection::create(['name' => 'New Arrivals', 'type' => CollectionType::Rule, 'rules' => ['new_within_days' => 45], 'banner_image' => $this->art('New Arrivals', '🌟', 3, 'collections', w: 1200, h: 500), 'sort_order' => 2]);
        $best = ProductCollection::create(['name' => 'Best Sellers', 'type' => CollectionType::Manual, 'banner_image' => $this->art('Best Sellers', '🏆', 5, 'collections', w: 1200, h: 500), 'sort_order' => 3]);
        $best->products()->attach(collect($products)->take(6)->pluck('id'));

        // A coupon that works only on the Valentine collection.
        Coupon::create([
            'code' => 'VALENTINE15',
            'description' => 'Only on the Valentine’s Day Edition collection',
            'type' => CouponType::Percent,
            'value' => 15,
            'max_discount' => 250,
            'applies_to' => 'collections',
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->addDays(50),
        ])->collections()->attach($valentine->id);
    }

    private function banners(): void
    {
        $banners = [
            ['Love, framed forever', 'Valentine’s Day Edition is here', '🖼️', 0, '/collection/valentines-day-edition'],
            ['Your 2027, in photos', 'Calendars & planners for the year ahead', '📅', 3, '/category/calendars-2027'],
            ['Little gifts, big smiles', 'Everything under ₹299', '🎀', 2, '/collection/under-299'],
        ];

        foreach ($banners as $i => [$title, $subtitle, $emoji, $palette, $link]) {
            Banner::create([
                'title' => $title, 'subtitle' => $subtitle, 'button_text' => 'Shop now', 'link' => $link,
                'image' => $this->art($title, $emoji, $palette, 'banners', w: 1600, h: 600),
                'mobile_image' => $this->art($title, $emoji, $palette, 'banners', w: 800, h: 1000),
                'position' => BannerPosition::HomeHero, 'sort_order' => $i,
            ]);
        }
    }

    // ── Orders ───────────────────────────────────────────────────

    private function orders(array $products, array $customers, array $coupons): void
    {
        $live = collect($products)->filter(fn ($p) => $p->status === ProductStatus::Active)->values();
        $admin = Admin::first();

        for ($n = 0; $n < 92; $n++) {
            // More orders recently; a little Valentine bump in the last two weeks.
            $daysAgo = (int) floor(pow(mt_rand(0, 1000) / 1000, 1.6) * 60);
            $placed = now()->subDays($daysAgo)->setTime(mt_rand(8, 22), mt_rand(0, 59));
            $status = $this->statusFor($daysAgo, $n);
            $customer = $customers[array_rand($customers)];
            $address = $customer->addresses->first()->toSnapshot();

            $order = Order::create([
                'user_id' => $customer->id,
                'status' => $status,
                'payment_method' => 'razorpay',
                'payment_status' => match ($status) {
                    OrderStatus::PendingPayment => PaymentStatus::Pending,
                    OrderStatus::PaymentFailed => PaymentStatus::Failed,
                    OrderStatus::Refunded => PaymentStatus::Refunded,
                    default => PaymentStatus::Paid,
                },
                'shipping_address' => $address,
                'customer_note' => $n % 9 === 0 ? fake()->randomElement(['It’s a surprise, please don’t include the price!', 'Please deliver before the 14th 🙏', 'Gift wrap in red if possible ♥']) : null,
                'placed_at' => $placed,
                'created_at' => $placed,
            ]);

            $subtotal = 0;
            $tax = 0;

            foreach (collect($live)->random(mt_rand(1, 3)) as $product) {
                $variant = $product->variants->first();
                $qty = mt_rand(1, 10) > 8 ? 2 : 1;
                $unit = (float) ($variant?->price ?? $product->price);
                $line = $unit * $qty;
                $subtotal += $line;
                $tax += round($line - $line / 1.12, 2);

                $item = $order->items()->create([
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'variant_label' => $variant?->label,
                    'sku' => $variant?->sku ?? $product->sku,
                    'image' => $product->primaryImage?->path,
                    'unit_price' => $unit,
                    'qty' => $qty,
                    'tax_rate' => 12,
                    'tax_amount' => round($line - $line / 1.12, 2),
                    'line_total' => $line,
                ]);

                foreach ($product->personalizationFields as $field) {
                    $isPhoto = $field->type === FieldType::Photo;
                    $missing = $isPhoto && $status === OrderStatus::WaitingForPhotos;
                    $count = $isPhoto ? min(4, max(1, (int) $field->min_files)) : 0;

                    $item->personalizations()->create([
                        'field_label' => $field->label,
                        'type' => $field->type,
                        'is_required' => $field->is_required,
                        'min_files' => $field->min_files,
                        'value_text' => $isPhoto ? null : match ($field->type) {
                            FieldType::Text => Str::limit(fake('en_IN')->firstName(), (int) ($field->max_length ?: 12), ''),
                            FieldType::Textarea => fake()->randomElement(['Happy anniversary, my love ♥', 'To the best Amma in the world', 'Forever & always', 'Happy birthday, bestie!']),
                            FieldType::Select => $field->options[array_rand($field->options)]['label'] ?? null,
                            FieldType::Date => $placed->copy()->subYears(mt_rand(1, 8))->toDateString(),
                            default => null,
                        },
                        'file_paths' => $isPhoto && ! $missing
                            ? collect(range(1, $count))->map(fn ($k) => $this->art('Photo '.$k, fake()->randomElement(['🥰', '🌸', '🏖️', '🎂', '👨‍👩‍👧', '🐶', '🌅']), mt_rand(0, 7), "customer-photos/{$order->id}", 'local', 600, 600))->all()
                            : [],
                    ]);
                }
            }

            $coupon = $n % 5 === 0 ? $coupons[array_rand(array_slice($coupons, 0, 3))] : null;
            $couponDiscount = 0;
            if ($coupon && $coupon->type === CouponType::Percent) {
                $couponDiscount = min(round($subtotal * $coupon->value / 100), (float) ($coupon->max_discount ?? PHP_INT_MAX));
            }
            $shipping = $subtotal >= 999 || $coupon?->type === CouponType::FreeShipping ? 0 : 79;
            $grand = $subtotal - $couponDiscount + $shipping;

            $order->update([
                'subtotal' => $subtotal, 'coupon_code' => $coupon?->code, 'coupon_discount' => $couponDiscount,
                'shipping_total' => $shipping, 'tax_total' => $tax, 'grand_total' => $grand,
                'delivered_at' => $status === OrderStatus::Delivered ? $placed->copy()->addDays(mt_rand(4, 7)) : null,
                'cancelled_at' => $status === OrderStatus::Cancelled ? $placed->copy()->addHours(5) : null,
            ]);

            if ($coupon) {
                $order->couponRedemption()->create(['coupon_id' => $coupon->id, 'user_id' => $customer->id, 'discount_amount' => $couponDiscount ?: $shipping]);
                $coupon->increment('times_used');
            }

            if ($order->payment_status !== PaymentStatus::Pending) {
                $order->payments()->create([
                    'razorpay_order_id' => 'order_'.Str::random(14),
                    'razorpay_payment_id' => $order->payment_status === PaymentStatus::Failed ? null : 'pay_'.Str::random(14),
                    'amount' => $grand,
                    'status' => $order->payment_status === PaymentStatus::Failed ? 'failed' : 'captured',
                    'method' => fake()->randomElement(['upi', 'upi', 'upi', 'card', 'netbanking']),
                ]);
            }

            if ($status === OrderStatus::Refunded) {
                $order->refunds()->create(['amount' => $grand, 'reason' => 'Damaged in transit', 'status' => 'processed', 'created_by' => $admin?->id, 'created_at' => $placed->copy()->addDays(8)]);
            }

            $this->history($order, $status, $placed, $admin);
        }
    }

    private function statusFor(int $daysAgo, int $n): OrderStatus
    {
        if ($n % 23 === 0) {
            return OrderStatus::Cancelled;
        }
        if ($n % 31 === 0) {
            return OrderStatus::Refunded;
        }

        return match (true) {
            $daysAgo === 0 => [OrderStatus::Confirmed, OrderStatus::Confirmed, OrderStatus::WaitingForPhotos, OrderStatus::PendingPayment][$n % 4],
            $daysAgo <= 2 => [OrderStatus::Confirmed, OrderStatus::BeingMade, OrderStatus::BeingMade, OrderStatus::WaitingForPhotos, OrderStatus::PaymentFailed][$n % 5],
            $daysAgo <= 4 => [OrderStatus::BeingMade, OrderStatus::ReadyToShip, OrderStatus::ReadyToShip][$n % 3],
            $daysAgo <= 7 => [OrderStatus::Shipped, OrderStatus::Shipped, OrderStatus::OutForDelivery, OrderStatus::Delivered][$n % 4],
            default => OrderStatus::Delivered,
        };
    }

    /** Writes a believable status timeline (and shipment) for a demo order. */
    private function history(Order $order, OrderStatus $final, Carbon $placed, ?Admin $admin): void
    {
        $path = match ($final) {
            OrderStatus::PendingPayment => [],
            OrderStatus::PaymentFailed => [OrderStatus::PaymentFailed],
            OrderStatus::Cancelled => [OrderStatus::Confirmed, OrderStatus::Cancelled],
            OrderStatus::Refunded => [OrderStatus::Confirmed, OrderStatus::BeingMade, OrderStatus::ReadyToShip, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Refunded],
            default => array_slice(
                [OrderStatus::Confirmed, OrderStatus::BeingMade, OrderStatus::ReadyToShip, OrderStatus::Shipped, OrderStatus::OutForDelivery, OrderStatus::Delivered],
                0,
                array_search($final, [OrderStatus::Confirmed, OrderStatus::BeingMade, OrderStatus::ReadyToShip, OrderStatus::Shipped, OrderStatus::OutForDelivery, OrderStatus::Delivered], true) + 1,
            ),
        };

        if ($final === OrderStatus::WaitingForPhotos) {
            $path = [OrderStatus::Confirmed, OrderStatus::WaitingForPhotos];
        }

        $from = OrderStatus::PendingPayment;
        $time = $placed->copy();

        foreach ($path as $i => $to) {
            $time = $i === 0 ? $placed->copy()->addMinutes(2) : $time->copy()->addHours(mt_rand(8, 30));
            $time = $time->isFuture() ? now()->subMinutes(mt_rand(5, 90)) : $time;

            $order->statusHistory()->create([
                'from_status' => $from,
                'to_status' => $to,
                'note' => match ($to) {
                    OrderStatus::Confirmed => 'Payment received via Razorpay.',
                    OrderStatus::WaitingForPhotos => 'Waiting for the customer to upload photos.',
                    OrderStatus::Cancelled => 'Cancelled at the customer’s request.',
                    default => null,
                },
                'changed_by' => $i === 0 ? null : $admin?->id,
                'notify_customer' => true,
                'created_at' => $time,
                'updated_at' => $time,
            ]);

            if ($to === OrderStatus::Shipped) {
                $courier = fake()->randomElement(['DTDC', 'Delhivery', 'Blue Dart', 'India Post']);
                $shipment = $order->shipments()->create([
                    'courier_name' => $courier,
                    'awb_number' => (string) mt_rand(100000000, 999999999),
                    'tracking_url' => 'https://www.google.com/search?q='.urlencode($courier.' tracking'),
                    'status' => 'shipped',
                    'shipped_at' => $time,
                    'expected_delivery_at' => $time->copy()->addDays(4),
                ]);
                $shipment->events()->create(['status' => 'Shipped', 'location' => 'Chennai hub', 'description' => "Handed over to {$courier}", 'event_time' => $time]);
            }

            if ($to === OrderStatus::Delivered && ($shipment = $order->shipments()->first())) {
                $shipment->update(['status' => 'delivered', 'delivered_at' => $time]);
                $shipment->events()->create(['status' => 'Delivered', 'location' => $order->shipping_address['city'] ?? null, 'event_time' => $time]);
            }

            $from = $to;
        }
    }

    private function reviews(array $products, array $customers): void
    {
        $lines = [
            [5, 'Made my wife cry happy tears', 'The engraving was perfect and it arrived two days early. Packaging was gorgeous.'],
            [5, 'Better than the photos', 'Colours were bright and the photos printed beautifully. Will order again for Amma’s birthday.'],
            [4, 'Lovely gift', 'Really cute. Delivery took a day longer than expected but worth it.'],
            [5, 'So easy to upload photos', 'Loved that I could add my photos on the website itself instead of WhatsApp.'],
            [3, 'Good, but smaller than expected', 'Quality is nice, check the size before ordering.'],
            [5, 'Perfect anniversary gift', 'He keeps it on his desk now. Thank you Gifts of Loves!'],
        ];

        foreach (range(1, 18) as $i) {
            [$rating, $title, $body] = $lines[$i % count($lines)];

            Review::create([
                'product_id' => $products[$i % count($products)]->id,
                'user_id' => $customers[$i % count($customers)]->id,
                'rating' => $rating,
                'title' => $title,
                'body' => $body,
                'status' => $i % 4 === 0 ? ReviewStatus::Pending : ReviewStatus::Approved,
                'created_at' => now()->subDays(mt_rand(0, 40)),
            ]);
        }
    }
}
