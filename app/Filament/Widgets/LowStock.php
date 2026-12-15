<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use App\Models\Setting;
use App\Support\AdminAccess;
use Filament\Widgets\Widget;

class LowStock extends Widget
{
    protected static string $view = 'filament.widgets.low-stock';

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 1;

    public static function canView(): bool
    {
        return AdminAccess::allows('catalog');
    }

    protected function getViewData(): array
    {
        $threshold = max(1, (int) Setting::get('low_stock_threshold', 5));

        $products = Product::query()
            ->active()
            ->lowStock()
            ->with('primaryImage')
            ->orderBy('stock_qty')
            ->limit(6)
            ->get();

        return [
            'threshold' => $threshold,
            'products' => $products->map(fn (Product $p) => [
                'name' => $p->name,
                'sku' => $p->sku,
                'stock' => $p->stock_qty,
                'percent' => max(4, min(100, (int) round(($p->stock_qty / ($threshold * 2)) * 100))),
                'image' => $p->primaryImage?->url,
                'url' => ProductResource::getUrl('edit', ['record' => $p]),
            ]),
            'allUrl' => ProductResource::getUrl('index', ['activeTab' => 'low_stock']),
        ];
    }
}
