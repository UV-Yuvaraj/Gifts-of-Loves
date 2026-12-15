<?php

namespace App\Filament\Widgets;

use App\Models\OrderItem;
use App\Support\AdminAccess;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class CategorySalesChart extends ChartWidget
{
    protected static ?string $heading = 'Loved categories';

    protected static ?string $description = 'Share of sales, last 30 days';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 1;

    protected static ?string $maxHeight = '290px';

    private const PALETTE = ['#e11d48', '#c8963e', '#db2777', '#7c3aed', '#0ea5e9', '#f97316', '#10b981', '#a8a29e'];

    public static function canView(): bool
    {
        return AdminAccess::allows('reports');
    }

    protected function getData(): array
    {
        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.primary_category_id')
            ->whereIn('orders.status', collect(\App\Enums\OrderStatus::revenue())->map->value)
            ->where('orders.placed_at', '>=', now()->subDays(30))
            ->groupBy('categories.name')
            ->orderByDesc('total')
            ->get([DB::raw("coalesce(categories.name, 'Other') as name"), DB::raw('sum(order_items.line_total) as total')]);

        $top = $rows->take(6);
        $rest = $rows->slice(6)->sum('total');

        if ($rest > 0) {
            $top->push((object) ['name' => 'Everything else', 'total' => $rest]);
        }

        return [
            'datasets' => [[
                'data' => $top->map(fn ($r) => round((float) $r->total))->all(),
                'backgroundColor' => array_slice(self::PALETTE, 0, max(1, $top->count())),
                'borderWidth' => 0,
                'hoverOffset' => 10,
                'spacing' => 3,
                'borderRadius' => 6,
            ]],
            'labels' => $top->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
        {
            cutout: '68%',
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } },
                tooltip: { padding: 12, cornerRadius: 12, callbacks: { label: (ctx) => ' ₹' + Number(ctx.parsed).toLocaleString('en-IN') } },
            },
            scales: { x: { display: false }, y: { display: false } },
        }
        JS);
    }
}
