<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Rider\Pages\Auth\Login;
use App\Filament\Rider\Pages\MyDeliveries;
use App\Models\DeliveryPartner;
use App\Models\Order;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RiderAppTest extends TestCase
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

        Filament::setCurrentPanel(Filament::getPanel('rider'));
    }

    /** A delivered order, moved back to the given status and handed to the first rider. */
    private function riderWith(OrderStatus $status, array $extra = []): array
    {
        $rider = DeliveryPartner::firstOrFail();
        $order = Order::where('status', OrderStatus::Delivered)->firstOrFail();
        $order->forceFill([
            'status' => $status,
            'delivered_at' => null,
            'delivery_partner_id' => $rider->id,
            'open_box_delivery' => false,
            'open_box_result' => null,
            'payment_method' => 'razorpay',
            ...$extra,
        ])->save();

        return [$rider, $order->fresh()];
    }

    public function test_guests_go_to_the_rider_login(): void
    {
        $this->get('/rider')->assertRedirect('/rider/login');
        $this->get('/rider/login')->assertOk()->assertSee('Mobile number');
    }

    public function test_rider_signs_in_with_phone_and_password(): void
    {
        $rider = DeliveryPartner::firstOrFail();

        Livewire::test(Login::class)
            ->set('data.phone', '+91 '.substr($rider->phone, 0, 5).' '.substr($rider->phone, 5))
            ->set('data.password', 'password')
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($rider, 'rider');
        $this->assertGuest('admin');
    }

    public function test_riders_without_app_access_cannot_sign_in(): void
    {
        $rider = DeliveryPartner::firstOrFail();
        $rider->update(['can_login' => false]);

        Livewire::test(Login::class)
            ->set('data.phone', $rider->phone)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->assertHasErrors(['data.phone']);

        $this->assertGuest('rider');
    }

    public function test_rider_sees_only_their_own_orders(): void
    {
        [$rider, $order] = $this->riderWith(OrderStatus::OutForDelivery);
        $other = Order::where('id', '!=', $order->id)->where('status', OrderStatus::Delivered)->firstOrFail();
        $other->forceFill(['status' => OrderStatus::OutForDelivery, 'delivery_partner_id' => DeliveryPartner::where('id', '!=', $rider->id)->value('id')])->save();

        $this->actingAs($rider, 'rider')
            ->get('/rider')
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertDontSee($other->order_number);
    }

    public function test_rider_cannot_open_the_admin(): void
    {
        $this->actingAs(DeliveryPartner::firstOrFail(), 'rider')->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_picking_up_and_delivering_updates_the_order(): void
    {
        [$rider, $order] = $this->riderWith(OrderStatus::ReadyToShip);

        $this->actingAs($rider, 'rider');

        Livewire::test(MyDeliveries::class)
            ->callAction('pickedUp', arguments: ['order' => $order->id])
            ->assertHasNoActionErrors();
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);

        Livewire::test(MyDeliveries::class)
            ->callAction('onTheWay', arguments: ['order' => $order->id]);
        $this->assertSame(OrderStatus::OutForDelivery, $order->fresh()->status);

        Livewire::test(MyDeliveries::class)
            ->callAction('delivered', data: ['note' => 'Gave it to her'], arguments: ['order' => $order->id])
            ->assertHasNoActionErrors();

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertDatabaseHas('delivery_logs', ['order_id' => $order->id, 'event' => 'delivered', 'source' => 'rider', 'delivery_partner_id' => $rider->id]);
    }

    public function test_cash_and_open_box_must_be_confirmed_before_delivery(): void
    {
        [$rider, $order] = $this->riderWith(OrderStatus::OutForDelivery, [
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'open_box_delivery' => true,
        ]);

        $this->actingAs($rider, 'rider');

        Livewire::test(MyDeliveries::class)
            ->callAction('delivered', data: ['open_box_ok' => false, 'cash_ok' => false], arguments: ['order' => $order->id])
            ->assertHasActionErrors(['open_box_ok', 'cash_ok']);
        $this->assertSame(OrderStatus::OutForDelivery, $order->fresh()->status);

        Livewire::test(MyDeliveries::class)
            ->callAction('delivered', data: ['open_box_ok' => true, 'cash_ok' => true], arguments: ['order' => $order->id])
            ->assertHasNoActionErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame('accepted', $order->open_box_result);
        $this->assertSame('paid', $order->payment_status->value);
    }

    public function test_rider_cannot_touch_someone_elses_order(): void
    {
        [$rider, $order] = $this->riderWith(OrderStatus::OutForDelivery);
        $order->forceFill(['delivery_partner_id' => DeliveryPartner::where('id', '!=', $rider->id)->value('id')])->save();

        $this->actingAs($rider, 'rider');

        try {
            Livewire::test(MyDeliveries::class)->callAction('delivered', data: ['note' => 'x'], arguments: ['order' => $order->id]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            // refused: not their order
        }

        $this->assertSame(OrderStatus::OutForDelivery, $order->fresh()->status);
    }

    public function test_failed_attempt_alerts_the_team(): void
    {
        [$rider, $order] = $this->riderWith(OrderStatus::OutForDelivery);
        $this->actingAs($rider, 'rider');

        Livewire::test(MyDeliveries::class)
            ->callAction('notDelivered', data: ['reason' => MyDeliveries::ATTEMPT_REASONS[0]], arguments: ['order' => $order->id])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('delivery_logs', ['order_id' => $order->id, 'event' => 'attempted', 'source' => 'rider']);
        Notification::assertSentTo(
            \App\Models\Admin::where('role', 'super_admin')->firstOrFail(),
            \Filament\Notifications\DatabaseNotification::class,
        );
    }
}
