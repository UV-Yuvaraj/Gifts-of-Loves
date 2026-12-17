<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/** One line in an order's delivery log. */
enum DeliveryEvent: string implements HasColor, HasIcon, HasLabel
{
    case Assigned = 'assigned';
    case AutoAssigned = 'auto_assigned';
    case Unassigned = 'unassigned';
    case PickedUp = 'picked_up';
    case OutForDelivery = 'out_for_delivery';
    case Attempted = 'attempted';
    case OpenBoxAccepted = 'open_box_accepted';
    case OpenBoxRejected = 'open_box_rejected';
    case Delivered = 'delivered';
    case Returned = 'returned';
    case Note = 'note';

    public function getLabel(): string
    {
        return match ($this) {
            self::Assigned => 'Assigned',
            self::AutoAssigned => 'Auto-assigned by pincode',
            self::Unassigned => 'Unassigned',
            self::PickedUp => 'Picked up from studio',
            self::OutForDelivery => 'Out for delivery',
            self::Attempted => 'Delivery attempted',
            self::OpenBoxAccepted => 'Open-box check: accepted',
            self::OpenBoxRejected => 'Open-box check: rejected',
            self::Delivered => 'Delivered',
            self::Returned => 'Returned to studio',
            self::Note => 'Note',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Assigned, self::AutoAssigned => 'info',
            self::Unassigned, self::Note => 'gray',
            self::PickedUp, self::OutForDelivery => 'violet',
            self::Attempted, self::Returned => 'warning',
            self::OpenBoxRejected => 'danger',
            self::OpenBoxAccepted, self::Delivered => 'success',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Assigned => 'heroicon-m-user-plus',
            self::AutoAssigned => 'heroicon-m-bolt',
            self::Unassigned => 'heroicon-m-user-minus',
            self::PickedUp => 'heroicon-m-archive-box-arrow-down',
            self::OutForDelivery => 'heroicon-m-truck',
            self::Attempted => 'heroicon-m-phone-x-mark',
            self::OpenBoxAccepted => 'heroicon-m-hand-thumb-up',
            self::OpenBoxRejected => 'heroicon-m-hand-thumb-down',
            self::Delivered => 'heroicon-m-home',
            self::Returned => 'heroicon-m-arrow-uturn-left',
            self::Note => 'heroicon-m-chat-bubble-left-ellipsis',
        };
    }

    /** Events a person records by hand from the order page (assignments happen through their own action). */
    public static function manual(): array
    {
        return [
            self::PickedUp, self::OutForDelivery, self::Attempted,
            self::OpenBoxAccepted, self::OpenBoxRejected, self::Delivered, self::Returned, self::Note,
        ];
    }
}
