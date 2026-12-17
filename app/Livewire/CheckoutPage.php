<?php

namespace App\Livewire;

use App\Enums\AddressType;
use App\Livewire\Concerns\AppliesCoupons;
use App\Models\Address;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\DeliveryDateService;
use App\Services\PriceCalculator;
use App\Support\IndianStates;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;

/**
 * One calm page: where it goes → a note for them → how to pay → place order.
 * Every rupee shown comes from PriceCalculator; the order is built by CheckoutService.
 */
class CheckoutPage extends Component
{
    use AppliesCoupons;

    #[Locked]
    public ?int $addressId = null;

    public bool $addingAddress = false;

    /** @var array<string, mixed> */
    public array $address = [
        'name' => '', 'phone' => '', 'pincode' => '', 'line1' => '', 'line2' => '',
        'landmark' => '', 'city' => '', 'state' => '', 'type' => 'home', 'is_default' => false,
    ];

    public string $paymentMethod = 'razorpay';

    public bool $openBox = false;

    public string $giftMessage = '';

    public string $giftFrom = '';

    public function mount(CartService $cart)
    {
        if (! $cart->current()?->items()->exists()) {
            return $this->redirectRoute('cart', navigate: false);
        }

        $user = auth('web')->user();
        $saved = $user->addresses()->orderByDesc('is_default')->latest('id')->first();

        if ($saved) {
            $this->addressId = $saved->id;
            session(['shop.pincode' => $saved->pincode]);
        } else {
            $this->addingAddress = true;
            $this->address['name'] = $user->name;
            $this->address['phone'] = (string) $user->phone;
            $this->address['pincode'] = (string) session('shop.pincode', '');
            $this->address['is_default'] = true;
        }

        $this->giftFrom = str($user->name)->before(' ')->toString();
    }

    public function chooseAddress(int $id): void
    {
        $address = auth('web')->user()->addresses()->find($id);

        if ($address) {
            $this->addressId = $address->id;
            $this->addingAddress = false;
            session(['shop.pincode' => $address->pincode]);
        }
    }

    public function newAddress(): void
    {
        $user = auth('web')->user();
        $this->resetErrorBag();
        $this->address = [
            'name' => $user->name, 'phone' => (string) $user->phone, 'pincode' => '', 'line1' => '', 'line2' => '',
            'landmark' => '', 'city' => '', 'state' => '', 'type' => 'home', 'is_default' => ! $user->addresses()->exists(),
        ];
        $this->addingAddress = true;
    }

    public function cancelNewAddress(): void
    {
        if (auth('web')->user()->addresses()->exists()) {
            $this->addingAddress = false;
            $this->resetErrorBag();
        }
    }

    public function updatedAddressPincode(string $value): void
    {
        $pin = preg_replace('/\D/', '', $value);
        $this->address['pincode'] = substr($pin, 0, 6);

        if (strlen($this->address['pincode']) === 6) {
            session(['shop.pincode' => $this->address['pincode']]);
        }
    }

    public function saveAddress(): void
    {
        $data = $this->validateAddress();
        $user = auth('web')->user();

        if ($data['is_default'] || ! $user->addresses()->exists()) {
            $user->addresses()->update(['is_default' => false]);
            $data['is_default'] = true;
        }

        $address = $user->addresses()->create($data);
        $this->addressId = $address->id;
        $this->addingAddress = false;
        session(['shop.pincode' => $address->pincode]);
        $this->dispatch('toast', title: 'Address saved', body: $address->name.' · '.$address->city);
    }

    public function updatedPaymentMethod(): void
    {
        if (! in_array($this->paymentMethod, ['razorpay', 'cod'], true)) {
            $this->paymentMethod = 'razorpay';
        }
    }

    public function placeOrder(CartService $carts, CheckoutService $checkout, PriceCalculator $prices)
    {
        $user = auth('web')->user();
        $key = 'place-order:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->dispatch('toast', title: 'Hold on a moment', body: 'Too many tries. Please wait a minute.', type: 'error');

            return null;
        }
        RateLimiter::hit($key, 60);

        if ($this->addingAddress) {
            $this->saveAddress();
        }

        $address = $this->addressId ? $user->addresses()->find($this->addressId) : null;

        if (! $address) {
            $this->addError('addressId', 'Please add the delivery address.');
            $this->dispatch('toast', title: 'Where should we deliver?', body: 'Please add the delivery address.', type: 'error');

            return null;
        }

        $this->validate([
            'giftMessage' => ['nullable', 'string', 'max:300'],
            'giftFrom' => ['nullable', 'string', 'max:60'],
            'paymentMethod' => ['required', Rule::in(['razorpay', 'cod'])],
        ], [], ['giftMessage' => 'gift message', 'giftFrom' => 'signed as']);

        $cart = $carts->current();

        if (! $cart) {
            return $this->redirectRoute('cart');
        }

        $note = trim($this->giftMessage);
        if ($note !== '' && filled(trim($this->giftFrom))) {
            $note .= "\n— ".trim($this->giftFrom);
        }

        try {
            $order = $checkout->place($cart, $user, $address->toSnapshot(), $this->paymentMethod, $this->openBox, $note);
        } catch (RuntimeException $e) {
            $this->dispatch('toast', title: 'We couldn’t place the order', body: $e->getMessage(), type: 'error');

            return null;
        }

        $this->dispatch('cart-updated');

        return $order->payment_method === 'cod'
            ? $this->redirectRoute('order.thanks', $order)
            : $this->redirectRoute('checkout.pay', $order);
    }

    public function render(CartService $carts, PriceCalculator $prices, DeliveryDateService $dates)
    {
        $user = auth('web')->user();
        $cart = $carts->current();
        $cart?->load(['items' => fn ($q) => $q->latest('id'), 'items.product.images', 'items.product.categories:id', 'items.variant.attributeValues', 'items.personalizations.field', 'coupon']);

        $addresses = $user->addresses()->orderByDesc('is_default')->latest('id')->get();
        $selected = $addresses->firstWhere('id', $this->addressId);
        $pincode = $selected?->pincode ?? (strlen($this->address['pincode']) === 6 ? $this->address['pincode'] : session('shop.pincode'));

        $allowsCod = $cart ? $prices->cartAllowsCod($cart) : false;
        $allowsOpenBox = $cart ? $prices->cartAllowsOpenBox($cart) : false;

        if (! $allowsCod && $this->paymentMethod === 'cod') {
            $this->paymentMethod = 'razorpay';
        }
        if (! $allowsOpenBox) {
            $this->openBox = false;
        }

        $totals = $cart ? $prices->cart($cart, $user, $pincode, $this->paymentMethod, $this->openBox) : null;

        if ($cart?->coupon && $totals?->couponMessage) {
            $cart->update(['coupon_id' => null]);
            $this->addError('code', $cart->coupon->code.' was removed: '.$totals->couponMessage);
        }

        return view('livewire.checkout-page', [
            'cart' => $cart,
            'totals' => $totals,
            'addresses' => $addresses,
            'selected' => $selected,
            'states' => IndianStates::all(),
            'allowsCod' => $allowsCod,
            'allowsOpenBox' => $allowsOpenBox,
            'openBoxFee' => $cart && $allowsOpenBox ? $prices->openBoxFee($cart) : 0,
            'codFee' => (float) Setting::get('cod_fee', 0),
            'deliverBy' => $cart && $cart->items->isNotEmpty() ? $dates->estimateForProducts($cart->items->pluck('product')->filter()) : null,
            'hasPersonalized' => $cart?->items->contains(fn ($i) => $i->personalizations->isNotEmpty()) ?? false,
        ]);
    }

    protected function couponPincode(): ?string
    {
        return $this->addressId
            ? auth('web')->user()->addresses()->whereKey($this->addressId)->value('pincode')
            : session('shop.pincode');
    }

    /** @return array<string, mixed> */
    private function validateAddress(): array
    {
        $this->address['phone'] = preg_replace('/\D/', '', (string) $this->address['phone']);
        if (strlen($this->address['phone']) === 12 && str_starts_with($this->address['phone'], '91')) {
            $this->address['phone'] = substr($this->address['phone'], 2);
        }

        $data = $this->validate([
            'address.name' => ['required', 'string', 'min:2', 'max:80'],
            'address.phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'address.pincode' => ['required', 'digits:6'],
            'address.line1' => ['required', 'string', 'min:3', 'max:160'],
            'address.line2' => ['nullable', 'string', 'max:160'],
            'address.landmark' => ['nullable', 'string', 'max:120'],
            'address.city' => ['required', 'string', 'max:80'],
            'address.state' => ['required', Rule::in(IndianStates::all())],
            'address.type' => ['required', Rule::enum(AddressType::class)],
            'address.is_default' => ['boolean'],
        ], [
            'address.phone.regex' => 'Enter a 10-digit mobile number.',
            'address.pincode.digits' => 'Pincode has 6 digits.',
        ], [
            'address.name' => 'name', 'address.phone' => 'mobile', 'address.pincode' => 'pincode',
            'address.line1' => 'house / street', 'address.city' => 'city', 'address.state' => 'state',
        ])['address'];

        return collect($data)->map(fn ($v) => is_string($v) ? trim($v) : $v)->all();
    }
}
