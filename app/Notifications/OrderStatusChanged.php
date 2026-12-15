<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email to the customer on every status change (sent in the background through the queue). */
class OrderStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order, public OrderStatus $status, public ?string $note = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $number = $this->order->order_number;

        [$subject, $line] = match ($this->status) {
            OrderStatus::Confirmed => ["Your order {$number} is confirmed 🎁", 'Thank you! We have received your order and will start crafting it soon.'],
            OrderStatus::WaitingForPhotos => ["We need your photos for {$number} 📸", 'Your gift needs a few photos before we can start. Please upload them from My Orders.'],
            OrderStatus::BeingMade => ["Your gift is being made 🎨 ({$number})", 'Our artisans have started working on your personalized gift.'],
            OrderStatus::ReadyToShip => ["Packed with love 📦 ({$number})", 'Your gift is ready and will be handed to the courier shortly.'],
            OrderStatus::Shipped => ["Your gift is on its way 🚚 ({$number})", 'Good news! Your order has been shipped.'],
            OrderStatus::OutForDelivery => ["Arriving today 🛵 ({$number})", 'Your order is out for delivery.'],
            OrderStatus::Delivered => ["Delivered 🏠 ({$number})", 'Your gift has been delivered. We hope it made someone smile! We would love a review.'],
            OrderStatus::Cancelled => ["Order {$number} cancelled", 'Your order has been cancelled. If you paid online, the refund will follow.'],
            OrderStatus::Refunded => ["Refund processed for {$number} 💸", 'Your refund has been processed. It may take 5–7 working days to reach your account.'],
            default => ["Update on your order {$number}", "Your order status is now: {$this->status->getLabel()}."],
        };

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting('Hi '.str($notifiable->name ?? 'there')->before(' ').',')
            ->line($line);

        if ($this->note) {
            $mail->line($this->note);
        }

        return $mail
            ->action('View my order', url("/account/orders/{$number}"))
            ->salutation(Setting::get('email_signoff'));
    }
}
