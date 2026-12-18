<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\IndianPhone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Track an order with its number + the phone it was placed with. No login needed (ARCHITECTURE.md §3.1). */
class TrackController extends Controller
{
    public function __invoke(Request $request): View
    {
        $order = null;

        if ($request->filled(['order', 'phone'])) {
            $request->merge(['phone' => IndianPhone::tenDigits($request->input('phone'))]);

            $request->validate([
                'order' => ['required', 'string', 'max:30'],
                'phone' => ['required', 'regex:'.IndianPhone::PATTERN],
            ], ['phone.regex' => 'Enter the 10-digit mobile number used for the order.']);

            $key = 'track:'.$request->ip();
            if (RateLimiter::tooManyAttempts($key, 10)) {
                throw ValidationException::withMessages(['order' => 'Too many tries. Please wait a minute.']);
            }
            RateLimiter::hit($key, 60);

            $number = strtoupper(trim((string) $request->input('order')));
            $phone = (string) $request->input('phone');

            $order = Order::query()
                ->where('order_number', $number)
                ->with(['items', 'statusHistory', 'latestShipment', 'user:id,phone'])
                ->first();

            $matches = $order && collect([$order->shipping_address['phone'] ?? null, $order->user?->phone])
                ->filter()
                ->contains(fn ($p) => substr(preg_replace('/\D/', '', (string) $p), -10) === $phone);

            if (! $matches) {
                throw ValidationException::withMessages(['order' => 'We couldn’t find an order with that number and phone. Check both and try again.']);
            }
        }

        return view('shop.track', ['order' => $order]);
    }
}
