<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasIcon, HasLabel
{
    case PendingPayment = 'pending_payment';
    case PaymentFailed = 'payment_failed';
    case Confirmed = 'confirmed';
    case WaitingForPhotos = 'waiting_for_photos';
    case BeingMade = 'being_made';
    case ReadyToShip = 'ready_to_ship';
    case Shipped = 'shipped';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function getLabel(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pending payment',
            self::PaymentFailed => 'Payment failed',
            self::Confirmed => 'Confirmed',
            self::WaitingForPhotos => 'Waiting for photos',
            self::BeingMade => 'Being made',
            self::ReadyToShip => 'Ready to ship',
            self::Shipped => 'Shipped',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PendingPayment => 'gray',
            self::PaymentFailed, self::Cancelled => 'danger',
            self::Confirmed => 'info',
            self::WaitingForPhotos => 'warning',
            self::BeingMade => 'primary',
            self::ReadyToShip => 'violet',
            self::Shipped, self::OutForDelivery => 'sky',
            self::Delivered => 'success',
            self::Refunded => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::PendingPayment => 'heroicon-m-clock',
            self::PaymentFailed => 'heroicon-m-exclamation-triangle',
            self::Confirmed => 'heroicon-m-check-badge',
            self::WaitingForPhotos => 'heroicon-m-camera',
            self::BeingMade => 'heroicon-m-paint-brush',
            self::ReadyToShip => 'heroicon-m-archive-box',
            self::Shipped => 'heroicon-m-truck',
            self::OutForDelivery => 'heroicon-m-map-pin',
            self::Delivered => 'heroicon-m-home-modern',
            self::Cancelled => 'heroicon-m-x-circle',
            self::Refunded => 'heroicon-m-arrow-uturn-left',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::PendingPayment => '⏳',
            self::PaymentFailed => '⚠️',
            self::Confirmed => '✅',
            self::WaitingForPhotos => '📸',
            self::BeingMade => '🎨',
            self::ReadyToShip => '📦',
            self::Shipped => '🚚',
            self::OutForDelivery => '🛵',
            self::Delivered => '🏠',
            self::Cancelled => '❌',
            self::Refunded => '💸',
        };
    }

    /**
     * Status changes the admin may make from this status (ARCHITECTURE.md §5.4).
     *
     * @return array<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Confirmed, self::PaymentFailed, self::Cancelled],
            self::PaymentFailed => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::WaitingForPhotos, self::BeingMade, self::Cancelled],
            self::WaitingForPhotos => [self::BeingMade, self::Cancelled],
            self::BeingMade => [self::ReadyToShip, self::Cancelled],
            self::ReadyToShip => [self::Shipped, self::BeingMade, self::Cancelled],
            self::Shipped => [self::OutForDelivery, self::Delivered],
            self::OutForDelivery => [self::Delivered, self::Shipped],
            self::Delivered => [self::Refunded],
            self::Cancelled => [self::Refunded],
            self::Refunded => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** Customers may cancel until production starts. */
    public function isCancellableByCustomer(): bool
    {
        return in_array($this, [self::PendingPayment, self::Confirmed, self::WaitingForPhotos], true);
    }

    /** Orders the team still has to work on. */
    public static function needsAction(): array
    {
        return [self::Confirmed, self::WaitingForPhotos, self::BeingMade, self::ReadyToShip];
    }

    /** The happy path shown as a journey in the admin and on the tracking page. */
    public static function journey(): array
    {
        return [self::Confirmed, self::WaitingForPhotos, self::BeingMade, self::ReadyToShip, self::Shipped, self::OutForDelivery, self::Delivered];
    }

    /** Statuses whose revenue counts as earned. */
    public static function revenue(): array
    {
        return [self::Confirmed, self::WaitingForPhotos, self::BeingMade, self::ReadyToShip, self::Shipped, self::OutForDelivery, self::Delivered];
    }
}
