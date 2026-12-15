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
 * Checkout (create order / verify signature / webhooks) is added with the storefront.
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
