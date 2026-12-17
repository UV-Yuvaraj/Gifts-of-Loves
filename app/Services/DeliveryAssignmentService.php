<?php

namespace App\Services;

use App\Enums\DeliveryEvent;
use App\Enums\OrderStatus;
use App\Models\Admin;
use App\Models\DeliveryLog;
use App\Models\DeliveryPartner;
use App\Models\Order;
use App\Filament\Resources\OrderResource;
use DomainException;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;

/**
 * Who delivers an order.
 *  - Manual: the team picks a rider on the order page (or in bulk from the list).
 *  - Default: if nobody was picked, the rider who covers the shipping pincode gets it.
 * Every change, and every step on the road, is written to the delivery log.
 */
class DeliveryAssignmentService
{
    public function __construct(protected OrderStatusService $statuses) {}

    /** Assign by pincode. Returns the rider, or null when nobody covers that pincode. */
    public function autoAssign(Order $order): ?DeliveryPartner
    {
        $partner = DeliveryPartner::forPincode($order->shipping_pincode);

        if (! $partner) {
            return null;
        }

        $order->forceFill([
            'delivery_partner_id' => $partner->id,
            'delivery_assignment' => 'auto',
            'delivery_assigned_at' => now(),
        ])->saveQuietly();

        $this->log($order, DeliveryEvent::AutoAssigned, "Covers pincode {$order->shipping_pincode}");

        return $partner;
    }

    /** Orders still on their way to the customer (worth giving a rider). */
    public const OPEN_STATUSES = [
        OrderStatus::Confirmed, OrderStatus::WaitingForPhotos, OrderStatus::BeingMade,
        OrderStatus::ReadyToShip, OrderStatus::Shipped, OrderStatus::OutForDelivery,
    ];

    /**
     * Catch-up: give a rider every open order without a rider that ships to one of
     * their pincodes (used when a pincode is added or a rider is switched back on).
     * Returns how many orders were assigned.
     */
    public function assignWaitingOrders(DeliveryPartner $rider, ?array $pincodes = null): int
    {
        if (! $rider->is_active) {
            return 0;
        }

        $pincodes ??= $rider->pincodes()->pluck('pincode')->all();

        if ($pincodes === []) {
            return 0;
        }

        $orders = Order::query()
            ->whereNull('delivery_partner_id')
            ->whereIn('status', collect(self::OPEN_STATUSES)->map->value)
            ->whereIn('shipping_address->pincode', array_map('strval', $pincodes))
            ->get();

        foreach ($orders as $order) {
            $order->forceFill([
                'delivery_partner_id' => $rider->id,
                'delivery_assignment' => 'auto',
                'delivery_assigned_at' => now(),
            ])->saveQuietly();

            $order->setRelation('deliveryPartner', $rider);
            $this->log($order, DeliveryEvent::AutoAssigned, "Covers pincode {$order->shipping_pincode}");
        }

        return $orders->count();
    }

    /** Pick a rider by hand (null = take the order away from its rider). */
    public function assign(Order $order, ?DeliveryPartner $partner, ?string $note = null, ?Admin $by = null): void
    {
        if ($order->delivery_partner_id === $partner?->id) {
            return;
        }

        $previous = $order->deliveryPartner;

        $order->forceFill([
            'delivery_partner_id' => $partner?->id,
            'delivery_assignment' => $partner ? 'manual' : null,
            'delivery_assigned_at' => $partner ? now() : null,
        ])->save();

        $order->setRelation('deliveryPartner', $partner);

        if ($partner) {
            $this->log($order, DeliveryEvent::Assigned, trim(($previous ? "Was {$previous->name}. " : '').($note ?? '')) ?: null, $by);
        } else {
            $this->log($order, DeliveryEvent::Unassigned, trim(($previous ? "Taken from {$previous->name}. " : '').($note ?? '')) ?: null, $by, $previous);
        }
    }

    /**
     * Record a step on the road, by the team (from the admin) or by the rider (from /rider).
     * "Picked up", "Out for delivery" and "Delivered" also move the order's status
     * (when that move is allowed), so the customer is told.
     */
    public function record(
        Order $order,
        DeliveryEvent $event,
        ?string $note = null,
        ?Admin $by = null,
        bool $notify = true,
        ?DeliveryPartner $rider = null,
    ): DeliveryLog {
        if ($rider && $order->delivery_partner_id !== $rider->id) {
            throw new DomainException('This order is not assigned to you.');
        }

        $log = $this->log($order, $event, $note, $by, $rider, $rider ? 'rider' : 'team');

        match ($event) {
            DeliveryEvent::OpenBoxAccepted => $order->forceFill(['open_box_result' => 'accepted'])->save(),
            DeliveryEvent::OpenBoxRejected => $order->forceFill(['open_box_result' => 'rejected'])->save(),
            default => null,
        };

        $to = match ($event) {
            DeliveryEvent::PickedUp => OrderStatus::Shipped,
            DeliveryEvent::OutForDelivery => OrderStatus::OutForDelivery,
            DeliveryEvent::Delivered => OrderStatus::Delivered,
            default => null,
        };

        if ($to && $order->status->canTransitionTo($to)) {
            $this->statuses->transition($order, $to, $note, $notify, $by);
        }

        if ($rider && in_array($event, [DeliveryEvent::Attempted, DeliveryEvent::OpenBoxRejected, DeliveryEvent::Returned, DeliveryEvent::Delivered], true)) {
            $this->tellTheTeam($order, $event, $rider, $note);
        }

        return $log;
    }

    public function log(
        Order $order,
        DeliveryEvent $event,
        ?string $note = null,
        ?Admin $by = null,
        ?DeliveryPartner $partner = null,
        ?string $source = null,
    ): DeliveryLog {
        $adminId = $by?->getKey() ?? auth('admin')->id();

        return $order->deliveryLogs()->create([
            'delivery_partner_id' => ($partner ?? $order->deliveryPartner)?->id,
            'event' => $event,
            'note' => $note,
            'admin_id' => $adminId,
            'source' => $source ?? ($adminId ? 'team' : 'system'),
        ]);
    }

    /** Bell notification in the admin for the people who handle orders. */
    protected function tellTheTeam(Order $order, DeliveryEvent $event, DeliveryPartner $rider, ?string $note): void
    {
        $team = Admin::query()->where('is_active', true)->get()->filter(fn (Admin $admin) => $admin->canManage('orders'));

        if ($team->isEmpty()) {
            return;
        }

        Notification::make()
            ->title("{$order->order_number}: {$event->getLabel()}")
            ->body(trim("{$rider->name}".($note ? " · {$note}" : '')))
            ->icon($event->getIcon())
            ->iconColor($event->getColor())
            ->actions([
                NotificationAction::make('open')
                    ->label('Open order')
                    ->url(OrderResource::getUrl('view', ['record' => $order], panel: 'admin')),
            ])
            ->sendToDatabase($team);
    }
}
