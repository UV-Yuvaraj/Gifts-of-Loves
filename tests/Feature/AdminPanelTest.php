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
