<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Support\AdminAccess;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class SalesChart extends ChartWidget
{
    protected static ?string $heading = 'Sales';

    protected static ?string $description = 'Paid orders, day by day';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected static ?string $maxHeight = '290px';

    public ?string $filter = '30';

    public static function canView(): bool
    {
        return AdminAccess::allows('reports');
    }

    protected function getFilters(): ?array
    {
        return [
            '7' => 'Last 7 days',
            '30' => 'Last 30 days',
            '90' => 'Last 90 days',
        ];
    }

    protected function getData(): array
    {
        $days = (int) ($this->filter ?: 30);
        $start = now()->subDays($days - 1)->startOfDay();

        $orders = Order::query()->earning()
            ->where('placed_at', '>=', $start)
            ->get(['placed_at', 'grand_total'])
            ->groupBy(fn ($o) => $o->placed_at->format('Y-m-d'));

        $labels = [];
        $revenue = [];
        $counts = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i);
            $key = $date->format('Y-m-d');
            $labels[] = $date->format($days > 31 ? 'j M' : 'D j');
            $revenue[] = round((float) ($orders[$key] ?? collect())->sum('grand_total'));
            $counts[] = ($orders[$key] ?? collect())->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Revenue (₹)',
                    'data' => $revenue,
                    'borderColor' => '#e11d48',
                    'backgroundColor' => 'rgba(225, 29, 72, 0.10)',
                    'fill' => 'start',
                    'tension' => 0.42,
                    'borderWidth' => 2.5,
                    'pointRadius' => 0,
                    'pointHoverRadius' => 5,
                    'pointBackgroundColor' => '#e11d48',
                    'yAxisID' => 'y',
                ],
                [
                    'label' => 'Orders',
                    'data' => $counts,
                    'type' => 'bar',
                    'backgroundColor' => 'rgba(200, 150, 62, 0.35)',
                    'hoverBackgroundColor' => 'rgba(200, 150, 62, 0.65)',
                    'borderRadius' => 6,
                    'barPercentage' => 0.55,
                    'yAxisID' => 'y1',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
        {
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: true, position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 18 } },
                tooltip: {
                    padding: 12, cornerRadius: 12,
                    callbacks: {
                        label: (ctx) => ctx.dataset.yAxisID === 'y'
                            ? ' ₹' + Number(ctx.parsed.y).toLocaleString('en-IN')
                            : ' ' + ctx.parsed.y + ' orders',
                    },
                },
            },
            scales: {
                x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 14 } },
                y: {
                    position: 'left', beginAtZero: true, border: { display: false },
                    grid: { color: 'rgba(120, 40, 70, 0.07)' },
                    ticks: { callback: (v) => '₹' + (v >= 1000 ? (v / 1000) + 'k' : v) },
                },
                y1: { position: 'right', beginAtZero: true, grid: { display: false }, border: { display: false }, ticks: { precision: 0 } },
            },
        }
        JS);
    }
}
