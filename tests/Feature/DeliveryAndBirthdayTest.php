<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Enums\CouponAppliesTo;
use App\Enums\DeliveryEvent;
use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\Coupon;
use App\Models\DeliveryPartner;
use App\Models\DeliveryReview;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\BirthdayWish;
use App\Services\BirthdayWishService;
use App\Services\DeliveryAssignmentService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeliveryAndBirthdayTest extends TestCase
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

    private function admin(): Admin
    {
        return Admin::where('role', AdminRole::SuperAdmin)->firstOrFail();
    }

    private function newOrder(string $pincode): Order
    {
        $template = Order::firstOrFail();

        return Order::create([
            'user_id' => $template->user_id,
            'status' => OrderStatus::Confirmed,
            'payment_method' => 'razorpay',
            'payment_status' => 'paid',
            'subtotal' => 500,
            'grand_total' => 500,
            'shipping_address' => [...$template->shipping_address, 'pincode' => $pincode],
            'placed_at' => now(),
        ]);
    }

    public function test_new_orders_go_to_the_rider_who_covers_the_pincode(): void
    {
        $rider = DeliveryPartner::whereHas('pincodes', fn ($q) => $q->where('pincode', '641001'))->firstOrFail();

        $order = $this->newOrder('641001');

        $this->assertSame($rider->id, $order->fresh()->delivery_partner_id);
        $this->assertSame('auto', $order->fresh()->delivery_assignment);
        $this->assertDatabaseHas('delivery_logs', ['order_id' => $order->id, 'event' => 'auto_assigned']);
    }

    public function test_uncovered_pincodes_and_inactive_riders_get_no_rider(): void
    {
        $this->assertNull($this->newOrder('999999')->fresh()->delivery_partner_id);

        DeliveryPartner::whereHas('pincodes', fn ($q) => $q->where('pincode', '641001'))->update(['is_active' => false]);
        $this->assertNull($this->newOrder('641001')->fresh()->delivery_partner_id);
    }

    public function test_adding_a_pincode_picks_up_waiting_orders(): void
    {
        $waiting = $this->newOrder('682030');          // nobody covers it yet
        $delivered = $this->newOrder('682030');
        $delivered->forceFill(['status' => OrderStatus::Delivered])->saveQuietly();
        $this->assertNull($waiting->fresh()->delivery_partner_id);

        $rider = DeliveryPartner::firstOrFail();
        $rider->pincodes()->create(['pincode' => '682030']);

        $this->assertSame($rider->id, $waiting->fresh()->delivery_partner_id);
        $this->assertNull($delivered->fresh()->delivery_partner_id, 'finished orders are left alone');
    }

    public function test_switching_a_rider_back_on_picks_up_waiting_orders(): void
    {
        $rider = DeliveryPartner::whereHas('pincodes', fn ($q) => $q->where('pincode', '641001'))->firstOrFail();
        $rider->update(['is_active' => false]);
        $order = $this->newOrder('641001');
        $this->assertNull($order->fresh()->delivery_partner_id);

        $rider->update(['is_active' => true]);

        $this->assertSame($rider->id, $order->fresh()->delivery_partner_id);
    }

    public function test_manual_assignment_overrides_and_is_logged(): void
    {
        $order = $this->newOrder('641001');
        $other = DeliveryPartner::where('id', '!=', $order->fresh()->delivery_partner_id)->firstOrFail();

        app(DeliveryAssignmentService::class)->assign($order->fresh(), $other, 'Closer today', $this->admin());

        $this->assertSame($other->id, $order->fresh()->delivery_partner_id);
        $this->assertSame('manual', $order->fresh()->delivery_assignment);
        $this->assertDatabaseHas('delivery_logs', ['order_id' => $order->id, 'event' => 'assigned', 'delivery_partner_id' => $other->id]);
    }

    public function test_logging_delivered_moves_the_order_and_open_box_result_is_kept(): void
    {
        $order = Order::where('status', OrderStatus::Delivered)->firstOrFail();
        $order->forceFill(['status' => OrderStatus::OutForDelivery, 'delivered_at' => null, 'open_box_delivery' => true, 'open_box_result' => null])->save();
        $delivery = app(DeliveryAssignmentService::class);

        $delivery->record($order, DeliveryEvent::OpenBoxAccepted, by: $this->admin());
        $delivery->record($order->fresh(), DeliveryEvent::Delivered, 'Signed by customer', $this->admin());

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertSame('accepted', $order->fresh()->open_box_result);
    }

    public function test_deliver_by_date_counts_making_time_and_skips_sundays(): void
    {
        Setting::put(['delivery_days' => 2, 'default_production_days' => 3]);
        $dates = app(\App\Services\DeliveryDateService::class);

        // Saturday + 3 working days = Wednesday (Sunday skipped).
        $this->assertSame('2026-12-23', $dates->addWorkingDays(\Illuminate\Support\Carbon::parse('2026-12-19'), 3)->toDateString());

        $order = Order::with('items.product')->whereHas('items')->firstOrFail();
        $order->items->each(fn ($item) => $item->product?->forceFill(['is_made_to_order' => true, 'production_days' => 5])->saveQuietly());
        $order->forceFill(['expected_delivery_at' => null, 'placed_at' => \Illuminate\Support\Carbon::parse('2026-12-14 10:00')])->saveQuietly();

        // Mon 14 Dec + 5 making + 2 delivery = 7 working days = Tue 22 Dec.
        $this->assertSame('2026-12-22', $dates->estimate($order->fresh())->toDateString());
    }

    public function test_confirming_an_order_fixes_its_deliver_by_date(): void
    {
        $order = Order::whereHas('items')->firstOrFail();
        $order->forceFill(['status' => OrderStatus::PendingPayment, 'delivered_at' => null, 'expected_delivery_at' => null])->saveQuietly();

        app(\App\Services\OrderStatusService::class)->transition($order, OrderStatus::Confirmed, by: $this->admin());

        $this->assertNotNull($order->fresh()->expected_delivery_at);
    }

    public function test_delivery_reviews_update_the_rider_rating(): void
    {
        $order = Order::whereNotNull('delivery_partner_id')->whereDoesntHave('deliveryReview')->firstOrFail();
        $rider = $order->deliveryPartner;
        $rider->reviews()->delete();

        DeliveryReview::create(['order_id' => $order->id, 'delivery_partner_id' => $rider->id, 'rating' => 2]);

        $this->assertEquals(2.0, (float) $rider->fresh()->rating_avg);
        $this->assertSame(1, $rider->fresh()->rating_count);
    }

    public function test_birthday_wishes_go_out_once_a_year(): void
    {
        Setting::put(['birthday_wishes_enabled' => true, 'birthday_channel' => 'email']);

        $user = User::firstOrFail();
        $user->update(['date_of_birth' => today()->subYears(30), 'birthday_wishes' => true, 'status' => 'active']);
        $optedOut = User::where('id', '!=', $user->id)->firstOrFail();
        $optedOut->update(['date_of_birth' => today()->subYears(25), 'birthday_wishes' => false]);

        $first = app(BirthdayWishService::class)->sendForToday();
        $second = app(BirthdayWishService::class)->sendForToday();

        Notification::assertSentTo($user, BirthdayWish::class);
        Notification::assertNotSentTo($optedOut, BirthdayWish::class);
        $this->assertGreaterThanOrEqual(1, $first['sent']);
        $this->assertSame(0, $second['sent']);
        $this->assertSame(now()->year, $user->fresh()->last_birthday_wish_year);
    }

    public function test_coupons_can_be_limited_to_a_collection(): void
    {
        $coupon = Coupon::where('code', 'VALENTINE15')->firstOrFail();
        $collection = ProductCollection::where('name', 'like', 'Valentine%')->firstOrFail();
        $inside = $collection->products()->firstOrFail();
        $outside = Product::whereNotIn('id', $collection->products()->select('products.id'))->firstOrFail();

        $this->assertSame(CouponAppliesTo::Collections, $coupon->applies_to);
        $this->assertTrue($coupon->appliesToProduct($inside));
        $this->assertFalse($coupon->appliesToProduct($outside));
    }

    public function test_order_page_shows_rider_and_delivery_log(): void
    {
        $order = Order::whereHas('deliveryLogs')->whereNotNull('delivery_partner_id')->with('deliveryPartner')->firstOrFail();

        $this->actingAs($this->admin(), 'admin')
            ->get(\App\Filament\Resources\OrderResource::getUrl('view', ['record' => $order]))
            ->assertOk()
            ->assertSee($order->deliveryPartner->name)
            ->assertSee('Rider &amp; delivery log', false);
    }

    public function test_order_staff_can_manage_the_delivery_team(): void
    {
        $this->actingAs(Admin::where('role', AdminRole::OrderStaff)->firstOrFail(), 'admin')
            ->get('/admin/delivery-team')
            ->assertOk();
    }

    public function test_open_box_is_decided_by_the_products_in_the_order(): void
    {
        $order = Order::whereHas('items')->with('items.product')->firstOrFail();
        $products = $order->items->pluck('product')->filter();

        Product::whereKey($products->pluck('id'))->update(['open_box_allowed' => true, 'open_box_fee' => null]);
        Setting::put(['open_box_fee' => '49']);
        $order = $order->fresh();
        // A fresh copy: the bulk update above skipped the models in memory, and the seeder picks the products at
        // random, so a product seeded as "not allowed" would make forceFill(false) a no-op that saves nothing.
        $first = $products->first()->fresh();

        $this->assertTrue($order->openBoxAvailable());
        $this->assertSame(49.0, $order->openBoxDefaultFee());

        // One gift with its own (higher) fee sets the fee for the parcel.
        $first->forceFill(['open_box_fee' => 99])->save();
        $this->assertSame(99.0, $order->fresh()->openBoxDefaultFee());

        // One sealed gift blocks open-box for the whole order.
        $first->forceFill(['open_box_allowed' => false])->save();
        $order = $order->fresh();
        $this->assertFalse($order->openBoxAvailable());
        $this->assertContains($order->items->first(fn ($item) => $item->product_id === $first->id)->product_name, $order->openBoxBlockers());

        // And the store-wide switch beats everything.
        Product::whereKey($products->pluck('id'))->update(['open_box_allowed' => true]);
        Setting::put(['open_box_enabled' => '0']);
        $this->assertFalse($order->fresh()->openBoxAvailable());
    }

    public function test_toasts_and_confirmations_use_the_shop_design(): void
    {
        \Filament\Notifications\Notification::make()->title('Saved successfully')->success()->send();

        \Livewire\Livewire::test(\Filament\Notifications\Livewire\Notifications::class)
            ->assertSeeHtml('gol-toast--success')
            ->assertSee('Saved successfully');

        $delete = \Filament\Actions\DeleteAction::make();
        $this->assertStringContainsString('gol-confirm--danger', $delete->getExtraModalWindowAttributes()['class'] ?? '');
        $this->assertStringContainsString('can’t be undone', (string) $delete->getModalDescription());

        // Plain form actions are left alone.
        $this->assertArrayNotHasKey('class', \Filament\Actions\Action::make('edit')->form([])->getExtraModalWindowAttributes());
    }
}
