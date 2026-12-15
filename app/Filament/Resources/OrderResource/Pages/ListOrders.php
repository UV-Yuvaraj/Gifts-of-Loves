<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected ?string $subheading = 'Every order is somebody’s moment. Keep them moving.';

    public function getTabs(): array
    {
        $tab = function (string $label, array $statuses, ?string $icon = null, string $color = 'primary', bool $showCount = true) {
            $count = $showCount ? Order::status($statuses)->count() : null;

            return Tab::make($label)
                ->icon($icon)
                ->badge($count ?: null)
                ->badgeColor($color)
                ->modifyQueryUsing(fn (Builder $query) => $query->status($statuses));
        };

        return [
            'all' => Tab::make('All'),
            'to_process' => $tab('To process', [OrderStatus::Confirmed, OrderStatus::WaitingForPhotos], 'heroicon-m-sparkles'),
            'in_production' => $tab('Being made', [OrderStatus::BeingMade], 'heroicon-m-paint-brush'),
            'ready_to_ship' => $tab('Ready to ship', [OrderStatus::ReadyToShip], 'heroicon-m-archive-box', 'violet'),
            'on_the_way' => $tab('On the way', [OrderStatus::Shipped, OrderStatus::OutForDelivery], 'heroicon-m-truck', 'sky'),
            'delivered' => $tab('Delivered', [OrderStatus::Delivered], 'heroicon-m-home-modern', 'success', false),
            'unpaid' => $tab('Unpaid', [OrderStatus::PendingPayment, OrderStatus::PaymentFailed], 'heroicon-m-clock', 'gray', false),
            'closed' => $tab('Cancelled', [OrderStatus::Cancelled, OrderStatus::Refunded], 'heroicon-m-x-circle', 'gray', false),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'all';
    }
}
