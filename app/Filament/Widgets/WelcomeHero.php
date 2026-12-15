<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\CouponResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ProductResource;
use App\Models\Order;
use App\Support\AdminAccess;
use Filament\Widgets\Widget;

class WelcomeHero extends Widget
{
    protected static string $view = 'filament.widgets.welcome-hero';

    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    protected function getViewData(): array
    {
        $admin = AdminAccess::admin();
        $hour = (int) now()->format('G');

        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 17 => 'Good afternoon',
            default => 'Good evening',
        };

        $today = Order::query()->earning()->where('placed_at', '>=', today());
        $toMake = Order::status([OrderStatus::Confirmed, OrderStatus::BeingMade])->count();
        $waitingPhotos = Order::status(OrderStatus::WaitingForPhotos)->count();
        $readyToShip = Order::status(OrderStatus::ReadyToShip)->count();

        $message = match (true) {
            $toMake > 0 => "{$toMake} ".str('gift')->plural($toMake).' waiting to be crafted. Let’s make someone smile today.',
            $readyToShip > 0 => "{$readyToShip} ".str('parcel')->plural($readyToShip).' packed and ready for the courier.',
            default => 'All caught up. A perfect moment to add something new and lovely to the shop.',
        };

        $canSeeMoney = AdminAccess::allows('reports');

        return [
            'greeting' => $greeting,
            'name' => str($admin?->name ?? 'there')->before(' '),
            'date' => now()->format('l, j F Y'),
            'message' => $message,
            'tiles' => array_values(array_filter([
                $canSeeMoney ? ['label' => 'Sales today', 'value' => inr_short((clone $today)->sum('grand_total')), 'icon' => '💝'] : null,
                ['label' => 'Orders today', 'value' => (clone $today)->count(), 'icon' => '🛍️'],
                ['label' => 'To craft', 'value' => $toMake, 'icon' => '🎨'],
                ['label' => 'Need photos', 'value' => $waitingPhotos, 'icon' => '📸'],
                $canSeeMoney ? null : ['label' => 'Ready to ship', 'value' => $readyToShip, 'icon' => '📦'],
            ])),
            'actions' => array_values(array_filter([
                ['label' => 'Orders to process', 'url' => OrderResource::getUrl('index', ['activeTab' => 'to_process']), 'solid' => true],
                AdminAccess::allows('catalog') ? ['label' => 'Add a product', 'url' => ProductResource::getUrl('create'), 'solid' => false] : null,
                AdminAccess::allows('promotions') ? ['label' => 'New coupon', 'url' => CouponResource::getUrl('create'), 'solid' => false] : null,
            ])),
        ];
    }
}
