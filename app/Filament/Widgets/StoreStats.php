<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\AdminAccess;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class StoreStats extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected static ?string $pollingInterval = '120s';

    public static function canView(): bool
    {
        return AdminAccess::allows('reports');
    }

    protected function getStats(): array
    {
        $now = now();
        $start = $now->copy()->subDays(29)->startOfDay();
        $prevStart = $start->copy()->subDays(30);

        $current = Order::query()->earning()->whereBetween('placed_at', [$start, $now]);
        $previous = Order::query()->earning()->whereBetween('placed_at', [$prevStart, $start]);

        $revenue = (float) (clone $current)->sum('grand_total');
        $prevRevenue = (float) (clone $previous)->sum('grand_total');
        $orders = (clone $current)->count();
        $prevOrders = (clone $previous)->count();
        $aov = $orders ? $revenue / $orders : 0;
        $prevAov = $prevOrders ? $prevRevenue / $prevOrders : 0;

        $newCustomers = User::where('created_at', '>=', $start)->count();
        $lowStock = Product::query()->active()->lowStock()->count();

        // Daily series for the sparklines
        $daily = Order::query()->earning()
            ->where('placed_at', '>=', $start)
            ->get(['placed_at', 'grand_total'])
            ->groupBy(fn ($o) => $o->placed_at->format('Y-m-d'));

        $days = collect(range(29, 0))->map(fn ($i) => $now->copy()->subDays($i)->format('Y-m-d'));
        $revenueSeries = $days->map(fn ($d) => round((float) ($daily[$d] ?? collect())->sum('grand_total')))->all();
        $orderSeries = $days->map(fn ($d) => ($daily[$d] ?? collect())->count())->all();

        return [
            Stat::make('Revenue · 30 days', inr($revenue, false))
                ->description($this->trend($revenue, $prevRevenue))
                ->descriptionIcon($revenue >= $prevRevenue ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($revenue >= $prevRevenue ? 'success' : 'danger')
                ->chart($revenueSeries),

            Stat::make('Orders · 30 days', number_format($orders))
                ->description($this->trend($orders, $prevOrders))
                ->descriptionIcon($orders >= $prevOrders ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color('primary')
                ->chart($orderSeries),

            Stat::make('Average order', inr($aov, false))
                ->description($this->trend($aov, $prevAov))
                ->descriptionIcon('heroicon-m-gift')
                ->color('gold'),

            Stat::make('New customers', number_format($newCustomers))
                ->description($lowStock > 0 ? "{$lowStock} products running low" : 'Stock looks healthy')
                ->descriptionIcon($lowStock > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-badge')
                ->color($lowStock > 0 ? 'warning' : 'success'),
        ];
    }

    protected function trend(float|int $now, float|int $before): string
    {
        if ($before == 0) {
            return $now > 0 ? 'New this period' : 'No sales yet';
        }

        $change = (($now - $before) / $before) * 100;

        return ($change >= 0 ? '+' : '').number_format($change, 1).'% vs previous 30 days';
    }

    protected function getColumns(): int
    {
        return 4;
    }
}
