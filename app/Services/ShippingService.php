<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * MVP: the admin types the courier and AWB number.
 * Phase 2: Shiprocket books the courier and pushes status updates.
 */
class ShippingService
{
    public const COURIERS = [
        'DTDC' => 'DTDC',
        'Delhivery' => 'Delhivery',
        'Blue Dart' => 'Blue Dart',
        'India Post' => 'India Post (Speed Post)',
        'Ekart' => 'Ekart',
        'Xpressbees' => 'Xpressbees',
        'Shadowfax' => 'Shadowfax',
        'Professional Couriers' => 'The Professional Couriers',
        'Local delivery' => 'Local delivery / hand delivery',
    ];

    public function __construct(private OrderStatusService $statuses) {}

    public function addManualTracking(Order $order, array $data): Shipment
    {
        return DB::transaction(function () use ($order, $data) {
            $shipment = $order->shipments()->create([
                'courier_name' => $data['courier_name'],
                'awb_number' => $data['awb_number'] ?? null,
                'tracking_url' => $data['tracking_url'] ?? null,
                'provider' => 'manual',
                'status' => 'shipped',
                'shipped_at' => now(),
                'expected_delivery_at' => isset($data['expected_delivery_at']) ? Carbon::parse($data['expected_delivery_at']) : null,
            ]);

            // The courier's date becomes the order's promised date.
            if ($shipment->expected_delivery_at) {
                $order->forceFill(['expected_delivery_at' => $shipment->expected_delivery_at])->save();
            }

            $shipment->events()->create([
                'status' => 'Shipped',
                'description' => "Handed over to {$shipment->courier_name}".($shipment->awb_number ? " (AWB {$shipment->awb_number})" : ''),
                'event_time' => now(),
            ]);

            if ($order->status === OrderStatus::BeingMade) {
                $this->statuses->transition($order, OrderStatus::ReadyToShip, notify: false);
            }

            $note = trim("{$shipment->courier_name} ".($shipment->awb_number ? "AWB {$shipment->awb_number}" : ''));
            $this->statuses->transition($order, OrderStatus::Shipped, $note, notify: $data['notify'] ?? true);

            return $shipment;
        });
    }
}
