<?php

namespace App\Http\Controllers\Shop;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\CheckoutService;
use App\Services\RazorpayGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Pay page (opens Razorpay), payment check, thank-you page, and Razorpay's webhook. */
class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkout, private RazorpayGateway $razorpay) {}

    public function pay(Request $request, Order $order): View|RedirectResponse
    {
        $this->authorizeOwner($order);

        if ($order->payment_status === PaymentStatus::Paid || $order->payment_method === 'cod') {
            return redirect()->route('order.thanks', $order);
        }

        $expired = $order->status !== OrderStatus::PendingPayment;
        $payment = null;
        $error = null;

        if (! $expired && RazorpayGateway::isConfigured()) {
            try {
                $payment = $this->razorpay->createOrder($order);
            } catch (\Throwable $e) {
                Log::warning('Razorpay order create failed: '.$e->getMessage(), ['order' => $order->order_number]);
                $error = 'We couldn’t reach the payment service. Please try again in a moment.';
            }
        }

        $order->load('items');

        return view('shop.checkout-pay', [
            'order' => $order,
            'expired' => $expired,
            'payment' => $payment,
            'error' => $error,
            'demo' => RazorpayGateway::demoMode(),
            'holdUntil' => $order->created_at->copy()->addMinutes(30),
            'razorpay' => $payment ? [
                'key' => config('services.razorpay.key_id'),
                'amount' => (int) round((float) $order->grand_total * 100),
                'currency' => 'INR',
                'order_id' => $payment->razorpay_order_id,
                'name' => Setting::get('store_name', config('app.name')),
                'description' => 'Order '.$order->order_number,
                'prefill' => [
                    'name' => $order->shipping_address['name'] ?? $order->user?->name,
                    'email' => $order->user?->email,
                    'contact' => $order->customer_phone,
                ],
                'notes' => ['order' => $order->order_number],
                'theme' => ['color' => '#be185d'],
            ] : null,
        ]);
    }

    /** Razorpay's window posts here after a successful payment. */
    public function verify(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOwner($order);

        $data = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'max:64'],
            'razorpay_order_id' => ['required', 'string', 'max:64'],
            'razorpay_signature' => ['required', 'string', 'max:200'],
        ]);

        $belongs = $order->payments()->where('razorpay_order_id', $data['razorpay_order_id'])->exists();

        if (! $belongs || ! $this->razorpay->verifyPaymentSignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            Log::warning('Razorpay signature mismatch', ['order' => $order->order_number]);

            return redirect()->route('checkout.pay', $order)->with('payment_error', 'We couldn’t confirm that payment. If money was taken, it will be matched automatically within a few minutes, or refunded.');
        }

        $details = $this->razorpay->fetchPayment($data['razorpay_payment_id']);
        $this->checkout->markPaid($order, $data['razorpay_payment_id'], $data['razorpay_order_id'], $details['method'] ?? null, $details ?? []);

        return redirect()->route('order.thanks', $order);
    }

    /** Only on a developer's computer without Razorpay keys (see RazorpayGateway::demoMode). */
    public function demoPay(Order $order): RedirectResponse
    {
        abort_unless(RazorpayGateway::demoMode(), 404);
        $this->authorizeOwner($order);

        if ($order->status !== OrderStatus::PendingPayment) {
            return redirect()->route('checkout.pay', $order);
        }

        $this->checkout->markPaid($order, 'demo_'.Str::random(14), null, 'demo', ['demo' => true]);

        return redirect()->route('order.thanks', $order);
    }

    public function thanks(Order $order): View|RedirectResponse
    {
        $this->authorizeOwner($order);

        if ($order->status === OrderStatus::PendingPayment) {
            return redirect()->route('checkout.pay', $order);
        }

        $order->load(['items.personalizations', 'items.product']);

        return view('shop.thank-you', ['order' => $order]);
    }

    /** Razorpay → us. Confirms payments even if the customer closed the tab. */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();

        if (! $this->razorpay->verifyWebhookSignature($payload, (string) $request->header('X-Razorpay-Signature'))) {
            return response()->json(['ok' => false], 400);
        }

        $event = $request->input('event');
        $entity = $request->input('payload.payment.entity', []);
        $rzpOrderId = $entity['order_id'] ?? $request->input('payload.order.entity.id');

        $order = $rzpOrderId
            ? Payment::where('razorpay_order_id', $rzpOrderId)->latest('id')->first()?->order
            : null;

        if (! $order && $number = ($entity['notes']['order'] ?? null)) {
            $order = Order::where('order_number', $number)->first();
        }

        if (! $order) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        match ($event) {
            'payment.captured', 'order.paid' => filled($entity['id'] ?? null)
                ? $this->checkout->markPaid($order, $entity['id'], $rzpOrderId, $entity['method'] ?? null, $entity)
                : null,
            'payment.failed' => $this->checkout->markPaymentFailed($order, $rzpOrderId, $entity['error_description'] ?? null, $entity),
            default => null,
        };

        return response()->json(['ok' => true]);
    }

    private function authorizeOwner(Order $order): void
    {
        abort_unless($order->user_id !== null && $order->user_id === auth('web')->id(), 404);
    }
}
