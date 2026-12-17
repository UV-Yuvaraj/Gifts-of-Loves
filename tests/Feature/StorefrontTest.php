<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Enums\DiscountScope;
use App\Enums\DiscountType;
use App\Enums\FieldType;
use App\Enums\ProductStatus;
use App\Livewire\CartPage;
use App\Livewire\ProductBuyBox;
use App\Models\AutoDiscount;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\User;
use App\Services\CartService;
use App\Services\PriceCalculator;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        Storage::fake('local');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
    }

    private function plainProduct(): Product
    {
        $product = Product::active()->whereDoesntHave('personalizationFields')->whereDoesntHave('variants')->firstOrFail();
        $product->update(['is_made_to_order' => true]); // no stock limits in these tests

        return $product;
    }

    public function test_shop_pages_load_for_guests(): void
    {
        $product = Product::active()->firstOrFail();

        foreach ([
            '/',
            '/category/'.Category::where('is_active', true)->firstOrFail()->slug,
            '/collection/'.ProductCollection::where('is_active', true)->get()->first->isLive()->slug,
            '/product/'.$product->slug,
            '/search?q='.urlencode(substr($product->name, 0, 5)),
            '/search?sale=1&sort=price_asc',
            '/cart',
            '/track',
            '/faq',
            '/contact',
            '/page/'.Page::firstOrFail()->slug,
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->getJson('/search/suggest?q='.urlencode(substr($product->name, 0, 4)))->assertOk()->assertJsonStructure(['products', 'categories']);
    }

    public function test_draft_products_and_hidden_categories_are_not_found(): void
    {
        $product = Product::firstOrFail();
        $product->update(['status' => ProductStatus::Draft]);
        $this->get('/product/'.$product->slug)->assertNotFound();

        $category = Category::firstOrFail();
        $category->update(['is_active' => false]);
        $this->get('/category/'.$category->slug)->assertNotFound();
    }

    public function test_guest_can_add_a_plain_gift_and_the_same_gift_adds_up(): void
    {
        $product = $this->plainProduct();

        Livewire::test(ProductBuyBox::class, ['product' => $product])
            ->set('qty', 2)
            ->call('addToCart')
            ->assertHasNoErrors()
            ->assertDispatched('cart-updated');

        $cart = Cart::whereNull('user_id')->latest('id')->firstOrFail();
        $this->assertSame(2, (int) $cart->items()->sum('qty'));

        // The cart is found again through its cookie, and the same plain gift is merged into one line.
        app()->forgetScopedInstances();
        Livewire::withCookie(CartService::COOKIE, $cart->cart_token)
            ->test(ProductBuyBox::class, ['product' => $product])
            ->call('addToCart');
        $this->assertSame(1, $cart->items()->count());
        $this->assertSame(3, (int) $cart->items()->sum('qty'));
    }

    public function test_personalised_gift_needs_its_required_fields_and_keeps_photos_private(): void
    {
        $product = $this->plainProduct();
        $name = $product->personalizationFields()->create(['label' => 'Name', 'type' => FieldType::Text, 'is_required' => true, 'max_length' => 12, 'sort_order' => 0]);
        $photo = $product->personalizationFields()->create(['label' => 'Photos', 'type' => FieldType::Photo, 'is_required' => true, 'min_files' => 1, 'max_files' => 2, 'sort_order' => 1]);

        Livewire::test(ProductBuyBox::class, ['product' => $product->fresh()])
            ->call('addToCart')
            ->assertHasErrors(["answers.{$name->id}", "photos.{$photo->id}"]);

        Livewire::test(ProductBuyBox::class, ['product' => $product->fresh()])
            ->set("answers.{$name->id}", 'A name that is far too long')
            ->call('addToCart')
            ->assertHasErrors(["answers.{$name->id}"]);

        Livewire::test(ProductBuyBox::class, ['product' => $product->fresh()])
            ->set("answers.{$name->id}", 'Ananya')
            ->set("photos.{$photo->id}", [UploadedFile::fake()->image('us.jpg', 800, 600)])
            ->call('addToCart')
            ->assertHasNoErrors();

        $item = Cart::latest('id')->firstOrFail()->items()->with('personalizations')->firstOrFail();
        $this->assertSame('Ananya', $item->personalizations->firstWhere('field_id', $name->id)->value_text);

        $paths = $item->personalizations->firstWhere('field_id', $photo->id)->file_paths;
        $this->assertCount(1, $paths);
        Storage::disk('local')->assertExists($paths[0]);
        Storage::disk('public')->assertMissing($paths[0]);

        // Someone else (a visitor without this cart's cookie) can't open the photo.
        app()->forgetScopedInstances();
        $this->get(route('cart.photo', [$item->personalizations->firstWhere('field_id', $photo->id), 0]))->assertNotFound();
    }

    public function test_prices_use_the_best_offer_coupons_and_shipping_rules(): void
    {
        $product = $this->plainProduct();
        $product->update(['price' => 500, 'compare_at_price' => 700, 'gst_rate' => 12]);
        AutoDiscount::query()->update(['is_active' => false]);
        ProductCollection::query()->update(['is_active' => false]);
        Coupon::query()->update(['is_active' => false]);

        $prices = app(PriceCalculator::class);
        $this->assertSame(500.0, $prices->offer($product)->final);
        $this->assertSame(29, $prices->offer($product)->percentOff()); // vs MRP 700

        // Store offer 10% on its category, and a collection with 20% on it: the better one wins.
        AutoDiscount::create(['name' => 'Ten off', 'type' => DiscountType::Percent, 'value' => 10, 'scope' => DiscountScope::Category, 'scope_ids' => [$product->primary_category_id], 'is_active' => true]);
        $collection = ProductCollection::create(['name' => 'Twenty', 'slug' => 'twenty', 'type' => 'manual', 'is_active' => true]);
        $collection->products()->attach($product->id, ['sort_order' => 0, 'discount_percent' => 20]);

        $prices = new PriceCalculator(app(\App\Services\CouponValidator::class));
        $offer = $prices->offer($product);
        $this->assertSame(400.0, $offer->final);
        $this->assertSame('Twenty', $offer->offerLabel);

        // Cart: 3 × 400 = 1,200 → free shipping (free above ₹999 in the seed); coupon 10% capped at ₹100.
        $user = User::firstOrFail();
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $product->id, 'qty' => 3]);
        $coupon = Coupon::create(['code' => 'TEST10', 'type' => CouponType::Percent, 'value' => 10, 'max_discount' => 100, 'is_active' => true, 'stackable_with_auto' => true]);

        $totals = $prices->cart($cart->fresh(), $user, '600001', coupon: $coupon);
        $this->assertSame(1500.0, $totals->subtotal);
        $this->assertSame(300.0, $totals->discount);
        $this->assertSame(100.0, $totals->couponDiscount);
        $this->assertSame(0.0, $totals->shipping);
        $this->assertSame(1100.0, $totals->grandTotal);

        // Not stackable with offers → nothing in this cart qualifies.
        $coupon->update(['stackable_with_auto' => false]);
        $totals = $prices->cart($cart->fresh(), $user, '600001', coupon: $coupon->fresh());
        $this->assertNotNull($totals->couponMessage);
        $this->assertSame(0.0, $totals->couponDiscount);

        // Small cart pays the flat ₹79 delivery.
        $cart->items()->update(['qty' => 1]);
        $totals = $prices->cart($cart->fresh(), $user, '600001');
        $this->assertSame(79.0, $totals->shipping);
        $this->assertSame(479.0, $totals->grandTotal);
    }

    public function test_coupons_need_login_and_must_be_valid(): void
    {
        $product = $this->plainProduct();
        $product->update(['price' => 500, 'compare_at_price' => null]);
        $user = User::create(['name' => 'New Customer', 'email' => 'new@example.com', 'phone' => '9876501234', 'password' => 'secret-pass-1']);
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $product->id, 'qty' => 10]);

        Livewire::test(CartPage::class)->set('code', 'LOVE20')->call('applyCoupon')->assertHasErrors('code');

        $this->actingAs($user, 'web');
        Livewire::test(CartPage::class)->set('code', 'NOPE')->call('applyCoupon')->assertHasErrors('code');
        Livewire::test(CartPage::class)->set('code', 'FLAT100')->call('applyCoupon')->assertHasErrors('code'); // expired

        Coupon::where('code', 'LOVE20')->update(['exclude_sale_items' => false, 'stackable_with_auto' => true]);
        Livewire::test(CartPage::class)->set('code', 'love20')->call('applyCoupon')->assertHasNoErrors();
        $this->assertSame(Coupon::where('code', 'LOVE20')->value('id'), $cart->fresh()->coupon_id);
    }

    public function test_guest_cart_moves_into_the_account_on_login(): void
    {
        $product = $this->plainProduct();
        $user = User::where('status', 'active')->firstOrFail();
        Cart::where('user_id', $user->id)->delete();
        $mine = Cart::create(['user_id' => $user->id]);
        $mine->items()->create(['product_id' => $product->id, 'qty' => 1]);

        $guest = Cart::create(['cart_token' => 'guest-token', 'expires_at' => now()->addDays(30)]);
        $guest->items()->create(['product_id' => $product->id, 'qty' => 2]);
        $other = Product::active()->whereKeyNot($product->id)->firstOrFail();
        $guest->items()->create(['product_id' => $other->id, 'qty' => 1]);

        app(CartService::class)->mergeGuestCart($user, 'guest-token');

        $this->assertDatabaseMissing('carts', ['id' => $guest->id]);
        $this->assertSame(3, (int) $mine->items()->where('product_id', $product->id)->value('qty'));
        $this->assertSame(2, $mine->items()->count());
    }

    public function test_order_can_be_tracked_with_number_and_phone_only(): void
    {
        $order = Order::whereNotNull('order_number')->firstOrFail();
        $phone = substr(preg_replace('/\D/', '', $order->shipping_address['phone'] ?? $order->user->phone), -10);

        $this->get('/track?order='.$order->order_number.'&phone='.$phone)->assertOk()->assertSee($order->order_number);
        $this->get('/track?order='.$order->order_number.'&phone=9000000000')->assertSessionHasErrors('order');
    }
}
