<?php

namespace Tests\Feature;

use App\Enums\FieldType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Livewire\CheckoutPage;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OtpCode;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\OtpCodeMail;
use App\Services\CartService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutTest extends TestCase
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

    private function customer(): User
    {
        return User::create([
            'name' => 'Priya Sharma', 'email' => 'priya@example.test', 'phone' => '9876501234',
            'password' => 'secret123', 'status' => 'active',
        ]);
    }

    private function stockedProduct(int $stock = 5): Product
    {
        $product = Product::active()->whereDoesntHave('personalizationFields')->whereDoesntHave('variants')->firstOrFail();
        $product->update(['is_made_to_order' => false, 'track_stock' => true, 'stock_qty' => $stock, 'price' => 500, 'allow_cod' => true]);

        return $product->fresh();
    }

    private function cartFor(User $user, Product $product, int $qty = 2): Cart
    {
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $product->id, 'qty' => $qty]);

        return $cart;
    }

    private function addressFor(User $user)
    {
        return $user->addresses()->create([
            'name' => 'Amma', 'phone' => '9876505678', 'line1' => '12 Rose Street', 'city' => 'Chennai',
            'state' => 'Tamil Nadu', 'pincode' => '600001', 'type' => 'home', 'is_default' => true,
        ]);
    }

    private function sentCode(string $email): string
    {
        $code = null;
        Notification::assertSentOnDemand(OtpCodeMail::class, function (OtpCodeMail $mail, array $channels, object $notifiable) use ($email, &$code) {
            if (($notifiable->routes['mail'] ?? null) === $email) {
                $code = $mail->code;
            }

            return true;
        });

        return (string) $code;
    }

    public function test_sign_up_creates_the_account_only_after_the_email_code(): void
    {
        $this->post('/register', [
            'name' => 'Meera Iyer', 'email' => 'Meera@Example.test', 'phone' => '+91 98765 11111',
            'password' => 'lovely123', 'password_confirmation' => 'lovely123', 'terms' => '1',
        ])->assertRedirect('/verify-otp');

        $this->assertDatabaseMissing('users', ['email' => 'meera@example.test']);
        $this->assertSame(1, OtpCode::where('identifier', 'meera@example.test')->count());
        $this->get('/verify-otp')->assertOk()->assertSee('meera@example.test');

        $code = $this->sentCode('meera@example.test');
        $wrong = $code === '111111' ? '222222' : '111111';

        $this->post('/verify-otp', ['code' => $wrong])->assertSessionHasErrors('code');
        $this->assertGuest('web');

        $this->post('/verify-otp', ['code' => $code])->assertRedirect('/');
        $user = User::where('email', 'meera@example.test')->firstOrFail();
        $this->assertSame('9876511111', $user->phone);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user, 'web');

        // The code cannot be used twice.
        auth('web')->logout();
        $this->post('/verify-otp', ['code' => $code])->assertRedirect('/register');
    }

    public function test_sign_up_rejects_taken_details_and_weak_passwords(): void
    {
        $this->customer();

        $this->post('/register', [
            'name' => 'X', 'email' => 'priya@example.test', 'phone' => '9876501234',
            'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['name', 'email', 'phone', 'password', 'terms']);
    }

    public function test_login_with_email_or_mobile_and_lock_after_five_wrong_tries(): void
    {
        $user = $this->customer();

        $this->post('/login', ['login' => '98765 01234', 'password' => 'secret123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user, 'web');
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest('web');

        foreach (range(1, 5) as $try) {
            $this->post('/login', ['login' => 'priya@example.test', 'password' => 'wrong-'.$try])->assertSessionHasErrors('login');
        }

        $this->post('/login', ['login' => 'priya@example.test', 'password' => 'secret123'])->assertSessionHasErrors('login');
        $this->assertGuest('web');
    }

    public function test_login_brings_the_guest_cart_and_returns_to_checkout(): void
    {
        $user = $this->customer();
        $product = $this->stockedProduct();
        $guest = Cart::create(['cart_token' => 'guest-token-123', 'expires_at' => now()->addDays(30)]);
        $guest->items()->create(['product_id' => $product->id, 'qty' => 1]);

        $this->get('/checkout')->assertRedirect('/login');

        $this->withCookie(CartService::COOKIE, 'guest-token-123')
            ->post('/login', ['login' => 'priya@example.test', 'password' => 'secret123'])
            ->assertRedirect('/checkout');

        $this->assertSame($user->id, Cart::whereHas('items')->sole()->user_id);
    }

    public function test_password_can_be_reset_with_an_email_code(): void
    {
        $user = $this->customer();

        $this->post('/forgot-password', ['email' => 'priya@example.test'])->assertRedirect('/reset-password');
        $code = $this->sentCode('priya@example.test');

        $this->post('/reset-password', ['code' => $code, 'password' => 'newpass99', 'password_confirmation' => 'newpass99'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertTrue(\Hash::check('newpass99', $user->fresh()->password));

        // Unknown emails get the same answer and no code.
        $this->post('/logout');
        $this->post('/forgot-password', ['email' => 'nobody@example.test'])->assertRedirect('/reset-password');
        $this->assertSame(0, OtpCode::where('identifier', 'nobody@example.test')->count());
    }

    public function test_online_checkout_reserves_stock_and_waits_for_a_signed_payment(): void
    {
        config(['services.razorpay.key_id' => 'rzp_test_abc', 'services.razorpay.key_secret' => 'shh-secret']);
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => 'order_RZP123']),
            'api.razorpay.com/v1/payments/*' => Http::response(['id' => 'pay_ABC', 'method' => 'upi']),
        ]);

        $user = $this->customer();
        $product = $this->stockedProduct(5);
        $this->cartFor($user, $product, 2);
        $this->addressFor($user);

        $this->actingAs($user, 'web');

        Livewire::test(CheckoutPage::class)
            ->set('giftMessage', 'Happy birthday Amma')
            ->set('giftFrom', 'Priya')
            ->call('placeOrder')
            ->assertRedirect();

        $order = Order::where('user_id', $user->id)->sole();
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame('razorpay', $order->payment_method);
        $this->assertSame('600001', $order->shipping_pincode);
        $this->assertStringContainsString('Happy birthday Amma', $order->customer_note);
        $this->assertSame(3, $product->fresh()->stock_qty, 'stock is held while paying');
        $this->assertSame(0, Cart::where('user_id', $user->id)->first()->items()->count());

        $this->get(route('checkout.pay', $order))->assertOk()->assertSee('order_RZP123');
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'razorpay_order_id' => 'order_RZP123', 'status' => 'created']);

        // A forged "paid" message is refused.
        $this->post(route('checkout.verify', $order), [
            'razorpay_payment_id' => 'pay_ABC', 'razorpay_order_id' => 'order_RZP123', 'razorpay_signature' => 'forged',
        ])->assertRedirect(route('checkout.pay', $order));
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);

        $this->post(route('checkout.verify', $order), [
            'razorpay_payment_id' => 'pay_ABC', 'razorpay_order_id' => 'order_RZP123',
            'razorpay_signature' => hash_hmac('sha256', 'order_RZP123|pay_ABC', 'shh-secret'),
        ])->assertRedirect(route('order.thanks', $order));

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertNotNull($order->expected_delivery_at);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'razorpay_payment_id' => 'pay_ABC', 'status' => 'captured', 'method' => 'upi']);
        $this->assertSame(3, $product->fresh()->stock_qty, 'stock is taken once');

        $this->get(route('order.thanks', $order))->assertOk()->assertSee($order->order_number)->assertSee('good hands');

        // Other customers can't see it.
        $this->actingAs(User::create(['name' => 'Other', 'email' => 'o@example.test', 'password' => 'secret123', 'status' => 'active']), 'web');
        $this->get(route('order.thanks', $order))->assertNotFound();
        $this->get(route('checkout.pay', $order))->assertNotFound();
    }

    public function test_razorpay_webhook_confirms_only_signed_payments(): void
    {
        config(['services.razorpay.key_id' => 'rzp_test_abc', 'services.razorpay.key_secret' => 'shh', 'services.razorpay.webhook_secret' => 'hook-secret']);

        $user = $this->customer();
        $this->cartFor($user, $this->stockedProduct(), 1);
        $this->addressFor($user);
        $this->actingAs($user, 'web');
        Livewire::test(CheckoutPage::class)->call('placeOrder');
        $order = Order::where('user_id', $user->id)->sole();
        $order->payments()->create(['razorpay_order_id' => 'order_HOOK', 'amount' => $order->grand_total, 'status' => 'created']);

        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_HOOK', 'order_id' => 'order_HOOK', 'method' => 'card']]]]);

        $this->call('POST', '/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => 'bad'], $body)->assertStatus(400);
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);

        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'hook-secret')];
        $this->call('POST', '/webhooks/razorpay', [], [], [], $headers, $body)->assertOk();
        $this->call('POST', '/webhooks/razorpay', [], [], [], $headers, $body)->assertOk(); // repeats are harmless

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(1, $order->payments()->where('status', 'captured')->count());
    }

    public function test_cod_is_confirmed_at_once_and_personalised_gifts_move_their_photos(): void
    {
        Setting::put(['cod_enabled' => true]);

        $user = $this->customer();
        $product = $this->stockedProduct(4);
        $this->cartFor($user, $product, 1);
        $this->addressFor($user);
        $this->actingAs($user, 'web');

        Livewire::test(CheckoutPage::class)->set('paymentMethod', 'cod')->call('placeOrder')->assertRedirect();

        $order = Order::where('user_id', $user->id)->latest('id')->first();
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);

        // A gift with a photo: COD is not offered, and the photo moves to the order's private folder.
        $photoProduct = Product::active()->whereHas('personalizationFields', fn ($q) => $q->where('type', FieldType::Photo))->firstOrFail();
        $photoProduct->update(['is_made_to_order' => true]);
        app()->forgetScopedInstances();
        $answers = $photoProduct->personalizationFields->mapWithKeys(fn ($f) => [$f->id => match ($f->type) {
            FieldType::Photo => collect(range(1, max(1, (int) $f->min_files)))->map(fn ($n) => UploadedFile::fake()->image("p{$n}.jpg"))->all(),
            FieldType::Select => $f->options[0]['label'] ?? 'A',
            FieldType::Date => '2020-01-01',
            default => 'Meera',
        }])->all();
        app(CartService::class)->add($photoProduct, $photoProduct->variants()->where('is_active', true)->first(), 1, $answers);

        Livewire::test(CheckoutPage::class)->set('paymentMethod', 'cod')->call('placeOrder');
        $order = Order::where('user_id', $user->id)->latest('id')->first();
        $this->assertSame('razorpay', $order->payment_method, 'COD falls back to online for personalised gifts');

        $paths = $order->personalizations->where('type', FieldType::Photo)->flatMap(fn ($p) => $p->file_paths ?? []);
        $this->assertNotEmpty($paths);
        foreach ($paths as $path) {
            $this->assertStringStartsWith("customer-photos/{$order->id}/", $path);
            Storage::disk('local')->assertExists($path);
        }
    }

    public function test_checkout_refuses_more_than_the_stock(): void
    {
        $user = $this->customer();
        $product = $this->stockedProduct(5);
        $this->cartFor($user, $product, 3);
        $this->addressFor($user);
        $product->update(['stock_qty' => 1]); // someone else bought the rest

        $this->actingAs($user, 'web');
        Livewire::test(CheckoutPage::class)->call('placeOrder')->assertDispatched('toast');

        $this->assertSame(0, Order::where('user_id', $user->id)->count());
        $this->assertSame(1, $product->fresh()->stock_qty);
    }

    public function test_new_address_checks_the_pincode_and_accepts_a_spaced_phone(): void
    {
        $user = $this->customer();
        $this->cartFor($user, $this->stockedProduct(5), 1);
        $this->actingAs($user, 'web');

        $address = ['name' => 'Amma', 'phone' => '+91 98765 05678', 'line1' => '12 Rose Street', 'line2' => '', 'landmark' => '',
            'city' => 'Chennai', 'state' => 'Tamil Nadu', 'type' => 'home', 'is_default' => false];

        Livewire::test(CheckoutPage::class)
            ->call('newAddress')
            ->set('address', $address + ['pincode' => '012345'])
            ->call('saveAddress')
            ->assertHasErrors('address.pincode');

        Livewire::test(CheckoutPage::class)
            ->call('newAddress')
            ->set('address', $address + ['pincode' => '600 001'])
            ->call('saveAddress')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('addresses', ['user_id' => $user->id, 'pincode' => '600001', 'phone' => '9876505678']);
    }
}
