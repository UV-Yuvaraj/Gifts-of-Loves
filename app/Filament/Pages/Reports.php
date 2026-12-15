<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Filament\Concerns\RestrictedToArea;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\OrderItem;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sales, top products and coupon usage, with CSV export (ARCHITECTURE.md §6.2). */
class Reports extends Page
{
    use RestrictedToArea;

    protected static string $area = 'reports';

    protected static ?string $navigationIcon = 'heroicon-o-chart-pie';

    protected static ?string $activeNavigationIcon = 'heroicon-s-chart-pie';

    protected static ?string $navigationGroup = 'Insights';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.reports';

    protected ?string $subheading = 'What’s selling, what’s working, and what people love.';

    public ?array $filters = [];

    public function mount(): void
    {
        $this->form->fill([
            'from' => now()->subDays(29)->toDateString(),
            'until' => now()->toDateString(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('filters')
            ->schema([
                Forms\Components\Grid::make(['default' => 1, 'sm' => 2, 'lg' => 4])->schema([
                    Forms\Components\DatePicker::make('from')->native(false)->live()->maxDate(fn (Forms\Get $get) => $get('until')),
                    Forms\Components\DatePicker::make('until')->native(false)->live()->minDate(fn (Forms\Get $get) => $get('from'))->maxDate(today()),
                    Forms\Components\ToggleButtons::make('preset')
                        ->label('Quick range')
                        ->options(['7' => '7 days', '30' => '30 days', '90' => '90 days', 'year' => 'This year'])
                        ->inline()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Forms\Set $set) {
                            $set('until', now()->toDateString());
                            $set('from', $state === 'year' ? now()->startOfYear()->toDateString() : now()->subDays(((int) $state ?: 30) - 1)->toDateString());
                        })
                        ->columnSpan(['default' => 1, 'sm' => 2]),
                ]),
            ]);
    }

    protected function range(): array
    {
        $from = Carbon::parse($this->filters['from'] ?? now()->subDays(29))->startOfDay();
        $until = Carbon::parse($this->filters['until'] ?? now())->endOfDay();

        return [$from, $until];
    }

    protected function orders(): Builder
    {
        return Order::query()->earning()->whereBetween('placed_at', $this->range());
    }

    protected function getViewData(): array
    {
        [$from, $until] = $this->range();
        $statuses = collect(OrderStatus::revenue())->map->value;

        $revenue = (float) $this->orders()->sum('grand_total');
        $orderCount = $this->orders()->count();
        $discounts = (float) $this->orders()->sum(DB::raw('discount_total + coupon_discount'));
        $shipping = (float) $this->orders()->sum('shipping_total');

        $itemsQuery = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', $statuses)
            ->whereBetween('orders.placed_at', [$from, $until]);

        $topProducts = (clone $itemsQuery)
            ->groupBy('order_items.product_name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get([
                'order_items.product_name as name',
                DB::raw('sum(order_items.qty) as qty'),
                DB::raw('sum(order_items.line_total) as revenue'),
            ]);

        $topCategories = (clone $itemsQuery)
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.primary_category_id')
            ->groupBy('categories.name')
            ->orderByDesc('revenue')
            ->limit(8)
            ->get([
                DB::raw("coalesce(categories.name, 'Uncategorised') as name"),
                DB::raw('sum(order_items.qty) as qty'),
                DB::raw('sum(order_items.line_total) as revenue'),
            ]);

        $coupons = CouponRedemption::query()
            ->join('coupons', 'coupons.id', '=', 'coupon_redemptions.coupon_id')
            ->join('orders', 'orders.id', '=', 'coupon_redemptions.order_id')
            ->whereBetween('orders.placed_at', [$from, $until])
            ->groupBy('coupons.code')
            ->orderByDesc('uses')
            ->get([
                'coupons.code',
                DB::raw('count(*) as uses'),
                DB::raw('sum(coupon_redemptions.discount_amount) as discount'),
                DB::raw('sum(orders.grand_total) as sales'),
            ]);

        $statusBreakdown = Order::query()
            ->whereBetween('placed_at', [$from, $until])
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $maxProduct = (float) ($topProducts->max('revenue') ?: 1);
        $maxCategory = (float) ($topCategories->max('revenue') ?: 1);

        return [
            'from' => $from,
            'until' => $until,
            'kpis' => [
                ['label' => 'Revenue', 'value' => inr($revenue, false), 'icon' => '💝'],
                ['label' => 'Orders', 'value' => number_format($orderCount), 'icon' => '🛍️'],
                ['label' => 'Average order', 'value' => inr($orderCount ? $revenue / $orderCount : 0, false), 'icon' => '🎁'],
                ['label' => 'Pieces sold', 'value' => number_format((int) (clone $itemsQuery)->sum('order_items.qty')), 'icon' => '📦'],
                ['label' => 'Discounts given', 'value' => inr($discounts, false), 'icon' => '🏷️'],
                ['label' => 'Shipping collected', 'value' => inr($shipping, false), 'icon' => '🚚'],
            ],
            'topProducts' => $topProducts->map(fn ($p) => [...$p->toArray(), 'pct' => round(((float) $p->revenue / $maxProduct) * 100)]),
            'topCategories' => $topCategories->map(fn ($c) => [...$c->toArray(), 'pct' => round(((float) $c->revenue / $maxCategory) * 100)]),
            'coupons' => $coupons,
            'statuses' => collect(OrderStatus::cases())
                ->map(fn (OrderStatus $s) => ['status' => $s, 'count' => (int) ($statusBreakdown[$s->value] ?? 0)])
                ->filter(fn ($row) => $row['count'] > 0)
                ->values(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('exportOrders')
                    ->label('Orders (CSV)')
                    ->icon('heroicon-m-document-arrow-down')
                    ->action(fn () => $this->exportOrders()),
                Action::make('exportProducts')
                    ->label('Top products (CSV)')
                    ->icon('heroicon-m-document-arrow-down')
                    ->action(fn () => $this->exportProducts()),
            ])
                ->label('Export')
                ->icon('heroicon-m-arrow-down-tray')
                ->button()
                ->color('primary'),
        ];
    }

    protected function exportOrders(): StreamedResponse
    {
        [$from, $until] = $this->range();
        $filename = 'orders-'.$from->format('Ymd').'-'.$until->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($from, $until) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order', 'Placed', 'Customer', 'Phone', 'Status', 'Payment', 'Subtotal', 'Discounts', 'Coupon', 'Shipping', 'GST', 'Total']);

            Order::query()->whereBetween('placed_at', [$from, $until])->with('user')->orderBy('placed_at')
                ->chunk(500, function ($orders) use ($out) {
                    foreach ($orders as $o) {
                        fputcsv($out, [
                            $o->order_number, $o->placed_at?->format('Y-m-d H:i'), $o->customer_name, $o->customer_phone,
                            $o->status->getLabel(), $o->payment_status->getLabel(), $o->subtotal,
                            $o->discount_total + $o->coupon_discount, $o->coupon_code, $o->shipping_total, $o->tax_total, $o->grand_total,
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    protected function exportProducts(): StreamedResponse
    {
        $rows = $this->getViewData()['topProducts'];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Product', 'Pieces sold', 'Revenue']);
            foreach ($rows as $row) {
                fputcsv($out, [$row['name'], $row['qty'], $row['revenue']]);
            }
            fclose($out);
        }, 'top-products.csv', ['Content-Type' => 'text/csv']);
    }
}
