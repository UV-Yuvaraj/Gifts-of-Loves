<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Enums\OrderStatus;
use App\Filament\Resources;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderStatusService;
use App\Services\ShippingService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        Storage::fake('local');
        Notification::fake();

        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
    }

    private function superAdmin(): Admin
    {
        return Admin::where('role', AdminRole::SuperAdmin)->firstOrFail();
    }

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Welcome back');
    }

    public static function adminPages(): array
    {
        return [
            'dashboard' => ['/admin'],
            'orders' => ['/admin/orders'],
            'customers' => ['/admin/customers'],
            'products' => ['/admin/products'],
            'new product' => ['/admin/products/create'],
            'categories' => ['/admin/categories'],
            'new category' => ['/admin/categories/create'],
            'collections' => ['/admin/collections'],
            'new collection' => ['/admin/collections/create'],
            'attributes' => ['/admin/attributes'],
            'reviews' => ['/admin/reviews'],
            'coupons' => ['/admin/coupons'],
            'new coupon' => ['/admin/coupons/create'],
            'auto discounts' => ['/admin/auto-discounts'],
            'shipping' => ['/admin/shipping-rules'],
            'banners' => ['/admin/banners'],
            'announcement' => ['/admin/announcement-bar'],
            'pages' => ['/admin/pages'],
            'new page' => ['/admin/pages/create'],
            'faqs' => ['/admin/faqs'],
            'reports' => ['/admin/reports'],
            'settings' => ['/admin/settings'],
            'staff' => ['/admin/staff'],
            'activity log' => ['/admin/activity-log'],
            'profile' => ['/admin/profile'],
            'delivery team' => ['/admin/delivery-team'],
            'new rider' => ['/admin/delivery-team/create'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_every_admin_page_renders_for_a_super_admin(string $url): void
    {
        $this->actingAs($this->superAdmin(), 'admin')->get($url)->assertOk();
    }

    public function test_record_pages_render(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin, 'admin');

        foreach (Order::all() as $order) {
            $this->get(Resources\OrderResource::getUrl('view', ['record' => $order]))->assertOk();
        }

        $this->get(Resources\ProductResource::getUrl('edit', ['record' => Product::first()]))->assertOk();
        $this->get(Resources\CustomerResource::getUrl('view', ['record' => User::first()]))->assertOk();
        $this->get(Resources\CustomerResource::getUrl('edit', ['record' => User::first()]))->assertOk();
        $this->get(Resources\CategoryResource::getUrl('edit', ['record' => 1]))->assertOk();
        $this->get(Resources\CollectionResource::getUrl('edit', ['record' => 1]))->assertOk();
        $this->get(Resources\CouponResource::getUrl('edit', ['record' => 1]))->assertOk();
        $this->get(Resources\PageResource::getUrl('edit', ['record' => 1]))->assertOk();
        $this->get(Resources\DeliveryPartnerResource::getUrl('edit', ['record' => 1]))->assertOk();

        foreach (\App\Models\ProductCollection::all() as $collection) {
            $this->get(Resources\CollectionResource::getUrl('edit', ['record' => $collection]))
                ->assertOk()
                ->assertSee($collection->type === \App\Enums\CollectionType::Rule ? 'gol-collection-preview' : 'gol-price-totals', false);
        }
    }

    public function test_collection_prices_and_coupons_are_saved(): void
    {
        $this->actingAs($this->superAdmin(), 'admin');

        $collection = \App\Models\ProductCollection::where('type', 'manual')->has('products', '>=', 2)->firstOrFail();
        [$first, $second] = $collection->products()->take(2)->get()->all();
        $coupon = \App\Models\Coupon::where('applies_to', 'all')->firstOrFail();

        $page = \Livewire\Livewire::test(Resources\CollectionResource\Pages\EditCollection::class, ['record' => $collection->getRouteKey()]);

        // Give the second product 2% off, move it to the top, and link a coupon.
        $rows = $page->get('data.pricing');
        $keys = array_keys($rows);
        $secondKey = collect($rows)->search(fn ($row) => (int) $row['product_id'] === $second->id);
        $rows[$secondKey]['discount_percent'] = 2;
        $ordered = [$secondKey => $rows[$secondKey]] + $rows;

        $page->set('data.pricing', $ordered)
            ->set('data.coupons', [(string) $coupon->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $pivot = $collection->products()->whereKey($second->id)->first()->pivot;
        $this->assertEquals(2.0, (float) $pivot->discount_percent);
        $this->assertSame(0, (int) $pivot->sort_order);
        $this->assertSame($second->id, $collection->products()->first()->id);
        $this->assertEquals(\App\Models\ProductCollection::priceAfter((float) $second->price, 2), $collection->fresh()->collectionPrice($collection->products()->whereKey($second->id)->first()));
        $this->assertSame(\App\Enums\CouponAppliesTo::Collections, $coupon->fresh()->applies_to);
        $this->assertTrue($coupon->fresh()->collections->contains($collection));
    }

    public function test_profile_page_has_no_login_backdrop(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->get('/admin/profile')
            ->assertOk()
            ->assertSee('Change password')
            ->assertDontSee('gol-auth-backdrop', false);
    }

    public function test_category_page_lists_its_products(): void
    {
        $product = Product::with('primaryCategory')->firstOrFail();
        $category = $product->primaryCategory;
        $parent = $category->parent;

        $this->actingAs($this->superAdmin(), 'admin');

        $this->get(Resources\CategoryResource::getUrl('edit', ['record' => $category]))->assertOk();

        // Products tab of its own category, and of the parent (sub-category products count there too).
        foreach (array_filter([$category, $parent]) as $owner) {
            \Livewire\Livewire::test(Resources\CategoryResource\RelationManagers\ProductsRelationManager::class, [
                'ownerRecord' => $owner,
                'pageClass' => Resources\CategoryResource\Pages\EditCategory::class,
            ])->assertCanSeeTableRecords([$product]);
        }
    }

    public function test_order_staff_only_see_orders(): void
    {
        $staff = Admin::where('role', AdminRole::OrderStaff)->firstOrFail();
        $this->actingAs($staff, 'admin');

        $this->get('/admin')->assertOk();
        $this->get('/admin/orders')->assertOk();
        $this->get('/admin/products')->assertForbidden();
        $this->get('/admin/coupons')->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();
        $this->get('/admin/reports')->assertForbidden();
        $this->get('/admin/staff')->assertForbidden();
    }

    public function test_managers_cannot_open_settings_or_staff(): void
    {
        $this->actingAs(Admin::where('role', AdminRole::Manager)->firstOrFail(), 'admin');

        $this->get('/admin/products')->assertOk();
        $this->get('/admin/settings')->assertForbidden();
        $this->get('/admin/staff')->assertForbidden();
    }

    public function test_status_changes_follow_the_journey_and_write_history(): void
    {
        $order = Order::where('status', OrderStatus::Confirmed)->firstOrFail();
        $service = app(OrderStatusService::class);

        $service->transition($order, OrderStatus::BeingMade, 'Started', by: $this->superAdmin());

        $this->assertSame(OrderStatus::BeingMade, $order->fresh()->status);
        $this->assertDatabaseHas('order_status_history', ['order_id' => $order->id, 'to_status' => 'being_made', 'note' => 'Started']);

        $this->expectException(DomainException::class);
        $service->transition($order, OrderStatus::Delivered);
    }

    public function test_cancelling_returns_stock(): void
    {
        $product = Product::where('track_stock', true)->where('is_made_to_order', false)->whereDoesntHave('variants')->firstOrFail();
        $order = Order::where('status', OrderStatus::Confirmed)->firstOrFail();
        $order->items()->delete();
        $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'unit_price' => 100, 'qty' => 2, 'line_total' => 200]);
        $before = $product->stock_qty;

        app(OrderStatusService::class)->transition($order, OrderStatus::Cancelled, 'Test');

        $this->assertSame($before + 2, $product->fresh()->stock_qty);
    }

    public function test_adding_tracking_ships_the_order(): void
    {
        $order = Order::where('status', OrderStatus::ReadyToShip)->firstOrFail();

        app(ShippingService::class)->addManualTracking($order, ['courier_name' => 'DTDC', 'awb_number' => 'AWB123']);

        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
        $this->assertDatabaseHas('shipments', ['order_id' => $order->id, 'awb_number' => 'AWB123']);
    }

    public function test_inr_formats_with_indian_grouping(): void
    {
        $this->assertSame('₹1,23,456.50', inr(123456.5));
        $this->assertSame('₹999', inr(999, false));
        $this->assertSame('₹1.5L', inr_short(150000));
    }
}
