<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Widgets\Widget;

/** The order journey as a living pipeline: how many orders sit at each stage right now. */
class OrderPipeline extends Widget
{
    protected static string $view = 'filament.widgets.order-pipeline';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = '60s';

    protected function getViewData(): array
    {
        $counts = Order::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $tabFor = [
            OrderStatus::Confirmed->value => 'to_process',
            OrderStatus::WaitingForPhotos->value => 'to_process',
            OrderStatus::BeingMade->value => 'in_production',
            OrderStatus::ReadyToShip->value => 'ready_to_ship',
            OrderStatus::Shipped->value => 'on_the_way',
            OrderStatus::OutForDelivery->value => 'on_the_way',
            OrderStatus::Delivered->value => 'delivered',
        ];

        $stages = collect(OrderStatus::journey())->map(fn (OrderStatus $status) => [
            'label' => $status->getLabel(),
            'emoji' => $status->emoji(),
            'count' => (int) ($counts[$status->value] ?? 0),
            'hot' => in_array($status, OrderStatus::needsAction(), true) && ($counts[$status->value] ?? 0) > 0,
            'url' => OrderResource::getUrl('index', ['activeTab' => $tabFor[$status->value] ?? 'all']),
        ]);

        return [
            'stages' => $stages,
            'needsAction' => $stages->where('hot', true)->sum('count'),
            'deliveredThisWeek' => Order::status(OrderStatus::Delivered)->where('delivered_at', '>=', now()->startOfWeek())->count(),
        ];
    }
}
