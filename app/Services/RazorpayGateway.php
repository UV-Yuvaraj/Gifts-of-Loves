<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Talks to Razorpay. Keys come ONLY from .env (config/services.php).
 * Checkout: createOrder → Razorpay window → verifyPaymentSignature (and the webhook confirms it).
 */
class RazorpayGateway
{
    public function __construct(private OrderStatusService $statuses) {}

    public static function isConfigured(): bool
    {
        return filled(config('services.razorpay.key_id')) && filled(config('services.razorpay.key_secret'));
    }

    public static function mode(): string
    {
        $key = (string) config('services.razorpay.key_id');

        return match (true) {
            str_starts_with($key, 'rzp_live_') => 'live',
            str_starts_with($key, 'rzp_test_') => 'test',
            default => 'not set',
        };
    }

    /**
     * Demo payments are allowed only on a developer's computer with no Razorpay keys,
     * so the whole checkout can be tried without real money. Never in production.
     */
    public static function demoMode(): bool
    {
        return ! self::isConfigured() && app()->environment('local');
    }

    /**
     * Opens a Razorpay order for the amount the server worked out (never an amount from the browser).
     * Reuses the open Razorpay order if the customer simply tries again.
     */
    public function createOrder(Order $order): \App\Models\Payment
    {
        $open = $order->payments()->where('status', 'created')->whereNotNull('razorpay_order_id')->latest('id')->first();

        if ($open && (float) $open->amount === (float) $order->grand_total) {
            return $open;
        }

        $response = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->acceptJson()
            ->timeout(15)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => (int) round((float) $order->grand_total * 100), // paise
                'currency' => 'INR',
                'receipt' => $order->order_number,
                'notes' => ['order' => $order->order_number],
            ])
            ->throw()
            ->json();

        return $order->payments()->create([
            'razorpay_order_id' => $response['id'],
            'amount' => $order->grand_total,
            'status' => 'created',
        ]);
    }

    /** The browser's "payment done" message is trusted only if Razorpay signed it. */
    public function verifyPaymentSignature(string $razorpayOrderId, string $paymentId, string $signature): bool
    {
        $secret = (string) config('services.razorpay.key_secret');

        return $secret !== '' && hash_equals(hash_hmac('sha256', $razorpayOrderId.'|'.$paymentId, $secret), $signature);
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        $secret = (string) config('services.razorpay.webhook_secret');

        return $secret !== '' && $signature !== '' && hash_equals(hash_hmac('sha256', $payload, $secret), $signature);
    }

    /** Asks Razorpay how a payment was made (upi, card…); null if it can't be read. */
    public function fetchPayment(string $paymentId): ?array
    {
        try {
            return Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
                ->acceptJson()->timeout(10)
                ->get("https://api.razorpay.com/v1/payments/{$paymentId}")
                ->throw()->json();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Refund an order fully or partly.
     * $manual = true records a refund already done outside Razorpay (bank transfer, UPI…).
     */
    public function refund(Order $order, float $amount, ?string $reason = null, bool $manual = false, ?Admin $by = null): Refund
    {
        $amount = round($amount, 2);

        if ($amount <= 0 || $amount > $order->refundableAmount() + 0.001) {
            throw new RuntimeException('Refund amount must be between ₹1 and '.inr($order->refundableAmount()).'.');
        }

        $payment = $order->payments()->whereIn('status', ['captured', 'paid'])->latest()->first();
        $razorpayRefundId = null;
        $status = 'processed';

        if (! $manual) {
            if (! self::isConfigured()) {
                throw new RuntimeException('Razorpay keys are not set in .env. Use “Record a manual refund” instead.');
            }

            if (! $payment?->razorpay_payment_id) {
                throw new RuntimeException('This order has no captured Razorpay payment to refund.');
            }

            $response = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
                ->acceptJson()
                ->post("https://api.razorpay.com/v1/payments/{$payment->razorpay_payment_id}/refund", [
                    'amount' => (int) round($amount * 100), // paise
                    'notes' => ['order' => $order->order_number, 'reason' => (string) $reason],
                ])
                ->throw()
                ->json();

            $razorpayRefundId = $response['id'] ?? null;
            $status = $response['status'] ?? 'pending';
        }

        return DB::transaction(function () use ($order, $payment, $amount, $reason, $razorpayRefundId, $status, $by) {
            $refund = $order->refunds()->create([
                'payment_id' => $payment?->id,
                'amount' => $amount,
                'reason' => $reason,
                'razorpay_refund_id' => $razorpayRefundId,
                'status' => $status,
                'created_by' => $by?->getKey() ?? auth('admin')->id(),
            ]);

            $order->load('refunds');
            $fullyRefunded = $order->refundableAmount() <= 0.009;

            $order->update([
                'payment_status' => $fullyRefunded ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded,
            ]);

            if ($fullyRefunded && $order->status->canTransitionTo(OrderStatus::Refunded)) {
                $this->statuses->transition($order, OrderStatus::Refunded, 'Refunded '.inr($amount).($reason ? " · {$reason}" : ''), by: $by);
            }

            return $refund;
        });
    }
}
